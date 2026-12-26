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
 * Request for Get Comm Event Log (FC=12, 0x0C)
 *
 * Example packet: \x00\x7b\x00\x00\x00\x02\x01\x0c
 * \x00\x7b - transaction id
 * \x00\x00 - protocol id
 * \x00\x02 - number of bytes to follow
 * \x01 - unit id
 * \x0c - function code
 */
class GetCommEventLogRequest extends ProtocolDataUnit implements ModbusRequest
{
    public function getFunctionCode(): int
    {
        return ModbusPacket::GET_COMM_EVENT_LOG; // 12 (0x0C)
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
     * Parses a GetCommEventLogRequest or returns an ErrorResponse on failure.
     */
    public static function parse(string $binaryString): GetCommEventLogRequest|ErrorResponse
    {
        return self::parsePacket(
            $binaryString,
            8,
            ModbusPacket::GET_COMM_EVENT_LOG,
            static function (int $transactionId, int $unitId) use ($binaryString) {
                if (strlen($binaryString) !== 8) {
                    return new ErrorResponse(
                        new ModbusApplicationHeader(2, $unitId, $transactionId),
                        ModbusPacket::GET_COMM_EVENT_LOG,
                        3 // Illegal data value
                    );
                }
                return new self($unitId, $transactionId);
            }
        );
    }
}
