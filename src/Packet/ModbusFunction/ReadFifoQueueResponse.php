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
 * Response for Read FIFO Queue (FC=24, 0x18)
 *
 * Example packet: \x00\x7b\x00\x00\x00\x0a\x01\x18\x00\x06\x00\x02\x00\x01\xff\xff
 * \x00\x7b - transaction id
 * \x00\x00 - protocol id
 * \x00\x0a - number of bytes to follow
 * \x01 - unit id
 * \x18 - function code
 * \x00\x06 - byte count
 * \x00\x02 - FIFO count
 * \x00\x01\xff\xff - two queued registers
 */
class ReadFifoQueueResponse extends ProtocolDataUnit implements ModbusResponse
{
    /**
     * @var int[] unsigned 16-bit registers in queue order
     */
    private array $registers;

    public function __construct(string $rawData, int $unitId = 0, ?int $transactionId = null)
    {
        $this->validate($rawData);
        $this->registers = array_values(unpack('n*', $rawData, 4));

        parent::__construct($unitId, $transactionId);
    }

    private function validate(string $rawData): void
    {
        $length = strlen($rawData);
        if ($length < 4 || $length > 66 || Types::parseUInt16(substr($rawData, 0, 2), Endian::BIG_ENDIAN) !== $length - 2) {
            throw new InvalidArgumentException('Invalid FIFO byte count');
        }
        if (4 + 2 * Types::parseUInt16(substr($rawData, 2, 2), Endian::BIG_ENDIAN) !== $length) {
            throw new InvalidArgumentException('FIFO count does not match the register data');
        }
    }

    public function getFifoCount(): int
    {
        return count($this->registers);
    }

    /** @return int[] Unsigned 16-bit registers in queue order. */
    public function getRegisters(): array
    {
        return $this->registers;
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::READ_FIFO_QUEUE; // 24 (0x18)
    }

    public function __toString(): string
    {
        return b''
            . $this->getHeader()->__toString()
            . Types::toByte($this->getFunctionCode())
            . Types::toRegister(2 + 2 * $this->getFifoCount())
            . Types::toRegister($this->getFifoCount())
            . pack('n*', ...$this->registers);
    }

    protected function getLengthInternal(): int
    {
        return 5 + 2 * $this->getFifoCount(); // function code (1), byte count (2), FIFO count (2), registers (2N)
    }

    public function withStartAddress(int $startAddress): static
    {
        return clone $this;
    }
}
