<?php

namespace Tests\integration;

use ModbusTcpClient\Composer\Read\ReadRegistersBuilder;
use ModbusTcpClient\Network\BinaryStreamConnection;
use ModbusTcpClient\Network\IOException;
use ModbusTcpClient\Network\NonBlockingClient;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersRequest;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

class TransactionIdTest extends MockServerTestCase
{
    #[RunInSeparateProcess]
    public function testRejectMismatchedResponse(): void
    {
        $this->expectException(IOException::class);
        $this->expectExceptionMessage('expected 1, received 2');
        static::executeWithMockServer('0002000000050003020003', function ($port) {
            BinaryStreamConnection::getBuilder()
                ->setHost(getenv('MOCKSERVER_BIND_ADDRESS') ?: '127.0.0.1')
                ->setPort($port)->setValidateTransactionId(true)->build()
                ->connect()->sendAndReceive(new ReadHoldingRegistersRequest(0, 1, 0, 1));
        });
    }

    #[RunInSeparateProcess]
    public function testAcceptMatchingZeroOnWire(): void
    {
        static::executeWithMockServer('0000000000050003020003', function ($port) {
            $response = BinaryStreamConnection::getBuilder()
                ->setHost(getenv('MOCKSERVER_BIND_ADDRESS') ?: '127.0.0.1')
                ->setPort($port)->setValidateTransactionId(true)->build()
                ->connect()->sendAndReceive(hex2bin('000000000006000300000001'));

            $this->assertSame('0000000000050003020003', bin2hex($response));
        });
    }

    #[RunInSeparateProcess]
    public function testRejectMismatchedExceptionBeforeParsing(): void
    {
        $this->expectException(IOException::class);
        $this->expectExceptionMessage('expected 1, received 0');
        static::executeWithMockServer('000000000003008302', function ($port) {
            $client = new NonBlockingClient([NonBlockingClient::OPT_VALIDATE_TRANSACTION_ID => true]);
            $host = getenv('MOCKSERVER_BIND_ADDRESS') ?: '127.0.0.1';
            $client->sendPacket(new ReadHoldingRegistersRequest(0, 1, 0, 1), "tcp://$host:$port");
        });
    }

    #[RunInSeparateProcess]
    public function testRejectMismatchedComposedResponse(): void
    {
        $this->expectException(IOException::class);
        $this->expectExceptionMessage('Unexpected transaction ID');
        static::executeWithNonBlockingClient('0000000000050003020003', function ($uri) {
            return ReadRegistersBuilder::newReadHoldingRegisters($uri)->int16(256, 'temperature')->build();
        }, [NonBlockingClient::OPT_VALIDATE_TRANSACTION_ID => true]);
    }
}
