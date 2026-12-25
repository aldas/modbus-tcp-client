<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusResponse;
use ModbusTcpClient\Packet\ProtocolDataUnit;

/** Read FIFO Queue (24). */
class ReadFifoQueueResponse extends ProtocolDataUnit implements ModbusResponse
{
    public function __construct(private string $rawData, int $unitId = 0, ?int $transactionId = null)
    {
        $length = strlen($rawData);
        if ($length < 4 || $length > 66 || unpack('n', $rawData)[1] !== $length - 2) {
            throw new InvalidArgumentException('Invalid FIFO byte count');
        }
        if (4 + 2 * $this->getFifoCount() !== $length) {
            throw new InvalidArgumentException('FIFO count does not match the register data');
        }
        parent::__construct($unitId, $transactionId);
    }

    public function getFifoCount(): int
    {
        return unpack('n', $this->rawData, 2)[1];
    }

    /** @return int[] Unsigned 16-bit registers in queue order. */
    public function getRegisters(): array
    {
        return array_values(unpack('n*', $this->rawData, 4));
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::READ_FIFO_QUEUE;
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
