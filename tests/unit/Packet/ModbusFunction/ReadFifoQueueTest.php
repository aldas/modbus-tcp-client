<?php

declare(strict_types=1);

namespace Tests\unit\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Network\IOException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusFunction\ReadFifoQueueRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadFifoQueueResponse;
use ModbusTcpClient\Packet\RequestFactory;
use ModbusTcpClient\Packet\ResponseFactory;
use ModbusTcpClient\Packet\RtuConverter;
use ModbusTcpClient\Utils\Packet;
use PHPUnit\Framework\TestCase;

class ReadFifoQueueTest extends TestCase
{
    public function testRequest(): void
    {
        $request = new ReadFifoQueueRequest(0x04de, 1, 123);
        $this->assertSame('007b00000004011804de', $request->toHex());
        $this->assertSame('011804de0347', bin2hex(RtuConverter::toRtu($request)));
        $parsed = RequestFactory::parseRequest(hex2bin('007b00000004011804de'));
        $this->assertInstanceOf(ReadFifoQueueRequest::class, $parsed);
        $this->assertSame('007b00000004011804de', $parsed->toHex());
        $this->assertInstanceOf(ErrorResponse::class, RequestFactory::parseRequest(hex2bin('007b00000005011804de00')));
    }

    public function testResponse(): void
    {
        $response = ResponseFactory::parseResponse(hex2bin('007b0000000c01180008000301b8128431e2'));
        $this->assertInstanceOf(ReadFifoQueueResponse::class, $response);
        $this->assertSame('007b0000000c01180008000301b8128431e2', $response->toHex());
        $this->assertSame(3, $response->getFifoCount());
        $this->assertSame([0x01b8, 0x1284, 0x31e2], $response->getRegisters());
    }

    public function testFragmentedRtuResponse(): void
    {
        $packet = hex2bin('01180008000301b8128431e2c2e3');
        for ($i = 0; $i < strlen($packet); $i++) {
            $this->assertFalse(Packet::isCompleteLengthRTU(substr($packet, 0, $i)));
        }
        $this->assertTrue(Packet::isCompleteLengthRTU($packet));
        $response = RtuConverter::fromRtu($packet);
        $this->assertInstanceOf(ReadFifoQueueResponse::class, $response);
        $this->assertSame(3, $response->getFifoCount());
        $this->assertSame([0x01b8, 0x1284, 0x31e2], $response->getRegisters());

        $this->expectException(IOException::class);
        Packet::isCompleteLengthRTU($packet . "\x00");
    }

    public function testInvalidResponseLength(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ReadFifoQueueResponse(hex2bin('000400020123'));
    }

    public function testQueueLimits(): void
    {
        $this->assertSame([], (new ReadFifoQueueResponse(pack('nn', 2, 0)))->getRegisters());
        $full = new ReadFifoQueueResponse(pack('nn', 64, 31) . str_repeat("\xff", 62));
        $this->assertSame(array_fill(0, 31, 65535), $full->getRegisters());

        $this->expectException(InvalidArgumentException::class);
        new ReadFifoQueueResponse(pack('nn', 66, 32) . str_repeat("\0", 64));
    }

    public function testInvalidPointer(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ReadFifoQueueRequest(65536);
    }

    public function testInvalidRtuByteCount(): void
    {
        $this->expectException(IOException::class);
        Packet::isCompleteLengthRTU(hex2bin('0118010200'));
    }
}
