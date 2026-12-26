<?php

declare(strict_types=1);

namespace Tests\unit\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Network\IOException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusFunction\GetCommEventLogRequest;
use ModbusTcpClient\Packet\ModbusFunction\GetCommEventLogResponse;
use ModbusTcpClient\Packet\RequestFactory;
use ModbusTcpClient\Packet\ResponseFactory;
use ModbusTcpClient\Packet\RtuConverter;
use ModbusTcpClient\Utils\Packet;
use PHPUnit\Framework\TestCase;

class GetCommEventLogTest extends TestCase
{
    public function testRequest(): void
    {
        $request = new GetCommEventLogRequest(1, 123);
        $this->assertSame('007b00000002010c', $request->toHex());
        $this->assertSame('010c0025', bin2hex(RtuConverter::toRtu($request)));
        $parsed = RequestFactory::parseRequest(hex2bin('007b00000002010c'));
        $this->assertInstanceOf(GetCommEventLogRequest::class, $parsed);
        $this->assertSame('007b00000002010c', $parsed->toHex());
        $this->assertInstanceOf(ErrorResponse::class, RequestFactory::parseRequest(hex2bin('007b00000003010c00')));
    }

    public function testResponse(): void
    {
        $response = ResponseFactory::parseResponse(hex2bin('007b0000000b010c080000010801212000'));
        $this->assertInstanceOf(GetCommEventLogResponse::class, $response);
        $this->assertSame('007b0000000b010c080000010801212000', $response->toHex());
        $this->assertSame(0, $response->getStatus());
        $this->assertSame(264, $response->getEventCount());
        $this->assertSame(289, $response->getMessageCount());
        $this->assertSame([0x20, 0], $response->getEvents());
    }

    public function testFragmentedRtuResponse(): void
    {
        $packet = hex2bin('010c0800000108012120000dc1');
        for ($i = 0; $i < strlen($packet); $i++) {
            $this->assertFalse(Packet::isCompleteLengthRTU(substr($packet, 0, $i)));
        }
        $this->assertTrue(Packet::isCompleteLengthRTU($packet));
        $response = RtuConverter::fromRtu($packet);
        $this->assertInstanceOf(GetCommEventLogResponse::class, $response);
        $this->assertSame(0, $response->getStatus());
        $this->assertSame(264, $response->getEventCount());
        $this->assertSame(289, $response->getMessageCount());
        $this->assertSame([0x20, 0], $response->getEvents());

        $this->expectException(IOException::class);
        Packet::isCompleteLengthRTU($packet . "\x00");
    }

    public function testInvalidResponseLength(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new GetCommEventLogResponse(hex2bin('08000001080121'));
    }

    public function testEmptyEventLog(): void
    {
        $response = new GetCommEventLogResponse(hex2bin('06ffff00000000'));
        $this->assertSame(65535, $response->getStatus());
        $this->assertSame([], $response->getEvents());
    }

    public function testEventLimit(): void
    {
        $data = str_repeat("\0", 6);
        $response = new GetCommEventLogResponse(chr(70) . $data . str_repeat("\xff", 64));
        $this->assertCount(64, $response->getEvents());

        $this->expectException(InvalidArgumentException::class);
        new GetCommEventLogResponse(chr(71) . $data . str_repeat("\xff", 65));
    }

    public function testRtuExceptionResponse(): void
    {
        $packet = hex2bin('018c018500');
        $this->assertTrue(Packet::isCompleteLengthRTU($packet));
        $response = RtuConverter::fromRtu($packet);
        $this->assertInstanceOf(ErrorResponse::class, $response);
        $this->assertSame(1, $response->getErrorCode());
    }
}
