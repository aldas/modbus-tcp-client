<?php

declare(strict_types=1);

namespace ModbusTcpClient\Network;

use Io\Poll\Context;
use Io\Poll\Event;
use ModbusTcpClient\Composer\Request;
use ModbusTcpClient\Exception\ModbusException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ModbusResponse;
use ModbusTcpClient\Packet\ProtocolDataUnitRequest;
use ModbusTcpClient\Packet\ResponseFactory;
use ModbusTcpClient\Utils\Packet;
use StreamPollHandle;
use Time\Duration;

class NonBlockingClient
{
    use StreamHandler;

    public const OPT_FLAT_REQUEST_RESPONSE = 'flatRequestResponse';
    public const OPT_USE_IO_POLL = 'useIoPoll';
    public const OPT_THROW_ON_ERROR = 'throwOnError';

    /**
     * @var array<string, mixed>
     */
    private array $options = [
        self::OPT_FLAT_REQUEST_RESPONSE => true, // squash sendRequests responses to single array keyed by ... names for read requests
        self::OPT_THROW_ON_ERROR => false
    ];

    /**
     * @param array<string, mixed>|null $options
     */
    public function __construct(?array $options = null)
    {
        $this->options = $this->getMergeOptions($options);
    }

    /**
     * Send multiple modbus packets to server and return responses
     *
     * @param ProtocolDataUnitRequest[] $packets
     * @param string|null $uri
     * @param array<string, mixed>|null $options
     * @return ModbusResponse[]
     */
    public function sendPackets(array $packets, ?string $uri = null, ?array $options = null): array
    {
        $readStreams = [];
        $connections = [];

        $options = $this->getMergeOptions($options);
        $throwOnError = $options[static::OPT_THROW_ON_ERROR] === true;

        if (!empty($uri)) {
            $options['uri'] = mb_strtolower($uri);
        }

        try {
            foreach ($packets as $indexOrKey => $packet) {
                $connection = BinaryStreamConnection::getBuilder()
                    ->setFromOptions($options)
                    ->build();

                $connections[] = $connection->connect();
                $connection->send($packet);

                $readStreams[$indexOrKey] = $connection->getStream();
            }

            $responsePackets = $this->receiveBatch($readStreams, $options);

            // extract values and match them old indexes as function argument had to maintain reliable 'order'
            $result = [];
            foreach ($responsePackets as $indexOrKey => $data) {
                $requestPacket = $packets[$indexOrKey];
                $response = ResponseFactory::parseResponse($data);

                if ($throwOnError && $response instanceof ErrorResponse) {
                    throw new ModbusException('sendPackets resulted with modbus error. msg: ' . $response->getErrorMessage());
                }

                $result[$indexOrKey] = $response->withStartAddress($requestPacket->getStartAddress());
            }
        } finally {
            // try to clean up
            foreach ($connections as $connection) {
                $connection->close();
            }
        }
        return $result;
    }

    /**
     * Send single modbus packet to server and return response
     *
     * @param ProtocolDataUnitRequest $packet
     * @param string|null $uri
     * @param array<string, mixed>|null $options
     * @return ModbusPacket
     */
    public function sendPacket(ModbusPacket $packet, ?string $uri = null, ?array $options = null): ModbusPacket
    {
        $responses = $this->sendPackets([$packet], $uri, $options);
        return reset($responses);
    }

    /**
     * Send multiple requests and extract responses
     *
     * @param Request[] $requests
     * @param array<string, mixed>|null $options options for tcp stream. See 'BinaryStreamConnection' properties.
     * @return ResultContainer
     */
    public function sendRequests(array $requests, ?array $options = null): ResultContainer
    {
        $readStreams = [];
        $connections = [];

        $options = $this->getMergeOptions($options);
        $throwOnError = $options[static::OPT_THROW_ON_ERROR] === true;

        try {
            foreach ($requests as $indexOrKey => $request) {
                $uri = mb_strtolower($request->getUri());
                $packet = $request->getRequest();
                $connection = BinaryStreamConnection::getBuilder()
                    ->setFromOptions(array_merge($options, ['uri' => $uri]))
                    ->build();

                $connections[] = $connection->connect();
                $connection->send($packet);

                $readStreams[$indexOrKey] = $connection->getStream();
            }

            $responsePackets = $this->receiveBatch($readStreams, $options);

            // extract values and match them old indexes as function argument had to maintain reliable 'order'
            $result = [];
            foreach ($responsePackets as $indexOrKey => $data) {
                $readRequest = $requests[$indexOrKey];
                $response = $readRequest->parse($data);

                if ($throwOnError && $response instanceof ErrorResponse) {
                    throw new ModbusException('sendRequests resulted with modbus error. msg: ' . $response->getErrorMessage());
                }
                $result[$indexOrKey] = $response;
            }
        } finally {
            // try to clean up
            foreach ($connections as $connection) {
                $connection->close();
            }
        }

        return $this->extractErrors($result);
    }

