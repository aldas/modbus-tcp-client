<?php

declare(strict_types=1);

namespace ModbusTcpClient\Network;

use Io\Poll\Context;
use Io\Poll\Event;
use Io\Poll\Handle;
use ModbusTcpClient\Utils\Packet;
use Psr\Log\LoggerInterface;
use StreamPollHandle;
use Time\Duration;

trait IoPollStreamHandler
{
    private static function supportsIoPoll(): bool
    {
        return class_exists(Context::class, false)
            && class_exists(StreamPollHandle::class, false)
            && interface_exists(Handle::class, false)
            && class_exists(Event::class, false)
            && class_exists(Duration::class, false);
    }

    /**
     * Unlike receiveFrom(), which passes the full stream list to stream_select()
     * on each iteration, register each stream once and remove it after one
     * complete response. Keep partial frames under their original request keys.
     * Only a complete response resets the timeout for the remaining streams.
     *
     * @param resource[] $streams
     * @return string[]
     */
    private function receiveFromPoll(array $streams, ?float $timeout, ?LoggerInterface $logger): array
    {
        $poll = new Context();
        foreach ($streams as $key => $stream) {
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
                $data = fread($stream, Packet::MAX_TCP_ADU_LENGTH);
                if ($data === false) {
                    throw new IOException("Failed to read Modbus response for request {$key}");
                }
                if ($data === '') {
                    if (feof($stream)) {
                        throw new IOException("Unexpected EOF while reading Modbus response for request {$key}");
                    }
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
}
