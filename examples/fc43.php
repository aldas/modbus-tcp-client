<?php

declare(strict_types=1);

use ModbusTcpClient\Packet\ModbusFunction\ReadDeviceIdentificationRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadDeviceIdentificationResponse;
use ModbusTcpClient\Packet\RtuConverter;

require __DIR__ . '/../vendor/autoload.php';

$request = new ReadDeviceIdentificationRequest(ReadDeviceIdentificationRequest::BASIC, 0, 1, 123);
echo 'RTU request: ' . bin2hex(RtuConverter::toRtu($request)) . PHP_EOL;

// Replace this sample with the bytes received from the device (see rtu.php).
$packet = hex2bin('012b0e0183ff0202000341424301025831f77b');
/** @var ReadDeviceIdentificationResponse $response */
$response = RtuConverter::fromRtuOrThrow($packet);
print_r($response->getObjects());
if ($response->hasMoreObjects()) {
    $next = new ReadDeviceIdentificationRequest($response->getReadDeviceIdCode(), $response->getNextObjectId(), 1);
    echo 'Next request: ' . $next->toHex() . PHP_EOL;
}
