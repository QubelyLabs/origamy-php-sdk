<?php

declare(strict_types=1);

namespace Origamy\Dispatcher;

use Origamy\Exceptions\DispatchException;

class HttpDispatcher implements DispatcherInterface
{
    /** 4xx statuses worth another try. Every 5xx is retried too. */
    private const RETRY_STATUSES = [408, 429];

    /** curl errors caused by the configured endpoint, not by the network. */
    private const PERMANENT_CURL_ERRORS = [CURLE_UNSUPPORTED_PROTOCOL, CURLE_URL_MALFORMAT];

    private int $timeoutSeconds;

    public function __construct(
        private DispatcherConfig $config,
        int $timeoutSeconds = 10,
    ) {
        $this->timeoutSeconds = $timeoutSeconds;
    }

    public function send(string $payload): void
    {
        $endpoint = rtrim($this->config->endpoint ?: 'https://events.origamy.io', '/');
        $url      = $endpoint . '/v1/batch';
        $version  = $this->config->version ?: '3.0.0';

        $ch = curl_init($url);
        if ($ch === false) {
            throw new \RuntimeException('curl_init failed');
        }

        $auth = base64_encode($this->config->writeKey . ':');

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeoutSeconds,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($payload),
                'Authorization: Basic ' . $auth,
                'User-Agent: origamy-php (version: ' . $version . ')',
            ],
        ]);
        // The _STR option needs PHP 8.3 and curl 7.85.
        if (defined('CURLOPT_PROTOCOLS_STR')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS_STR, 'http,https');
        } else {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
        }

        $body       = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError  = curl_error($ch);

        if ($body === false) {
            $this->errorf('sending request - %s', $curlError);
            throw new DispatchException(
                'curl error: ' . $curlError,
                retryable: !in_array(curl_errno($ch), self::PERMANENT_CURL_ERRORS, true),
            );
        }

        if ($statusCode >= 300) {
            $this->logf('response %d – %s', $statusCode, (string) $body);
            throw new DispatchException(
                sprintf('%d response from API', $statusCode),
                $statusCode,
                $statusCode >= 500 || in_array($statusCode, self::RETRY_STATUSES, true),
            );
        }

        $this->debugf('response %d', $statusCode);
    }

    public function close(): void {}

    private function debugf(string $format, mixed ...$args): void
    {
        if ($this->config->verbose) {
            $this->logf($format, ...$args);
        }
    }

    private function logf(string $format, mixed ...$args): void
    {
        // Logging must never fail a delivery.
        try { $this->config->logger?->logf($format, ...$args); } catch (\Throwable) {}
    }

    private function errorf(string $format, mixed ...$args): void
    {
        try { $this->config->logger?->errorf($format, ...$args); } catch (\Throwable) {}
    }
}
