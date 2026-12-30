<?php

namespace Tests\integration;

use ModbusTcpClient\Network\BinaryStreamConnection;
use ModbusTcpClient\Network\IOException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

class TcpFrameTest extends MockServerTestCase
{
    #[RunInSeparateProcess]
    public function testReadCoalescedFramesSeparately(): void
    {
        $first = '0001000000050003020030';
        $second = '000200000003008302';

        static::executeWithMockServer($first . $second, function ($port) use ($first, $second) {
            $connection = BinaryStreamConnection::getBuilder()
                ->setHost(getenv('MOCKSERVER_BIND_ADDRESS') ?: '127.0.0.1')
                ->setPort($port)->build()->connect();

            $connection->send(hex2bin('000100000006000300000001'));
            $this->assertSame(hex2bin($first), $connection->receive());
            $this->assertSame(hex2bin($second), $connection->receive());
        });
    }

    #[RunInSeparateProcess]
    public function testInvalidLengthDoesNotConsumeNextFrame(): void
    {
        $this->expectException(IOException::class);
        $this->expectExceptionMessage('Invalid Modbus TCP frame length');
        static::executeWithMockServer('000100000000000200000003008302', function ($port) {
            BinaryStreamConnection::getBuilder()
                ->setHost(getenv('MOCKSERVER_BIND_ADDRESS') ?: '127.0.0.1')
                ->setPort($port)->build()->connect()
                ->sendAndReceive(hex2bin('000100000006000300000001'));
        });
    }
}
