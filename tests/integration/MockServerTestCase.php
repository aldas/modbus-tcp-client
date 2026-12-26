<?php

namespace Tests\integration;

use ModbusTcpClient\Network\BinaryStreamConnection;
use ModbusTcpClient\Network\NonBlockingClient;
use ModbusTcpClient\Packet\ProtocolDataUnitRequest;
use PHPUnit\Framework\TestCase;
use React\ChildProcess\Process;
use React\EventLoop\Loop;

abstract class MockServerTestCase extends TestCase
{
    public static function executeWithMockServer($packetToRespond, \Closure $closure, $protocol = 'TCP', $answerTimeout = 0, $port = 0)
    {
        $loop = Loop::get();

        $port = $port ?: random_int(10000, 50000);
        $process = new Process(PHP_BINARY . ' ' . __DIR__ . DIRECTORY_SEPARATOR . "MockResponseServer.php {$protocol} {$port} {$answerTimeout} {$packetToRespond}");

        $clientData = [];
        $process->start($loop);
        // The child writes a single readiness byte after binding its socket.
        $ready = false;
        $process->stdout->on('data', function ($output) use (&$ready, &$clientData, $closure, $port) {
            if (!$ready) {
                self::assertSame('!', $output);
                $ready = true;
                $closure($port);
                return;
            }

            $clientData[] = $output;
        });

        $loop->run();
        self::assertTrue($ready, 'The mock server exited before binding its socket.');
        return $clientData;
    }

    public static function executeWithMock($mockResponse, ProtocolDataUnitRequest $request, &$logger = null)
    {
        $responseBinary = null;
        $clientData = static::executeWithMockServer($mockResponse, function ($port) use ($request, &$responseBinary, &$logger) {

            $connection = BinaryStreamConnection::getBuilder()
                ->setPort($port)
                ->setHost(getenv('MOCKSERVER_BIND_ADDRESS') ?: '127.0.0.1')
                ->setLogger($logger)
                ->build();

            $responseBinary = $connection->connect()
                ->sendAndReceive($request);
        });

        return [$responseBinary, $clientData];
    }

    public static function executeWithNonBlockingClient($mockResponse, callable $readRequestsCb, array $options = [])
    {
        $responses = null;
        $clientData = static::executeWithMockServer($mockResponse, function ($port) use ($readRequestsCb, &$responses, $options) {

            $host = getenv('MOCKSERVER_BIND_ADDRESS') ?: '127.0.0.1';
            $uri = "tcp://{$host}:{$port}";

            $readRequests = $readRequestsCb($uri);
            $client = new NonBlockingClient(array_merge(['readTimeoutSec' => 0.1], $options));

            $responses = $client->sendRequests($readRequests);
        });

        return [$responses, $clientData];
    }
}
