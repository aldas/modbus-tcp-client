<?php

declare(strict_types=1);

namespace ModbusTcpClient\Network;

use ModbusTcpClient\Utils\Packet;
use Psr\Log\LoggerInterface;

trait StreamHandler
{
    /**
     * Read one response per stream, preserving any following TCP frames.
     *
     * @param resource[] $readStreams
     * @param float|null $timeout
     * @param LoggerInterface|null $logger
     * @return string[]
     */
    protected function receiveFrom(array $readStreams, ?float $timeout = null, ?LoggerInterface $logger = null): array
    {
        if ($timeout === null) {
            $timeout = 0.3;
        }

        $responsesToWait = \count($readStreams);
        // map streams by their ID so we could reliably return data when we receive it in different order
        $streamMap = [];
        foreach ($readStreams as $indexOrKey => $stream) {
            $streamMap[(int)$stream] = $indexOrKey;
        }

        $result = [];
        $tcpStreams = [];
        if ($this->getIsCompleteCallback() === [Packet::class, 'isCompleteLength']) {
            foreach ($readStreams as $index => $stream) {
                $tcpStreams[$index] = str_starts_with(stream_get_meta_data($stream)['stream_type'], 'tcp_socket');
            }
        }
        $lastAccess = microtime(true);
        $timeoutUsec = (int)(($timeout - (int)$timeout) * 1e6);
        $write = [];
        $except = [];
        while ($responsesToWait > 0) {
            $read = $readStreams;

            /**
             * On success stream_select returns the number of
             * stream resources contained in the modified arrays, which may be zero if
             * the timeout expires before anything interesting happens. On error false
             * is returned and a warning raised (this can happen if the system call is
             * interrupted by an incoming signal).
             */
            $modifiedStreams = stream_select(
                $read,
                $write,
                $except,
                (int)$timeout,
                $timeoutUsec
            );
            if (false === $modifiedStreams) {
                throw new IOException('stream_select interrupted by an incoming signal');
            }

            if (0 === $modifiedStreams) {
                throw new IOException('Read total timeout expired');
            }

            $logger?->debug('Polling data');

            $dataReceived = false;
            foreach ($read as $stream) {
                $streamId = (int)$stream;

                $streamIndex = $streamMap[$streamId] ?? null;
                if ($streamIndex !== null) {
                    $length = 256;
                    if ($tcpStreams[$streamIndex] ?? false) {
                        // Leave any subsequent frames in the stream buffer for the next receive().
                        $buffer = $result[$streamIndex] ?? '';
                        $size = strlen($buffer);
                        $length = 6 - $size;
                        if ($size >= 6) {
                            $bodyLength = unpack('n', $buffer, 4)[1];
                            if ($bodyLength < 2 || $bodyLength > 254) {
                                throw new IOException('Invalid Modbus TCP frame length');
                            }
                            $length += $bodyLength;
                        }
                    }
                    $data = fread($stream, $length);
                    if ($data === false) {
                        throw new IOException('fread error during receiveFrom');
                    }
                    if ($data !== '') {
                        $logger?->debug("Stream {$streamId} @ index: {$streamIndex} received data: ", unpack('H*', $data));
                        $packetData = ($result[$streamIndex] ?? b'') . $data;
                        $result[$streamIndex] = $packetData;

                        if ($this->getIsCompleteCallback()($packetData, $streamIndex)) {
                            // happy path, got exactly what we expect
                            // or response is an modbus error packet. nothing to wait anymore
                            unset($readStreams[$streamIndex]);
                            $responsesToWait--;

                            $dataReceived = true;
                        }
                    }
                }
            }

            if (!$dataReceived) {
                $timeSpentWaiting = microtime(true) - $lastAccess;
                if ($timeSpentWaiting >= $timeout) {
                    throw new IOException('Read total timeout expired');
                }
            } else {
                $lastAccess = microtime(true);
            }

        }
        return $result;
    }
}
