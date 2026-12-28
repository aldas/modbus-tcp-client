<?php

declare(strict_types=1);

use ModbusTcpClient\Packet\ModbusFunction\ReportServerIDRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReportServerIDResponse;
use ModbusTcpClient\Packet\RtuConverter;

require __DIR__ . '/../vendor/autoload.php';

$request = new ReportServerIDRequest(1, 123);
echo 'RTU request: ' . bin2hex(RtuConverter::toRtu($request)) . PHP_EOL;

// Replace this sample with the bytes received from the device (see rtu.php).
$packet = hex2bin('01110412ff41427c68');
// The byte count includes the run indicator and additional data. Set the ID length to match the device.
ReportServerIDResponse::$defaultServerIDLength = 1;
/** @var ReportServerIDResponse $response */
$response = RtuConverter::fromRtuOrThrow($packet);
printf("Server ID: %s, status: %d\n", bin2hex($response->getServerID()), $response->getStatus());
print_r($response->getAdditionalDataBytes());
