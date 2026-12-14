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

// AI model array normalization (PHP 8.5 safe) & endpoint comparison
expect('array ai_model normalized safely', InstanceSettings::normalizeAiModelInput(['  gpt-4o-mini  ', 'other']) === 'gpt-4o-mini');
expect('string ai_model trimmed', InstanceSettings::normalizeAiModelInput('  claude-3  ') === 'claude-3');
expect('sameAiEndpoint ignores trailing slash and host case', InstanceSettings::sameAiEndpoint('https://API.OpenAI.com/v1/', 'https://api.openai.com/v1'));
expect('sameAiEndpoint rejects different host', !InstanceSettings::sameAiEndpoint('https://api.openai.com/v1', 'https://openrouter.ai/api/v1'));
expect('sameAiEndpoint rejects empty', !InstanceSettings::sameAiEndpoint('', 'https://api.openai.com/v1'));

// Reconcile incoming AI fields prevents persisting rejected values
$reconciled = InstanceSettings::reconcileAiIncoming([
    'wiki.ai_endpoint' => 'https://unsaved.example.com/v1',
    'wiki.ai_model' => '',
    'wiki.ai_provider' => 'custom',
], [
    'endpoint' => 'https://api.openai.com/v1',
    'model' => 'gpt-4o-mini',
    'provider' => 'openai',
]);
expect('reconcile restores authoritative endpoint', $reconciled['wiki.ai_endpoint'] === 'https://api.openai.com/v1');
expect('reconcile restores authoritative model', $reconciled['wiki.ai_model'] === 'gpt-4o-mini');
expect('reconcile restores authoritative provider', $reconciled['wiki.ai_provider'] === 'openai');

$providerSrc = file_get_contents(dirname(__DIR__).'/Providers/WikiServiceProvider.php');
expect('before_save aggregates errors and reconciles AI fields', strpos($providerSrc, 'ProviderConfigs::applySettingsChanges(') !== false && strpos($providerSrc, 'InstanceSettings::normalizeAiModelInput(') !== false && strpos($providerSrc, 'InstanceSettings::reconcileAiIncoming(') !== false && strpos($providerSrc, "implode(' ', array_unique(\$errors))") !== false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All instance settings checks passed\n";
