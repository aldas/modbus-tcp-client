<?php

declare(strict_types=1);

namespace Tests\unit\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Network\IOException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusFunction\ReadDeviceIdentificationRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadDeviceIdentificationResponse;
use ModbusTcpClient\Packet\RequestFactory;
use ModbusTcpClient\Packet\ResponseFactory;
use ModbusTcpClient\Packet\RtuConverter;
use ModbusTcpClient\Utils\Packet;
use PHPUnit\Framework\TestCase;

class ReadDeviceIdentificationTest extends TestCase
{
    public function testRequest(): void
    {
        $request = new ReadDeviceIdentificationRequest(1, 0, 1, 123);
        $this->assertSame('007b00000005012b0e0100', $request->toHex());
        $this->assertSame('012b0e01007077', bin2hex(RtuConverter::toRtu($request)));
        $parsed = RequestFactory::parseRequest(hex2bin('007b00000005012b0e0100'));
        $this->assertInstanceOf(ReadDeviceIdentificationRequest::class, $parsed);
        $this->assertSame('007b00000005012b0e0100', $parsed->toHex());
        $this->assertInstanceOf(ErrorResponse::class, RequestFactory::parseRequest(hex2bin('007b00000006012b0e010000')));
    }

    public function testResponse(): void
    {
        $response = ResponseFactory::parseResponse(hex2bin('007b00000011012b0e0183ff0202000341424301025831'));
        $this->assertInstanceOf(ReadDeviceIdentificationResponse::class, $response);
        $this->assertSame('007b00000011012b0e0183ff0202000341424301025831', $response->toHex());
        $this->assertSame(1, $response->getReadDeviceIdCode());
        $this->assertSame(0x83, $response->getConformityLevel());
        $this->assertSame(true, $response->hasMoreObjects());
        $this->assertSame(2, $response->getNextObjectId());
        $this->assertSame([0 => 'ABC', 1 => 'X1'], $response->getObjects());
    }

    public function testFragmentedRtuResponse(): void
    {
        $packet = hex2bin('012b0e0183ff0202000341424301025831f77b');
        for ($i = 0; $i < strlen($packet); $i++) {
            $this->assertFalse(Packet::isCompleteLengthRTU(substr($packet, 0, $i)));
        }
        $this->assertTrue(Packet::isCompleteLengthRTU($packet));
        $response = RtuConverter::fromRtu($packet);
        $this->assertInstanceOf(ReadDeviceIdentificationResponse::class, $response);
        $this->assertSame(1, $response->getReadDeviceIdCode());
        $this->assertSame(0x83, $response->getConformityLevel());
        $this->assertSame(true, $response->hasMoreObjects());
        $this->assertSame(2, $response->getNextObjectId());
        $this->assertSame([0 => 'ABC', 1 => 'X1'], $response->getObjects());

        $this->expectException(IOException::class);
        Packet::isCompleteLengthRTU($packet . "\x00");
    }

    public function testInvalidResponseLength(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ReadDeviceIdentificationResponse(hex2bin('0e0101000001000241'));
    }

    public function testIndividualObject(): void
    {
        $request = new ReadDeviceIdentificationRequest(4, 128, 1, 123);
        $this->assertSame('007b00000005012b0e0480', $request->toHex());
        $response = new ReadDeviceIdentificationResponse(hex2bin('0e0483000001800200ff'));
        $this->assertFalse($response->hasMoreObjects());
        $this->assertSame([128 => "\x00\xff"], $response->getObjects());
    }

    public function testUnsupportedMeiType(): void
    {
        $request = RequestFactory::parseRequest(hex2bin('007b00000005012b0d0100'));
        $this->assertInstanceOf(ErrorResponse::class, $request);
        $this->expectException(InvalidArgumentException::class);
        new ReadDeviceIdentificationResponse(hex2bin('0d0101000000'));
    }

    public function testInvalidDeviceIdCode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ReadDeviceIdentificationRequest(5);
    }

    public function testDuplicateObject(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ReadDeviceIdentificationResponse(hex2bin('0e0101000002000141000142'));
    }

    public function testInvalidContinuation(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ReadDeviceIdentificationResponse(hex2bin('0e0483ff0201000141'));
    }

    public function testMaximumRtuFrame(): void
    {
        $header = hex2bin('012b0e048300000180');
        $this->assertTrue(Packet::isCompleteLengthRTU($header . chr(244) . str_repeat('x', 244) . "\x00\x00"));

        $this->expectException(IOException::class);
        Packet::isCompleteLengthRTU($header . chr(245));
    }
}
