<?php

declare(strict_types=1);

namespace Tests\unit\Packet\ModbusFunction;

use ModbusTcpClient\Network\IOException;
use ModbusTcpClient\Packet\ModbusFunction\ReportServerIDResponse;
use ModbusTcpClient\Packet\RtuConverter;
use ModbusTcpClient\Utils\Packet;
use PHPUnit\Framework\TestCase;

class ReportServerIDTest extends TestCase
{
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

        $this->expectException(IOException::class);
        Packet::isCompleteLengthRTU($packet . "\x00");
    }

    public function testDeviceSpecificIdLength(): void
    {
        $response = RtuConverter::fromRtu(hex2bin('011103010200ad2d'), ['server_id_length' => 2]);
        $this->assertSame([1, 2], $response->getServerIDBytes());
        $this->assertSame(0, $response->getStatus());
        $this->assertNull($response->getAdditionalData());
    }

    public function testInvalidServerIdLength(): void
    {
        $this->expectException(\ModbusTcpClient\Exception\ParseException::class);
        RtuConverter::fromRtu(hex2bin('011103010200ad2d'), ['server_id_length' => 3]);
    }

    public function testCrcIsCheckedBeforeConvertingTheByteCount(): void
    {
        $this->expectException(\ModbusTcpClient\Exception\ParseException::class);
        $this->expectExceptionMessage('crc');
        RtuConverter::fromRtu(hex2bin('01110412ff41427c69'));
    }
}
