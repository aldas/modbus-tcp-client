<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusResponse;
use ModbusTcpClient\Packet\ProtocolDataUnit;
use ModbusTcpClient\Utils\Types;

/**
 * Response for Read Exception Status (FC=7, 0x07)
 *
 * Example packet: \x00\x7b\x00\x00\x00\x03\x01\x07\x6d
 * \x00\x7b - transaction id
 * \x00\x00 - protocol id
 * \x00\x03 - number of bytes to follow
 * \x01 - unit id
 * \x07 - function code
 * \x6d - exception status
 */
class ReadExceptionStatusResponse extends ProtocolDataUnit implements ModbusResponse
{
    /**
     * @var int device-specific status bits
     */
    private int $exceptionStatus;

    public function __construct(string $rawData, int $unitId = 0, ?int $transactionId = null)
    {
        $this->validate($rawData);
        $this->exceptionStatus = Types::parseByte($rawData[0]);

        parent::__construct($unitId, $transactionId);
    }

    private function validate(string $rawData): void
    {
        if (strlen($rawData) !== 1) {
            throw new InvalidArgumentException('Exception status must be one byte');
        }
    }

    /** The meaning of the eight status bits is device-specific. */
    public function getExceptionStatus(): int
    {
        return $this->exceptionStatus;
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::READ_EXCEPTION_STATUS; // 7 (0x07)
    }

    public function __toString(): string
    {
        return b''
            . $this->getHeader()->__toString()
            . Types::toByte($this->getFunctionCode())
            . Types::toByte($this->exceptionStatus);
    }

    protected function getLengthInternal(): int
    {
        return 2; // function code (1) and exception status (1)
    }

    public function withStartAddress(int $startAddress): static
    {
        return clone $this;
    }
}
