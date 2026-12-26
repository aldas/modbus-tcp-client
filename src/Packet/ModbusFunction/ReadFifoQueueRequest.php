<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusApplicationHeader;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusRequest;
use ModbusTcpClient\Packet\ProtocolDataUnitRequest;

/**
 * Request for Read FIFO Queue (FC=24, 0x18)
 *
 * Example packet: \x00\x7b\x00\x00\x00\x04\x01\x18\x04\xde
 * \x00\x7b - transaction id
 * \x00\x00 - protocol id
 * \x00\x04 - number of bytes to follow
 * \x01 - unit id
 * \x18 - function code
 * \x04\xde - FIFO pointer address
 */
class ReadFifoQueueRequest extends ProtocolDataUnitRequest implements ModbusRequest
{
    public function __construct(int $startAddress, int $unitId = 0, ?int $transactionId = null)
    {
        parent::__construct($startAddress, $unitId, $transactionId);
        $this->validate();
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::READ_FIFO_QUEUE; // 24 (0x18)
    }

    /**
     * Parses a ReadFifoQueueRequest or returns an ErrorResponse on failure.
     */
    public static function parse(string $binaryString): ReadFifoQueueRequest|ErrorResponse
    {
        return self::parseStartAddressPacket(
            $binaryString,
            10,
            ModbusPacket::READ_FIFO_QUEUE,
            static function (int $transactionId, int $unitId, int $startAddress) use ($binaryString) {
                if (strlen($binaryString) !== 10) {
                    return new ErrorResponse(
                        new ModbusApplicationHeader(2, $unitId, $transactionId),
                        ModbusPacket::READ_FIFO_QUEUE,
                        3 // Illegal data value
                    );
                }
                return new self($startAddress, $unitId, $transactionId);
            }
        );
    }
}
