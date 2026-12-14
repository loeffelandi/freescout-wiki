<?php

namespace Modules\Wiki\Knowledge;

/**
 * Server-side HTTPS JSON transport with configurable Authorization.
 */
class CurlHttpTransport implements HttpTransport
{
    /** @var int */
    protected $timeout;

    /**
     * @param int $timeout
     */
    public function __construct($timeout = 10)
    {
        $this->timeout = max(1, (int) $timeout);
    }

    /**
     * @return int
     */
    public function timeout()
    {
        return $this->timeout;
    }

    /**
     * @param int $timeout
     * @return self
     */
    public function withTimeout($timeout)
    {
        return new self($timeout);
    }

    /**
     * {@inheritdoc}
     */
    public function postJson($url, #[\SensitiveParameter] $apiKey, array $body)
    {
        return $this->requestJson('POST', $url, 'Bearer '.$apiKey, $body);
    }

    /**
     * {@inheritdoc}
     */
    public function requestJson($method, $url, #[\SensitiveParameter] $authorizationHeader, $body = null)
    {
        $url = trim((string) $url);
        if (!preg_match('#^https://#i', $url)) {
            return [
                'status' => 0,
                'body' => null,
                'raw' => '',
                'error' => 'https_required',
            ];
        }

        $method = strtoupper(trim((string) $method));
        if ($method === '') {
            $method = 'GET';
        }

        $headers = [
            'Accept: application/json',
            'Authorization: '.$authorizationHeader,
        ];

        $payload = null;
        if ($body !== null) {
            $payload = json_encode($body);
            if ($payload === false) {
                return [
                    'status' => 0,
                    'body' => null,
                    'raw' => '',
                    'error' => 'json_encode_failed',
                ];
            }
            $headers[] = 'Content-Type: application/json';
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return [
                'status' => 0,
                'body' => null,
                'raw' => '',
                'error' => 'curl_init_failed',
            ];
        }

        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $this->timeout,
        ];
        if ($payload !== null) {
            $opts[CURLOPT_POSTFIELDS] = $payload;
        }

        curl_setopt_array($ch, $opts);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        // Do not call curl_close(): PHP 8.5 deprecates it and FreeScout turns
        // that into a 500 ErrorException.

        if ($raw === false) {
            return [
                'status' => $status,
                'body' => null,
                'raw' => '',
                'error' => $curlError !== '' ? $curlError : 'curl_exec_failed',
            ];
        }

        $decoded = json_decode($raw, true);

        return [
            'status' => $status,
            'body' => is_array($decoded) ? $decoded : null,
            'raw' => (string) $raw,
            'error' => null,
        ];
    }
}
