<?php

namespace Modules\Wiki\Knowledge\Confluence;

use Modules\Wiki\Knowledge\HttpTransport;

/**
 * Confluence Cloud REST — Basic email:apiToken.
 */
class ConfluenceClient
{
    /** @var HttpTransport */
    protected $http;

    public function __construct(HttpTransport $http)
    {
        $this->http = $http;
    }

    /**
     * @param string $apiKey email:apiToken
     * @return string|null
     */
    public function authorizationHeader(#[\SensitiveParameter] $apiKey)
    {
        $apiKey = trim((string) $apiKey);
        $pos = strpos($apiKey, ':');
        if ($pos === false || $pos === 0) {
            return null;
        }

        return 'Basic '.base64_encode($apiKey);
    }

    /**
     * @param string $baseUrl e.g. https://x.atlassian.net/wiki
     * @param string $apiKey
     * @param string $method
     * @param string $path relative to base (wiki path already in baseUrl)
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

        $url = rtrim($baseUrl, '/').'/'.ltrim((string) $path, '/');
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
            if (is_array($bodyData) && isset($bodyData['message'])) {
                $msg = (string) $bodyData['message'];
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
