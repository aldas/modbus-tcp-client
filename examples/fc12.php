<?php

declare(strict_types=1);

use ModbusTcpClient\Packet\ModbusFunction\GetCommEventLogRequest;
use ModbusTcpClient\Packet\ModbusFunction\GetCommEventLogResponse;
use ModbusTcpClient\Packet\RtuConverter;

require __DIR__ . '/../vendor/autoload.php';

$request = new GetCommEventLogRequest(1, 123);
echo 'RTU request: ' . bin2hex(RtuConverter::toRtu($request)) . PHP_EOL;

// Replace this sample with the bytes received from the device (see rtu.php).
$packet = hex2bin('010c0800000108012120000dc1');
/** @var GetCommEventLogResponse $response */
$response = RtuConverter::fromRtuOrThrow($packet);
printf("Status: %d, events: %d, messages: %d\n", $response->getStatus(), $response->getEventCount(), $response->getMessageCount());
print_r($response->getEvents());
