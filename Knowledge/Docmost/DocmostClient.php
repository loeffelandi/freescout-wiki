<?php

namespace Modules\Wiki\Knowledge\Docmost;

use Modules\Wiki\Knowledge\HttpTransport;

/**
 * Docmost REST API (mostly POST + JSON, Bearer key). Enterprise API keys.
 */
class DocmostClient
{
    /** @var HttpTransport */
    protected $http;

    public function __construct(HttpTransport $http)
    {
        $this->http = $http;
    }

    /**
     * @param string $baseUrl
     * @param string $apiKey
     * @param string $path e.g. pages/info (no leading slash)
     * @param array|null $body
     * @return array{ok:bool, data:mixed, status:int, error:?string}
     */
    public function call($baseUrl, #[\SensitiveParameter] $apiKey, $path, $body = [])
    {
        $baseUrl = trim((string) $baseUrl);
        if (!preg_match('#^https://#i', $baseUrl)) {
            return [
                'ok' => false,
                'data' => null,
                'status' => 0,
                'error' => 'https_required',
            ];
        }

        $url = rtrim($baseUrl, '/').'/api/'.ltrim((string) $path, '/');
        $response = $this->http->requestJson('POST', $url, 'Bearer '.$apiKey, is_array($body) ? $body : []);

        if ($response['error']) {
            return [
                'ok' => false,
                'data' => null,
                'status' => (int) $response['status'],
                'error' => $response['error'],
            ];
        }

        $status = (int) $response['status'];
        $bodyData = $response['body'];
        if ($status < 200 || $status >= 300 || !is_array($bodyData)) {
            return [
                'ok' => false,
                'data' => $bodyData,
                'status' => $status,
                'error' => 'http_'.$status,
            ];
        }

        if (array_key_exists('success', $bodyData) && !$bodyData['success']) {
            return [
                'ok' => false,
                'data' => $bodyData,
                'status' => $status,
                'error' => isset($bodyData['message']) ? (string) $bodyData['message'] : 'api_error',
            ];
        }

        return [
            'ok' => true,
            'data' => array_key_exists('data', $bodyData) ? $bodyData['data'] : $bodyData,
            'status' => $status,
            'error' => null,
        ];
    }
}
