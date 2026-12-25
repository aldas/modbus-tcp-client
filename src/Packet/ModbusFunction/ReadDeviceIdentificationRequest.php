<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusRequest;
use ModbusTcpClient\Packet\ProtocolDataUnit;

/** Read Device Identification (43). */
class ReadDeviceIdentificationRequest extends ProtocolDataUnit implements ModbusRequest
{
    public const BASIC = 1;
    public const REGULAR = 2;
    public const EXTENDED = 3;
    public const INDIVIDUAL = 4;

    public function __construct(
        private int $readDeviceIdCode = self::BASIC,
        private int $objectId = 0,
        int $unitId = 0,
        ?int $transactionId = null
    ) {
        if ($readDeviceIdCode < 1 || $readDeviceIdCode > 4 || $objectId < 0 || $objectId > 255) {
            throw new InvalidArgumentException('Invalid read device ID code or object ID', 3);
        }
        parent::__construct($unitId, $transactionId);
    }

    public function getReadDeviceIdCode(): int
    {
        return $this->readDeviceIdCode;
    }

    public function getObjectId(): int
    {
        return $this->objectId;
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::ENCAPSULATED_INTERFACE_TRANSPORT;
    }

    protected function getLengthInternal(): int
    {
        return 4;
    }

    public function __toString(): string
    {
        return $this->getHeader() . chr($this->getFunctionCode()) . pack("CCC", 0x0E, $this->readDeviceIdCode, $this->objectId);
    }

    public static function parse(string $binaryString): ReadDeviceIdentificationRequest|ErrorResponse
    {
        return self::parsePacket(
            $binaryString,
            11,
            ModbusPacket::ENCAPSULATED_INTERFACE_TRANSPORT,
            static function (int $transactionId, int $unitId) use ($binaryString) {
                if (strlen($binaryString) !== 11) {
                    throw new InvalidArgumentException('Invalid Read Device Identification request length', 3);
                }
                if (ord($binaryString[8]) !== 0x0E) {
                    throw new InvalidArgumentException('Unsupported MEI type', 1);
                }
                return new self(ord($binaryString[9]), ord($binaryString[10]), $unitId, $transactionId);
            }
        );
    }
}
