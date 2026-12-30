<?php

namespace Tests\unit\Network;

use ModbusTcpClient\Network\IOException;
use ModbusTcpClient\Network\NonBlockingClient;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersRequest;
use Psr\Log\LoggerInterface;
use PHPUnit\Framework\TestCase;

class NonBlockingPollTest extends TestCase
{
    private array $peers = [];

    private function client(array $responses, bool $usePoll = true): RecordingClient
    {
        return new RecordingClient([
            NonBlockingClient::OPT_USE_IO_POLL => $usePoll,
            'host' => '127.0.0.1',
            'readTimeoutSec' => 0.05,
            'createStreamCallback' => function () use ($responses) {
                [$stream, $peer] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
                $data = $responses[count($this->peers)];
                $this->peers[] = $peer;
                if ($data !== '') {
                    fwrite($peer, $data);
                }
                return $stream;
            },
        ]);
    }

    public function testMatchesResponsesToRequests(): void
    {
        $client = $this->client([hex2bin('8180000000050003020003'), hex2bin('8181000000050003020004')]);
        $responses = $client->sendPackets([
            'first' => new ReadHoldingRegistersRequest(10, 1),
            'second' => new ReadHoldingRegistersRequest(20, 1),
        ]);

        self::assertSame(3, $responses['first']->getWordAt(10)->getInt16());
        self::assertSame(4, $responses['second']->getWordAt(20)->getInt16());
    }

    public function testSingleStreamAlwaysUsesSelect(): void
    {
        $client = $this->client([hex2bin('8180000000050003020003')]);
        $client->sendPackets([new ReadHoldingRegistersRequest(10, 1)]);
        self::assertTrue($client->usedSelect);
    }

    public function testPerCallOptionOverridesClientSetting(): void
    {
        foreach ([true, false] as $enabled) {
            $this->peers = [];
            $client = $this->client([hex2bin('8180000000050003020003'), hex2bin('8181000000050003020004')], !$enabled);
            $client->sendPackets(
                [new ReadHoldingRegistersRequest(10, 1), new ReadHoldingRegistersRequest(20, 1)],
                null,
                [NonBlockingClient::OPT_USE_IO_POLL => $enabled]
            );
            self::assertSame(!$enabled || !class_exists(\Io\Poll\Context::class), $client->usedSelect);
        }
    }

    public function testFragmentedResponseCompletesAfterSecondStream(): void
    {
        $client = $this->client([hex2bin('818000000005'), hex2bin('8181000000050003020004')]);
        // Release the rest of the first frame only after the second frame is complete.
        $client->onComplete = function ($key) {
            if ($key === 'second') {
                fwrite($this->peers[0], hex2bin('0003020003'));
            }
        };
        $responses = $client->sendPackets([
            'first' => new ReadHoldingRegistersRequest(10, 1),
            'second' => new ReadHoldingRegistersRequest(20, 1),
        ]);

        self::assertSame(3, $responses['first']->getWordAt(10)->getInt16());
        self::assertSame(4, $responses['second']->getWordAt(20)->getInt16());
    }

    public function testPrematureEofFailsTheBatchAfterAnotherResponseCompletes(): void
    {
        $client = $this->client([hex2bin('8180000000050003020003'), hex2bin('818100000005')]);
        $client->onComplete = function ($key) {
            self::assertSame('first', $key);
            stream_socket_shutdown($this->peers[1], STREAM_SHUT_WR);
        };

        $this->expectException(IOException::class);
        if (class_exists(\Io\Poll\Context::class)) {
            $this->expectExceptionMessage('Unexpected EOF while reading Modbus response for request second');
        }
        $client->sendPackets([
            'first' => new ReadHoldingRegistersRequest(10, 1),
            'second' => new ReadHoldingRegistersRequest(20, 1),
        ]);
    }

    public function testMissingSecondResponseTimesOut(): void
    {
        $client = $this->client([hex2bin('8180000000050003020003'), '']);
        $this->expectException(IOException::class);
        if (class_exists(\Io\Poll\Context::class)) {
            $this->expectExceptionMessage('Read total timeout expired');
        }
        $client->sendPackets([new ReadHoldingRegistersRequest(10, 1), new ReadHoldingRegistersRequest(20, 1)]);
    }
}

class RecordingClient extends NonBlockingClient
{
    public bool $usedSelect = false;
    public ?\Closure $onComplete = null;

    protected function receiveFrom(array $readStreams, ?float $timeout = null, ?LoggerInterface $logger = null): array
    {
        $this->usedSelect = true;
        return parent::receiveFrom($readStreams, $timeout, $logger);
    }

    protected function getIsCompleteCallback(): callable
    {
        $check = parent::getIsCompleteCallback();
        return function ($bytes, $key) use ($check) {
            $complete = $check($bytes, $key);
            if ($complete && $this->onComplete !== null) {
                ($this->onComplete)($key);
            }
            return $complete;
        };
    }
}
