<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusApplicationHeader;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusRequest;
use ModbusTcpClient\Packet\ProtocolDataUnit;
use ModbusTcpClient\Utils\Types;

/**
 * Request for Read Exception Status (FC=7, 0x07)
 *
 * Example packet: \x00\x7b\x00\x00\x00\x02\x01\x07
 * \x00\x7b - transaction id
 * \x00\x00 - protocol id
 * \x00\x02 - number of bytes to follow
 * \x01 - unit id
 * \x07 - function code
 */
class ReadExceptionStatusRequest extends ProtocolDataUnit implements ModbusRequest
{
    public function getFunctionCode(): int
    {
        return ModbusPacket::READ_EXCEPTION_STATUS; // 7 (0x07)
    }

    protected function getLengthInternal(): int
    {
        return 1; // function code (1)
    }

    public function __toString(): string
    {
        return b''
            . $this->getHeader()->__toString()
            . Types::toByte($this->getFunctionCode());
    }

    /**
     * Parses a ReadExceptionStatusRequest or returns an ErrorResponse on failure.
     */
    public static function parse(string $binaryString): ReadExceptionStatusRequest|ErrorResponse
    {
        return self::parsePacket(
            $binaryString,
            8,
            ModbusPacket::READ_EXCEPTION_STATUS,
            static function (int $transactionId, int $unitId) use ($binaryString) {
                if (strlen($binaryString) !== 8) {
                    return new ErrorResponse(
                        new ModbusApplicationHeader(2, $unitId, $transactionId),
                        ModbusPacket::READ_EXCEPTION_STATUS,
                        3 // Illegal data value
                    );
                }
                return new self($unitId, $transactionId);
            }
        );
    }
}
