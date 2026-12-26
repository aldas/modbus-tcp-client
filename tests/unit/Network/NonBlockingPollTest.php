<?php

namespace Tests\unit\Network;

use ModbusTcpClient\Network\IOException;
use ModbusTcpClient\Network\NonBlockingClient;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersRequest;
use PHPUnit\Framework\TestCase;

class NonBlockingPollTest extends TestCase
{
    private array $peers = [];

    private function client(array $responses): NonBlockingClient
    {
        return new NonBlockingClient([
            NonBlockingClient::OPT_USE_IO_POLL => true,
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
