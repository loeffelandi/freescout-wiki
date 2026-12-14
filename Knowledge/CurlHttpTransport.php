<?php

namespace Modules\Wiki\Knowledge;

/**
 * Server-side HTTPS JSON POST with Bearer auth.
 */
class CurlHttpTransport implements HttpTransport
{
    /**
     * {@inheritdoc}
     */
    public function postJson($url, #[\SensitiveParameter] $apiKey, array $body)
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

        $payload = json_encode($body);
        if ($payload === false) {
            return [
                'status' => 0,
                'body' => null,
                'raw' => '',
                'error' => 'json_encode_failed',
            ];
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

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer '.$apiKey,
            ],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
        ]);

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
