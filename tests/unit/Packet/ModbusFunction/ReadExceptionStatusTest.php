<?php

declare(strict_types=1);

namespace Tests\unit\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Network\IOException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusFunction\ReadExceptionStatusRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadExceptionStatusResponse;
use ModbusTcpClient\Packet\RequestFactory;
use ModbusTcpClient\Packet\ResponseFactory;
use ModbusTcpClient\Packet\RtuConverter;
use ModbusTcpClient\Utils\Packet;
use PHPUnit\Framework\TestCase;

class ReadExceptionStatusTest extends TestCase
{
    public function testRequest(): void
    {
        $request = new ReadExceptionStatusRequest(1, 123);
        $this->assertSame('007b000000020107', $request->toHex());
        $this->assertSame('010741e2', bin2hex(RtuConverter::toRtu($request)));
        $parsed = RequestFactory::parseRequest(hex2bin('007b000000020107'));
        $this->assertInstanceOf(ReadExceptionStatusRequest::class, $parsed);
        $this->assertSame('007b000000020107', $parsed->toHex());
        $error = RequestFactory::parseRequest(hex2bin('007b00000003010700'));
        $this->assertInstanceOf(ErrorResponse::class, $error);
        $this->assertSame(3, $error->getErrorCode());
        $this->assertSame(123, $error->getHeader()->getTransactionId());
        $this->assertSame(1, $error->getHeader()->getUnitId());
    }

    public function testResponse(): void
    {
        $response = ResponseFactory::parseResponse(hex2bin('007b0000000301076d'));
        $this->assertInstanceOf(ReadExceptionStatusResponse::class, $response);
        $this->assertSame('007b0000000301076d', $response->toHex());
        $this->assertSame(0x6d, $response->getExceptionStatus());
    }

    public function testFragmentedRtuResponse(): void
    {
        $packet = hex2bin('01076de3dd');
        for ($i = 0; $i < strlen($packet); $i++) {
            $this->assertFalse(Packet::isCompleteLengthRTU(substr($packet, 0, $i)));
        }
        $this->assertTrue(Packet::isCompleteLengthRTU($packet));
        $response = RtuConverter::fromRtu($packet);
        $this->assertInstanceOf(ReadExceptionStatusResponse::class, $response);
        $this->assertSame(0x6d, $response->getExceptionStatus());

        $this->expectException(IOException::class);
        Packet::isCompleteLengthRTU($packet . "\x00");
    }

    public function testInvalidResponseLength(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ReadExceptionStatusResponse(hex2bin('0000'));
    }

    public function testRtuExceptionResponse(): void
    {
        $packet = hex2bin('0187018230');
        $this->assertTrue(Packet::isCompleteLengthRTU($packet));
        $response = RtuConverter::fromRtu($packet);
        $this->assertInstanceOf(ErrorResponse::class, $response);
        $this->assertSame(1, $response->getErrorCode());
    }
}
