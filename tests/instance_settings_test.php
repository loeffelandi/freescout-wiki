<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Support\InstanceSettings;

expect('https host ok', InstanceSettings::isValidBaseUrl('https://knowledge.example.com/'));
expect('https with port ok', InstanceSettings::isValidBaseUrl('https://knowledge.example.com:8443/wiki'));
expect('http rejected', InstanceSettings::isValidBaseUrl('http://knowledge.example.com') === false);
expect('javascript rejected', InstanceSettings::isValidBaseUrl('javascript:alert(1)') === false);
expect('missing host rejected', InstanceSettings::isValidBaseUrl('https://') === false);
expect('userinfo rejected', InstanceSettings::isValidBaseUrl('https://user:pass@knowledge.example.com') === false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All instance settings checks passed\n";
