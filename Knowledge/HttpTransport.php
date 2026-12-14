<?php

namespace Modules\Wiki\Knowledge;

/**
 * Minimal HTTPS JSON transport so providers can be tested with a fake.
 */
interface HttpTransport
{
    /**
     * JSON POST with Bearer auth (Outline and similar).
     *
     * @param string $url
     * @param string $apiKey
     * @param array $body
     * @return array{status:int, body:array|null, raw:string, error:?string}
     */
    public function postJson($url, #[\SensitiveParameter] $apiKey, array $body);

    /**
     * JSON request with a caller-supplied Authorization header value
     * (e.g. "Bearer …", "Token id:secret", "Basic …").
     *
     * @param string $method GET|POST|PUT|PATCH|DELETE
     * @param string $url
     * @param string $authorizationHeader full header value after "Authorization: "
     * @param array|null $body JSON body; null for no body (typical GET)
     * @return array{status:int, body:array|null, raw:string, error:?string}
     */
    public function requestJson($method, $url, #[\SensitiveParameter] $authorizationHeader, $body = null);
}
