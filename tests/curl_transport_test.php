<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\CurlHttpTransport;
use Modules\Wiki\Knowledge\Fake\FakeHttpTransport;

$http = new CurlHttpTransport();
expect('default timeout is 10', $http->timeout() === 10);
$longHttp = $http->withTimeout(45);
expect('withTimeout returns custom timeout', $longHttp->timeout() === 45 && $http->timeout() === 10);
$httpResult = $http->postJson('http://knowledge.example.com/api/auth.info', 'ol_api_should_not_leave', []);
expect('http url rejected', $httpResult['error'] === 'https_required' && $httpResult['status'] === 0);

$js = $http->postJson('javascript:alert(1)', 'ol_api_should_not_leave', []);
expect('non-https scheme rejected', $js['error'] === 'https_required');

$getHttp = $http->requestJson('GET', 'http://wiki.example.com/api/pages', 'Token id:secret', null);
expect('get http rejected', $getHttp['error'] === 'https_required');

$fake = new FakeHttpTransport();
$fake->responses['https://wiki.example.com/api/pages'] = [
    'status' => 200,
    'body' => ['data' => []],
    'raw' => '{}',
    'error' => null,
];
$ok = $fake->requestJson('GET', 'https://wiki.example.com/api/pages', 'Token abc:def', null);
expect('fake get ok', $ok['status'] === 200 && is_array($ok['body']));
expect('fake recorded get', ($fake->calls[0]['method'] ?? '') === 'GET');
expect('fake recorded token auth', ($fake->calls[0]['authorization'] ?? '') === 'Token abc:def');
expect('fake get has null body', array_key_exists('body', $fake->calls[0]) && $fake->calls[0]['body'] === null);

$fake->requestJson('POST', 'https://wiki.example.com/api/x', 'Basic dXNlcjpwYXNz', ['a' => 1]);
expect('fake recorded basic auth', ($fake->calls[1]['authorization'] ?? '') === 'Basic dXNlcjpwYXNz');
expect('fake recorded post body', ($fake->calls[1]['body']['a'] ?? null) === 1);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All curl transport checks passed\n";
