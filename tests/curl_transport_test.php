<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\CurlHttpTransport;

$http = new CurlHttpTransport();
$httpResult = $http->postJson('http://knowledge.example.com/api/auth.info', 'ol_api_should_not_leave', []);
expect('http url rejected', $httpResult['error'] === 'https_required' && $httpResult['status'] === 0);

$js = $http->postJson('javascript:alert(1)', 'ol_api_should_not_leave', []);
expect('non-https scheme rejected', $js['error'] === 'https_required');

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All curl transport checks passed\n";
