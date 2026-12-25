<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusRequest;
use ModbusTcpClient\Packet\ProtocolDataUnit;

/** Read Exception Status (7). */
class ReadExceptionStatusRequest extends ProtocolDataUnit implements ModbusRequest
{
    public function getFunctionCode(): int
    {
        return ModbusPacket::READ_EXCEPTION_STATUS;
    }

    protected function getLengthInternal(): int
    {
        return 1;
    }

    public function __toString(): string
    {
        return $this->getHeader() . chr($this->getFunctionCode());
    }

    public static function parse(string $binaryString): ReadExceptionStatusRequest|ErrorResponse
    {
        return self::parsePacket(
            $binaryString,
            8,
            ModbusPacket::READ_EXCEPTION_STATUS,
            static function (int $transactionId, int $unitId) use ($binaryString) {
                if (strlen($binaryString) !== 8) {
                    throw new InvalidArgumentException('Invalid Read Exception Status request length', 3);
                }
                return new self($unitId, $transactionId);
            }
        );
    }
}
