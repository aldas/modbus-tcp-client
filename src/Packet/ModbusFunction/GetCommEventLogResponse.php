<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusResponse;
use ModbusTcpClient\Packet\ProtocolDataUnit;

/** Get Comm Event Log (12). */
class GetCommEventLogResponse extends ProtocolDataUnit implements ModbusResponse
{
    public function __construct(private string $rawData, int $unitId = 0, ?int $transactionId = null)
    {
        $length = strlen($rawData);
        if ($length < 7 || $length > 71 || ord($rawData[0]) !== $length - 1) {
            throw new InvalidArgumentException('Invalid communication event log byte count');
        }
        parent::__construct($unitId, $transactionId);
    }

    public function getStatus(): int
    {
        return unpack('n', $this->rawData, 1)[1];
    }

    public function getEventCount(): int
    {
        return unpack('n', $this->rawData, 3)[1];
    }

    public function getMessageCount(): int
    {
        return unpack('n', $this->rawData, 5)[1];
    }

    /** @return int[] Event bytes, most recent first. */
    public function getEvents(): array
    {
        return array_values(unpack('C*', $this->rawData, 7));
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::GET_COMM_EVENT_LOG;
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
