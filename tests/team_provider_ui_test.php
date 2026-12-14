<?php

require __DIR__.'/bootstrap.php';

$view = file_get_contents(dirname(__DIR__).'/Resources/views/teams/edit.blade.php');
expect('team edit has provider notes json', strpos($view, 'data-notes') !== false);
expect('team edit mentions beta docs', strpos($view, 'docs/providers.md') !== false);
expect('team edit has provider config select', strpos($view, 'id="wiki-provider-config"') !== false);
expect('team edit uses provider_config_id', strpos($view, 'name="provider_config_id"') !== false);
expect('team edit hints empty providers', strpos($view, 'Create a knowledge provider') !== false);

$settings = file_get_contents(dirname(__DIR__).'/Resources/views/settings.blade.php');
expect('settings has provider CRUD', strpos($settings, 'wiki.provider_configs') !== false);
expect('settings has no global base_url field', strpos($settings, 'wiki.base_url') === false);
expect('settings keeps AI block', strpos($settings, 'wiki.ai_endpoint') !== false);

$js = file_get_contents(dirname(__DIR__).'/Public/js/module.js');
expect('share warn supports no expiry', strpos($js, 'share-warning-no-expiry') !== false || strpos($js, 'share_expiry') !== false);
expect('share warn skips days when no expiry', strpos($js, 'shareExpiry') !== false);
expect('test connection sends provider_config_id', strpos($js, 'provider_config_id') !== false);

$sidebar = file_get_contents(dirname(__DIR__).'/Resources/views/partials/sidebar.blade.php');
expect('sidebar has no-expiry warning attr', strpos($sidebar, 'data-share-warning-no-expiry') !== false);
expect('sidebar has base-urls attr', strpos($sidebar, 'data-base-urls') !== false);

$docs = file_get_contents(dirname(__DIR__).'/docs/providers.md');
expect('providers doc has call for support', strpos($docs, 'Call for support') !== false);
expect('providers doc lists docmost', strpos($docs, 'docmost') !== false);
expect('providers doc named providers', strpos($docs, 'Named providers') !== false);
expect('readme links providers doc', strpos(file_get_contents(dirname(__DIR__).'/README.md'), 'docs/providers.md') !== false);
expect('contributing links providers doc', strpos(file_get_contents(dirname(__DIR__).'/CONTRIBUTING.md'), 'docs/providers.md') !== false);

$adr15 = glob(dirname(__DIR__).'/docs/architecture/decisions/0015-*.md');
expect('adr 0015 exists', is_array($adr15) && count($adr15) === 1);
$adr16 = glob(dirname(__DIR__).'/docs/architecture/decisions/0016-*.md');
expect('adr 0016 exists', is_array($adr16) && count($adr16) === 1);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All team provider ui checks passed\n";
