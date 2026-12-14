<?php

namespace Modules\Wiki\Knowledge\Fake;

use Modules\Wiki\Knowledge\HttpTransport;

/**
 * Records HTTP calls for tests.
 */
class FakeHttpTransport implements HttpTransport
{
    /** @var array<int, array{method:string,url:string,authorization:string,api_key:string,body:?array}> */
    public $calls = [];

    /** @var array<string, array{status:int, body:array|null, raw:string, error:?string}> */
    public $responses = [];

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
        $method = strtoupper(trim((string) $method));
        $apiKey = $authorizationHeader;
        if (stripos($authorizationHeader, 'Bearer ') === 0) {
            $apiKey = substr($authorizationHeader, 7);
        }

        $this->calls[] = [
            'method' => $method,
            'url' => $url,
            'authorization' => $authorizationHeader,
            'api_key' => $apiKey,
            'body' => $body,
        ];

        if (isset($this->responses[$url])) {
            return $this->responses[$url];
        }

        $bestPattern = null;
        $bestLen = -1;
        foreach ($this->responses as $pattern => $response) {
            if ($pattern === '') {
                continue;
            }
            if (strpos($url, $pattern) !== false) {
                $len = strlen((string) $pattern);
                if ($len > $bestLen) {
                    $bestLen = $len;
                    $bestPattern = $pattern;
                }
            }
        }
        if ($bestPattern !== null) {
            return $this->responses[$bestPattern];
        }

        return [
            'status' => 404,
            'body' => null,
            'raw' => '',
            'error' => 'no_fake_response',
        ];
    }
}
