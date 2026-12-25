<?php

declare(strict_types=1);

namespace ModbusTcpClient\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusRequest;
use ModbusTcpClient\Packet\ProtocolDataUnitRequest;

/** Read FIFO Queue (24). */
class ReadFifoQueueRequest extends ProtocolDataUnitRequest implements ModbusRequest
{
    public function __construct(int $startAddress, int $unitId = 0, ?int $transactionId = null)
    {
        parent::__construct($startAddress, $unitId, $transactionId);
        $this->validate();
    }

    public function getFunctionCode(): int
    {
        return ModbusPacket::READ_FIFO_QUEUE;
    }

    public static function parse(string $binaryString): ReadFifoQueueRequest|ErrorResponse
    {
        return self::parseStartAddressPacket(
            $binaryString,
            10,
            ModbusPacket::READ_FIFO_QUEUE,
            static function (int $transactionId, int $unitId, int $startAddress) use ($binaryString) {
                if (strlen($binaryString) !== 10) {
                    throw new InvalidArgumentException('Invalid Read FIFO Queue request length', 3);
                }
                return new self($startAddress, $unitId, $transactionId);
            }
        );
    }
}
