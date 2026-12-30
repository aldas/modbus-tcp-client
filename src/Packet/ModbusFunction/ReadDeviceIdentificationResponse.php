<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusResponse;
use ModbusTcpClient\Packet\ProtocolDataUnit;
use ModbusTcpClient\Utils\Types;

/**
 * Response for Read Device Identification (FC=43, 0x2B)
 *
 * Example packet: \x00\x7b\x00\x00\x00\x11\x01\x2b\x0e\x01\x83\xff\x02\x02\x00\x03\x41\x42\x43\x01\x02\x58\x31
 * \x00\x7b - transaction id
 * \x00\x00 - protocol id
 * \x00\x11 - number of bytes to follow
 * \x01 - unit id
 * \x2b - function code
 * \x0e - MEI type
 * \x01 - read device ID code
 * \x83 - conformity level
 * \xff - more follows
 * \x02 - next object id
 * \x02 - number of objects
 * \x00\x03\x41\x42\x43 - object id, length and value (ABC)
 * \x01\x02\x58\x31 - object id, length and value (X1)
 */
class ReadDeviceIdentificationResponse extends ProtocolDataUnit implements ModbusResponse
{
    /** @var array<int, string> Object ID to raw value. */
    private array $objects = [];

    /**
     * @var int access type
     */
    private int $readDeviceIdCode;

    /**
     * @var int supported identification level
     */
    private int $conformityLevel;

    /**
     * @var bool whether another page follows
     */
    private bool $moreObjects;

    /**
     * @var int first object id on the next page
     */
    private int $nextObjectId;

    public function __construct(string $rawData, int $unitId = 0, ?int $transactionId = null)
    {
        $this->validate($rawData);
        $this->readDeviceIdCode = Types::parseByte($rawData[1]);
        $this->conformityLevel = Types::parseByte($rawData[2]);
        $this->moreObjects = Types::parseByte($rawData[3]) === 0xff;
        $this->nextObjectId = Types::parseByte($rawData[4]);
        $this->parseObjects($rawData);

        parent::__construct($unitId, $transactionId);
    }

    private function validate(string $rawData): void
    {
        $length = strlen($rawData);
        if ($length < 6 || $length > 252 || Types::parseByte($rawData[0]) !== 0x0E) {
            throw new InvalidArgumentException('Invalid Read Device Identification header or MEI type');
        }
        $code = Types::parseByte($rawData[1]);
        if ($code < 1 || $code > 4 || !in_array(Types::parseByte($rawData[2]), [1, 2, 3, 0x81, 0x82, 0x83], true)) {
            throw new InvalidArgumentException('Invalid device identification code or conformity level');
        }
        if (!in_array(Types::parseByte($rawData[3]), [0, 0xff], true) || (Types::parseByte($rawData[3]) === 0 && Types::parseByte($rawData[4]) !== 0)) {
            throw new InvalidArgumentException('Invalid device identification continuation');
        }

        $count = Types::parseByte($rawData[5]);
        if ($code === ReadDeviceIdentificationRequest::INDIVIDUAL && ($count !== 1 || Types::parseByte($rawData[3]) !== 0)) {
            throw new InvalidArgumentException('Individual access requires exactly one object');
        }
    }

    private function parseObjects(string $rawData): void
    {
        $length = strlen($rawData);
        $count = Types::parseByte($rawData[5]);
        $offset = 6;
        for ($i = 0; $i < $count; $i++) {
            if ($offset + 2 > $length) {
                throw new InvalidArgumentException('Missing device identification object header');
            }
            $id = Types::parseByte($rawData[$offset++]);
            $size = Types::parseByte($rawData[$offset++]);
            if (isset($this->objects[$id]) || $offset + $size > $length) {
                throw new InvalidArgumentException('Duplicate or incomplete device identification object');
            }
            $this->objects[$id] = substr($rawData, $offset, $size);
            $offset += $size;
        }
        if ($offset !== $length) {
            throw new InvalidArgumentException('Unexpected data after device identification objects');
        }
    }

    public function getReadDeviceIdCode(): int
    {
        return $this->readDeviceIdCode;
    }

    public function getConformityLevel(): int
    {
        return $this->conformityLevel;
    }

    public function hasMoreObjects(): bool
    {
        return $this->moreObjects;
    }

    public function getNextObjectId(): int
    {
        return $this->nextObjectId;
    }

    /** @return array<int, string> Raw values keyed by object ID. */
    public function getObjects(): array
    {
        return $this->objects;
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::ENCAPSULATED_INTERFACE_TRANSPORT; // 43 (0x2B)
    }

    public function __toString(): string
    {
        $objects = b'';
        foreach ($this->objects as $id => $value) {
            $objects .= Types::toByte($id) . Types::toByte(strlen($value)) . $value;
        }

        return b''
            . $this->getHeader()->__toString()
            . Types::toByte($this->getFunctionCode())
            . Types::toByte(0x0E)
            . Types::toByte($this->readDeviceIdCode)
            . Types::toByte($this->conformityLevel)
            . Types::toByte($this->moreObjects ? 0xff : 0)
            . Types::toByte($this->nextObjectId)
            . Types::toByte(count($this->objects))
            . $objects;
    }

    protected function getLengthInternal(): int
    {
        $length = 7; // function code (1) and device identification header (6)
        foreach ($this->objects as $value) {
            $length += 2 + strlen($value); // object id (1), length (1) and value (N)
        }
        return $length;
    }

    public function withStartAddress(int $startAddress): static
    {
        return clone $this;
    }
}
