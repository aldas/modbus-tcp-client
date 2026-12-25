<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusRequest;
use ModbusTcpClient\Packet\ProtocolDataUnit;

/** Get Comm Event Log (12). */
class GetCommEventLogRequest extends ProtocolDataUnit implements ModbusRequest
{
    public function getFunctionCode(): int
    {
        return ModbusPacket::GET_COMM_EVENT_LOG;
    }

    protected function getLengthInternal(): int
    {
        return 1;
    }

    public function __toString(): string
    {
        return $this->getHeader() . chr($this->getFunctionCode());
    }

    public static function parse(string $binaryString): GetCommEventLogRequest|ErrorResponse
    {
        return self::parsePacket(
            $binaryString,
            8,
            ModbusPacket::GET_COMM_EVENT_LOG,
            static function (int $transactionId, int $unitId) use ($binaryString) {
                if (strlen($binaryString) !== 8) {
                    throw new InvalidArgumentException('Invalid Get Comm Event Log request length', 3);
                }
                return new self($unitId, $transactionId);
            }
        );
    }
}
