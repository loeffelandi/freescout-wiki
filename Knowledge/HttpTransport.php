<?php

namespace Modules\Wiki\Knowledge;

/**
 * Minimal HTTP POST JSON transport so providers can be tested with a fake.
 */
interface HttpTransport
{
    /**
     * @param string $url
     * @param string $apiKey
     * @param array $body
     * @return array{status:int, body:array|null, raw:string, error:?string}
     */
    public function postJson($url, #[\SensitiveParameter] $apiKey, array $body);
}
