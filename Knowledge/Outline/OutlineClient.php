<?php

namespace Modules\Wiki\Knowledge\Outline;

use Modules\Wiki\Knowledge\HttpTransport;

/**
 * Thin Outline HTTPS API client. Only this class knows Outline endpoints.
 */
class OutlineClient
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
     * @param string $method e.g. groups.list
     * @param array $body
     * @return array{ok:bool, data:mixed, status:int, error:?string}
     */
    public function call($baseUrl, #[\SensitiveParameter] $apiKey, $method, array $body = [])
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

        $url = rtrim($baseUrl, '/').'/api/'.$method;
        $response = $this->http->postJson($url, $apiKey, $body);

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

        if (array_key_exists('ok', $bodyData) && !$bodyData['ok']) {
            $message = isset($bodyData['message']) ? (string) $bodyData['message'] : 'api_error';

            return [
                'ok' => false,
                'data' => $bodyData,
                'status' => $status,
                'error' => $message,
            ];
        }

        return [
            'ok' => true,
            'data' => isset($bodyData['data']) ? $bodyData['data'] : $bodyData,
            'policies' => isset($bodyData['policies']) && is_array($bodyData['policies']) ? $bodyData['policies'] : [],
            'status' => $status,
            'error' => null,
        ];
    }
}
