<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusResponse;
use ModbusTcpClient\Packet\ProtocolDataUnit;

/** Read Device Identification (43). */
class ReadDeviceIdentificationResponse extends ProtocolDataUnit implements ModbusResponse
{
    /** @var array<int, string> Object ID to raw value. */
    private array $objects = [];

    public function __construct(private string $rawData, int $unitId = 0, ?int $transactionId = null)
    {
        $length = strlen($rawData);
        if ($length < 6 || $length > 252 || ord($rawData[0]) !== 0x0E) {
            throw new InvalidArgumentException('Invalid Read Device Identification header or MEI type');
        }
        $code = $this->getReadDeviceIdCode();
        if ($code < 1 || $code > 4 || !in_array($this->getConformityLevel(), [1, 2, 3, 0x81, 0x82, 0x83], true)) {
            throw new InvalidArgumentException('Invalid device identification code or conformity level');
        }
        if (!in_array(ord($rawData[3]), [0, 0xff], true) || (!$this->hasMoreObjects() && $this->getNextObjectId() !== 0)) {
            throw new InvalidArgumentException('Invalid device identification continuation');
        }

        $count = ord($rawData[5]);
        if ($code === ReadDeviceIdentificationRequest::INDIVIDUAL && ($count !== 1 || $this->hasMoreObjects())) {
            throw new InvalidArgumentException('Individual access requires exactly one object');
        }
        $offset = 6;
        for ($i = 0; $i < $count; $i++) {
            if ($offset + 2 > $length) {
                throw new InvalidArgumentException('Missing device identification object header');
            }
            $id = ord($rawData[$offset++]);
            $size = ord($rawData[$offset++]);
            if (isset($this->objects[$id]) || $offset + $size > $length) {
                throw new InvalidArgumentException('Duplicate or incomplete device identification object');
            }
            $this->objects[$id] = substr($rawData, $offset, $size);
            $offset += $size;
        }
        if ($offset !== $length) {
            throw new InvalidArgumentException('Unexpected data after device identification objects');
        }
        parent::__construct($unitId, $transactionId);
    }

    public function getReadDeviceIdCode(): int
    {
        return ord($this->rawData[1]);
    }

    public function getConformityLevel(): int
    {
        return ord($this->rawData[2]);
    }

    public function hasMoreObjects(): bool
    {
        return ord($this->rawData[3]) === 0xff;
    }

    public function getNextObjectId(): int
    {
        return ord($this->rawData[4]);
    }

    /** @return array<int, string> Raw values keyed by object ID. */
    public function getObjects(): array
    {
        return $this->objects;
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::ENCAPSULATED_INTERFACE_TRANSPORT;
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
