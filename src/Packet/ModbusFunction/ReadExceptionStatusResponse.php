<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusResponse;
use ModbusTcpClient\Packet\ProtocolDataUnit;

/** Read Exception Status (7). */
class ReadExceptionStatusResponse extends ProtocolDataUnit implements ModbusResponse
{
    public function __construct(private string $rawData, int $unitId = 0, ?int $transactionId = null)
    {
        if (strlen($rawData) !== 1) {
            throw new InvalidArgumentException('Exception status must be one byte');
        }
        parent::__construct($unitId, $transactionId);
    }

    /** The meaning of the eight status bits is device-specific. */
    public function getStatus(): int
    {
        return ord($this->rawData);
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::READ_EXCEPTION_STATUS;
    }

    public function __toString(): string
    {
        return $this->getHeader() . chr($this->getFunctionCode()) . $this->rawData;
    }

    protected function getLengthInternal(): int
    {
        return 1 + strlen($this->rawData);
    }

    public function withStartAddress(int $startAddress): static
    {
        return clone $this;
    }
}
