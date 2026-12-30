<?php

declare(strict_types=1);

namespace Tests\unit\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Network\IOException;
use ModbusTcpClient\Packet\ModbusFunction\ReportServerIDResponse;
use ModbusTcpClient\Packet\ResponseFactory;
use ModbusTcpClient\Packet\RtuConverter;
use ModbusTcpClient\Utils\Packet;
use PHPUnit\Framework\TestCase;

class ReportServerIDTest extends TestCase
{
    protected function tearDown(): void
    {
        ReportServerIDResponse::$defaultServerIDLength = 1;
    }

    public function testFragmentedRtuResponse(): void
    {
        $packet = hex2bin('01110412ff41427c68');
        for ($i = 0; $i < strlen($packet); $i++) {
            $this->assertFalse(Packet::isCompleteLengthRTU(substr($packet, 0, $i)));
        }
        $this->assertTrue(Packet::isCompleteLengthRTU($packet));
        $response = RtuConverter::fromRtu($packet);
        $this->assertInstanceOf(ReportServerIDResponse::class, $response);
        $this->assertSame([0x12], $response->getServerIDBytes());
        $this->assertSame(0xff, $response->getStatus());
        $this->assertSame('AB', $response->getAdditionalData());
        $this->assertSame(substr($packet, 0, -2), substr((string)$response, 6));

        $this->expectException(IOException::class);
        Packet::isCompleteLengthRTU($packet . "\x00");
    }

    public function testTcpResponseKeepsTheWholeByteCount(): void
    {
        $packet = hex2bin('01380000000601110312ff30');
        $response = ResponseFactory::parseResponse($packet);
        $this->assertInstanceOf(ReportServerIDResponse::class, $response);
        $this->assertSame([0x12], $response->getServerIDBytes());
        $this->assertSame(0xff, $response->getStatus());
        $this->assertSame([0x30], $response->getAdditionalDataBytes());
        $this->assertSame($packet, (string)$response);
    }

    public function testDeviceSpecificIdLength(): void
    {
        ReportServerIDResponse::$defaultServerIDLength = 2;
        $response = RtuConverter::fromRtu(hex2bin('011103010200ad2d'));
        $this->assertInstanceOf(ReportServerIDResponse::class, $response);
        $this->assertSame([1, 2], $response->getServerIDBytes());
        $this->assertSame(0, $response->getStatus());
        $this->assertNull($response->getAdditionalData());
    }

    public function testInvalidServerIdLength(): void
    {
        ReportServerIDResponse::$defaultServerIDLength = 3;
        $this->expectException(InvalidArgumentException::class);
        RtuConverter::fromRtu(hex2bin('011103010200ad2d'));
    }

    public function testRejectsEmptyServerId(): void
    {
        ReportServerIDResponse::$defaultServerIDLength = 0;
        $this->expectException(InvalidArgumentException::class);
        new ReportServerIDResponse("\x02\x01\xff");
    }

    public function testRejectsExtraBytesBeyondByteCount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ReportServerIDResponse("\x02\x01\xff\x03");
    }

    public function testInvalidCrc(): void
    {
        $this->expectException(\ModbusTcpClient\Exception\ParseException::class);
        $this->expectExceptionMessage('crc');
        RtuConverter::fromRtu(hex2bin('01110412ff41427c69'));
    }
}
