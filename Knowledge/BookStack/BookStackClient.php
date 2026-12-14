<?php

namespace Modules\Wiki\Knowledge\BookStack;

use Modules\Wiki\Knowledge\HttpTransport;

/**
 * BookStack REST API — Token id:secret, mostly GET/POST under /api.
 */
class BookStackClient
{
    /** @var HttpTransport */
    protected $http;

    public function __construct(HttpTransport $http)
    {
        $this->http = $http;
    }

    /**
     * @param string $apiKey tokenId:tokenSecret
     * @return string|null
     */
    public function authorizationHeader(#[\SensitiveParameter] $apiKey)
    {
        $apiKey = trim((string) $apiKey);
        if ($apiKey === '' || strpos($apiKey, ':') === false) {
            return null;
        }

        return 'Token '.$apiKey;
    }

    /**
     * @param string $baseUrl
     * @param string $apiKey
     * @param string $method
     * @param string $path e.g. pages/1
     * @param array|null $body
     * @param array $query
     * @return array{ok:bool, data:mixed, status:int, error:?string}
     */
    public function call($baseUrl, #[\SensitiveParameter] $apiKey, $method, $path, $body = null, array $query = [])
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

        $auth = $this->authorizationHeader($apiKey);
        if ($auth === null) {
            return [
                'ok' => false,
                'data' => null,
                'status' => 0,
                'error' => 'invalid_token_format',
            ];
        }

        $url = rtrim($baseUrl, '/').'/api/'.ltrim((string) $path, '/');
        if ($query) {
            $url .= (strpos($url, '?') === false ? '?' : '&').http_build_query($query);
        }

        $response = $this->http->requestJson($method, $url, $auth, $body);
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
        if ($status < 200 || $status >= 300) {
            $msg = 'http_'.$status;
            if (is_array($bodyData) && isset($bodyData['error']['message'])) {
                $msg = (string) $bodyData['error']['message'];
            }

            return [
                'ok' => false,
                'data' => $bodyData,
                'status' => $status,
                'error' => $msg,
            ];
        }

        return [
            'ok' => true,
            'data' => $bodyData,
            'status' => $status,
            'error' => null,
        ];
    }
}
