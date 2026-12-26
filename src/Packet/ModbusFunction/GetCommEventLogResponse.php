<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusResponse;
use ModbusTcpClient\Packet\ProtocolDataUnit;
use ModbusTcpClient\Utils\Endian;
use ModbusTcpClient\Utils\Types;

/**
 * Response for Get Comm Event Log (FC=12, 0x0C)
 *
 * Example packet: \x00\x7b\x00\x00\x00\x0b\x01\x0c\x08\xff\xff\x00\x03\x00\x04\x80\x01
 * \x00\x7b - transaction id
 * \x00\x00 - protocol id
 * \x00\x0b - number of bytes to follow
 * \x01 - unit id
 * \x0c - function code
 * \x08 - byte count
 * \xff\xff - status
 * \x00\x03 - event count
 * \x00\x04 - message count
 * \x80\x01 - events, most recent first
 */
class GetCommEventLogResponse extends ProtocolDataUnit implements ModbusResponse
{
    /**
     * @var int current server status
     */
    private int $status;

    /**
     * @var int communication event counter
     */
    private int $eventCount;

    /**
     * @var int bus message counter
     */
    private int $messageCount;

    /**
     * @var string event bytes, most recent first
     */
    private string $events;

    public function __construct(string $rawData, int $unitId = 0, ?int $transactionId = null)
    {
        $this->validate($rawData);
        $this->status = Types::parseUInt16(substr($rawData, 1, 2), Endian::BIG_ENDIAN);
        $this->eventCount = Types::parseUInt16(substr($rawData, 3, 2), Endian::BIG_ENDIAN);
        $this->messageCount = Types::parseUInt16(substr($rawData, 5, 2), Endian::BIG_ENDIAN);
        $this->events = substr($rawData, 7);

        parent::__construct($unitId, $transactionId);
    }

    private function validate(string $rawData): void
    {
        $length = strlen($rawData);
        if ($length < 7 || $length > 71 || Types::parseByte($rawData[0]) !== $length - 1) {
            throw new InvalidArgumentException('Invalid communication event log byte count');
        }
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getEventCount(): int
    {
        return $this->eventCount;
    }

    public function getMessageCount(): int
    {
        return $this->messageCount;
    }

    /** @return int[] Event bytes, most recent first. */
    public function getEvents(): array
    {
        return Types::parseByteArray($this->events);
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::GET_COMM_EVENT_LOG; // 12 (0x0C)
    }

    public function __toString(): string
    {
        return b''
            . $this->getHeader()->__toString()
            . Types::toByte($this->getFunctionCode())
            . Types::toByte(6 + strlen($this->events))
            . Types::toRegister($this->status)
            . Types::toRegister($this->eventCount)
            . Types::toRegister($this->messageCount)
            . $this->events;
    }

    protected function getLengthInternal(): int
    {
        return 8 + strlen($this->events); // function code (1), byte count (1), status and counters (6), events (N)
    }

    public function withStartAddress(int $startAddress): static
    {
        return clone $this;
    }
}
