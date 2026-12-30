<?php

declare(strict_types=1);

namespace ModbusTcpClient\Composer\Read\Register;

use ModbusTcpClient\Composer\AddressSplitter;

class ReadRegisterAddressSplitter extends AddressSplitter
{
    public const MAX_REGISTERS_PER_MODBUS_REQUEST = 125;

    protected function getMaxAddressesPerModbusRequest(): int
    {
        // AddressSplitter splits at the first disallowed quantity.
        return static::MAX_REGISTERS_PER_MODBUS_REQUEST + 1;
    }

    /** @var string */
    private string $requestClass;

    public function __construct(string $requestClass)
    {
        $this->requestClass = $requestClass;
    }

    /**
     * @param string $uri
     * @param ReadRegisterAddress[] $addressesChunk
     * @param int $startAddress
     * @param int $quantity
     * @param int $unitId
     * @return ReadRegisterRequest
     */
    protected function createRequest(string $uri, array $addressesChunk, int $startAddress, int $quantity, int $unitId = 0): ReadRegisterRequest
    {
        return new ReadRegisterRequest($uri, $addressesChunk, new $this->requestClass($startAddress, $quantity, $unitId));
    }
}
