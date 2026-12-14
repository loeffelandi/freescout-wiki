<?php

namespace Modules\Wiki\Knowledge\Fake;

use Modules\Wiki\Knowledge\HttpTransport;

/**
 * Records HTTP calls for tests.
 */
class FakeHttpTransport implements HttpTransport
{
    /** @var array<int, array{url:string,api_key:string,body:array}> */
    public $calls = [];

    /** @var array<string, array{status:int, body:array|null, raw:string, error:?string}> */
    public $responses = [];

    /**
     * {@inheritdoc}
     */
    public function postJson($url, #[\SensitiveParameter] $apiKey, array $body)
    {
        $this->calls[] = [
            'url' => $url,
            'api_key' => $apiKey,
            'body' => $body,
        ];

        if (isset($this->responses[$url])) {
            return $this->responses[$url];
        }

        foreach ($this->responses as $pattern => $response) {
            if (strpos($url, $pattern) !== false) {
                return $response;
            }
        }

        return [
            'status' => 404,
            'body' => null,
            'raw' => '',
            'error' => 'no_fake_response',
        ];
    }
}
