<?php

declare(strict_types=1);

use ModbusTcpClient\Packet\ModbusFunction\ReadExceptionStatusRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadExceptionStatusResponse;
use ModbusTcpClient\Packet\RtuConverter;

require __DIR__ . '/../vendor/autoload.php';

$request = new ReadExceptionStatusRequest(1, 123);
echo 'RTU request: ' . bin2hex(RtuConverter::toRtu($request)) . PHP_EOL;

// Replace this sample with the bytes received from the device (see rtu.php).
$packet = hex2bin('01076de3dd');
/** @var ReadExceptionStatusResponse $response */
$response = RtuConverter::fromRtuOrThrow($packet);
printf("Exception status: 0x%02X\n", $response->getExceptionStatus());
