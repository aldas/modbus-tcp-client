<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusApplicationHeader;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusRequest;
use ModbusTcpClient\Packet\ProtocolDataUnit;
use ModbusTcpClient\Utils\Types;

/**
 * Request for Read Device Identification (FC=43, 0x2B)
 *
 * Example packet: \x00\x7b\x00\x00\x00\x05\x01\x2b\x0e\x01\x00
 * \x00\x7b - transaction id
 * \x00\x00 - protocol id
 * \x00\x05 - number of bytes to follow
 * \x01 - unit id
 * \x2b - function code
 * \x0e - MEI type
 * \x01 - read device ID code
 * \x00 - first object id
 */
class ReadDeviceIdentificationRequest extends ProtocolDataUnit implements ModbusRequest
{
    public const BASIC = 1;
    public const REGULAR = 2;
    public const EXTENDED = 3;
    public const INDIVIDUAL = 4;

    /**
     * @var int access type
     */
    private int $readDeviceIdCode;

    /**
     * @var int first requested object id
     */
    private int $objectId;

    public function __construct(
        int $readDeviceIdCode = self::BASIC,
        int $objectId = 0,
        int $unitId = 0,
        ?int $transactionId = null
    ) {
        $this->validate($readDeviceIdCode, $objectId);
        $this->readDeviceIdCode = $readDeviceIdCode;
        $this->objectId = $objectId;

        parent::__construct($unitId, $transactionId);
    }

    private function validate(int $readDeviceIdCode, int $objectId): void
    {
        if ($readDeviceIdCode < 1 || $readDeviceIdCode > 4 || $objectId < 0 || $objectId > 255) {
            throw new InvalidArgumentException('Invalid read device ID code or object ID', 3);
        }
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
        return ModbusPacket::ENCAPSULATED_INTERFACE_TRANSPORT; // 43 (0x2B)
    }

    protected function getLengthInternal(): int
    {
        return 4; // function code (1), MEI type (1), access type (1), object id (1)
    }

    public function __toString(): string
    {
        return b''
            . $this->getHeader()->__toString()
            . Types::toByte($this->getFunctionCode())
            . Types::toByte(0x0E)
            . Types::toByte($this->readDeviceIdCode)
            . Types::toByte($this->objectId);
    }

    /**
     * Parses a ReadDeviceIdentificationRequest or returns an ErrorResponse on failure.
     */
    public static function parse(string $binaryString): ReadDeviceIdentificationRequest|ErrorResponse
    {
        return self::parsePacket(
            $binaryString,
            11,
            ModbusPacket::ENCAPSULATED_INTERFACE_TRANSPORT,
            static function (int $transactionId, int $unitId) use ($binaryString) {
                if (strlen($binaryString) !== 11) {
                    return new ErrorResponse(
                        new ModbusApplicationHeader(2, $unitId, $transactionId),
                        ModbusPacket::ENCAPSULATED_INTERFACE_TRANSPORT,
                        3 // Illegal data value
                    );
                }
                if (Types::parseByte($binaryString[8]) !== 0x0E) {
                    return new ErrorResponse(
                        new ModbusApplicationHeader(2, $unitId, $transactionId),
                        ModbusPacket::ENCAPSULATED_INTERFACE_TRANSPORT,
                        1 // Illegal function
                    );
                }
                return new self(Types::parseByte($binaryString[9]), Types::parseByte($binaryString[10]), $unitId, $transactionId);
            }
        );
    }
}
