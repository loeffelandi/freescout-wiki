<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Support\InstanceSettings;

expect('https host ok', InstanceSettings::isValidBaseUrl('https://knowledge.example.com/'));
expect('https with port ok', InstanceSettings::isValidBaseUrl('https://knowledge.example.com:8443/wiki'));
expect('http rejected', InstanceSettings::isValidBaseUrl('http://knowledge.example.com') === false);
expect('javascript rejected', InstanceSettings::isValidBaseUrl('javascript:alert(1)') === false);
expect('missing host rejected', InstanceSettings::isValidBaseUrl('https://') === false);
expect('userinfo rejected', InstanceSettings::isValidBaseUrl('https://user:pass@knowledge.example.com') === false);
expect('ai endpoint https ok', InstanceSettings::isValidAiEndpoint('https://llm.example.com/v1'));
expect('ai endpoint http rejected', InstanceSettings::isValidAiEndpoint('http://llm.example.com/v1') === false);

expect('draft policy valid values', InstanceSettings::isValidDraftPolicy('draft') && InstanceSettings::isValidDraftPolicy('publish') && InstanceSettings::isValidDraftPolicy('choice'));
expect('draft policy rejects invalid', !InstanceSettings::isValidDraftPolicy('other'));
expect('resolve publish under publish policy', InstanceSettings::resolvePublishFlag('publish', false) === true);
expect('resolve publish under draft policy', InstanceSettings::resolvePublishFlag('draft', true) === false);
expect('resolve publish under choice policy true', InstanceSettings::resolvePublishFlag('choice', true) === true);
expect('resolve publish under choice policy false', InstanceSettings::resolvePublishFlag('choice', false) === false);

$noDraftProvider = new class {
    public function supportsUnpublishedDraft() { return false; }
};
expect('provider without draft support forces publish', InstanceSettings::draftPublishPolicy('bookstack', $noDraftProvider) === 'publish');

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All instance settings checks passed\n";
