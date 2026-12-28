<?php

declare(strict_types=1);

use ModbusTcpClient\Packet\ModbusFunction\ReadFifoQueueRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadFifoQueueResponse;
use ModbusTcpClient\Packet\RtuConverter;

require __DIR__ . '/../vendor/autoload.php';

$request = new ReadFifoQueueRequest(0x04de, 1, 123);
echo 'RTU request: ' . bin2hex(RtuConverter::toRtu($request)) . PHP_EOL;

// Replace this sample with the bytes received from the device (see rtu.php).
$packet = hex2bin('01180008000301b8128431e2c2e3');
/** @var ReadFifoQueueResponse $response */
$response = RtuConverter::fromRtuOrThrow($packet);
print_r($response->getRegisters());