    /**
     * @param mixed[] $results
     * @return ResultContainer
     */
    private function extractErrors(array $results): ResultContainer
    {
        $data = [];
        $errors = [];
        foreach ($results as $index => $result) {
            if ($result instanceof ErrorResponse) {
                $errors[$index] = $result;
            } else {
                $data[$index] = $result;
            }
        }

        if (!empty($data) && $this->options[static::OPT_FLAT_REQUEST_RESPONSE] === true) {
            $data = array_merge(...$data);
        }

        return new ResultContainer($data, $errors);
    }

    /**
     * Send single request and extract response
     *
     * @param Request $request
     * @param array<string, mixed>|null $options
     * @return ResultContainer
     */
    public function sendRequest(Request $request, ?array $options = null): ResultContainer
    {
        return $this->sendRequests([$request], $options);
    }

    /**
     * @param array<string, mixed>|null $options
     * @return array<string, mixed>
     */
    private function getMergeOptions(?array $options = null): array
    {
        if (!empty($options)) {
            return array_merge($this->options, $options);
        }
        return $this->options;
    }

    /**
     * @param resource[] $streams
     * @param array<string, mixed> $options
     * @return string[]
     */
    private function receiveBatch(array $streams, array $options): array
    {
        $logger = $options['logger'] ?? null;
        $timeout = $options['readTimeoutSec'] ?? null;

        if (empty($options[self::OPT_USE_IO_POLL]) || \count($streams) < 2
            || !class_exists(Context::class) || !class_exists(StreamPollHandle::class)
            || !interface_exists(\Io\Poll\Handle::class) || !class_exists(Event::class) || !class_exists(Duration::class)) {
            return $this->receiveFrom($streams, $timeout, $logger);
        }

        $poll = new Context();
        foreach ($streams as $key => $stream) {
            /** @var StreamPollHandle&\Io\Poll\Handle $handle */
            $handle = new StreamPollHandle($stream);
            $poll->add($handle, [Event::Read], $key);
        }

        $responses = [];
        $remaining = \count($streams);
        $isComplete = $this->getIsCompleteCallback();
        $timeoutNs = (int)(($timeout ?? 0.3) * 1e9);
        $deadline = hrtime(true) + $timeoutNs;
        while ($remaining > 0) {
            $ready = $poll->wait(Duration::fromNanoseconds((int)max(0, $deadline - hrtime(true))));
            if (!$ready) {
                throw new IOException('Read total timeout expired');
            }

            $logger?->debug('Polling data');
            foreach ($ready as $watcher) {
                $key = $watcher->getData();
                $stream = $streams[$key];
                $data = fread($stream, 260); // Maximum Modbus TCP ADU size
                if ($data === false || ($data === '' && feof($stream))) {
                    throw new IOException('Failed to read Modbus response');
                }
                if ($data === '') {
                    continue;
                }

                $logger?->debug('Stream '.(int)$stream." @ index: {$key} received data: ", unpack('H*', $data));
                $responses[$key] = ($responses[$key] ?? '') . $data;
                if ($isComplete($responses[$key], $key)) {
                    $watcher->remove();
                    --$remaining;
                    $deadline = hrtime(true) + $timeoutNs;
                }
            }

            if ($remaining && hrtime(true) >= $deadline) {
                throw new IOException('Read total timeout expired');
            }
        }

        return $responses;
    }

    protected function getIsCompleteCallback(): callable
    {
        return static function ($binaryData, $streamIndex) {
            return Packet::isCompleteLength($binaryData);
        };
    }
}
