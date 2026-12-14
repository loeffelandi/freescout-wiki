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
expect('settings wiki ask has no optional label', strpos($settings, 'Wiki ask (optional)') === false);
expect('settings has load models button', strpos($settings, 'wiki_ai_load_models') !== false);
expect('settings has AI provider select', strpos($settings, 'wiki_ai_provider') !== false);
expect('settings model is single select', strpos($settings, '<select id="wiki_ai_model"') !== false && strpos($settings, 'multiple') === false);
expect('settings has one model menu', strpos($settings, 'wiki_ai_model') !== false && strpos($settings, 'wiki_ai_model_pick') === false && strpos($settings, 'wiki_ai_model_datalist') === false);
expect('provider change keeps a custom base url', strpos($settings, 'endpointTouched') !== false);
expect('settings has AI system prompt', strpos($settings, 'wiki_ai_system_prompt') !== false && strpos($settings, 'wiki_ai_reset_prompt') !== false);
expect('settings has no inline event handler', strpos($settings, 'onsubmit=') === false && strpos($settings, 'onclick=') === false);
expect('settings uses provider cards', strpos($settings, 'wiki-provider-card') !== false);
expect('settings new documents live on team modal', strpos($settings, 'name="draft_publish_policy"') !== false);
expect('settings provider card has no publish policy', strpos($settings, 'wiki.draft_publish_policies') === false);
expect('settings has no separate new-docs heading', strpos($settings, "__('New documents from tickets')") === false);
expect('settings has add team button', strpos($settings, 'wiki-add-team') !== false);
expect('settings has delete provider button', strpos($settings, 'wiki-delete-provider') !== false);
expect('settings has no delete checkbox', strpos($settings, 'wiki.provider_configs_delete') === false);
$provider = file_get_contents(dirname(__DIR__).'/Providers/WikiServiceProvider.php');
expect('no separate wiki teams manage menu', strpos($provider, 'menu.manage.after_mailboxes') === false);
$de = json_decode(file_get_contents(dirname(__DIR__).'/Resources/lang/de.json'), true);
expect('de has Knowledge providers', isset($de['Knowledge providers']) && $de['Knowledge providers'] === 'Wissensanbieter');
expect('de has Add provider', isset($de['Add provider']) && $de['Add provider'] === 'Anbieter hinzufügen');
expect('de has New documents', isset($de['New documents']) && $de['New documents'] === 'Neue Dokumente');

$js = file_get_contents(dirname(__DIR__).'/Public/js/module.js');
expect('share warn supports no expiry', strpos($js, 'share-warning-no-expiry') !== false || strpos($js, 'share_expiry') !== false);
expect('share warn skips days when no expiry', strpos($js, 'shareExpiry') !== false);
expect('test connection sends provider_config_id', strpos($js, 'provider_config_id') !== false);

$sidebar = file_get_contents(dirname(__DIR__).'/Resources/views/partials/sidebar.blade.php');
expect('sidebar has no-expiry warning attr', strpos($sidebar, 'data-share-warning-no-expiry') !== false);
expect('sidebar has base-urls attr', strpos($sidebar, 'data-base-urls') !== false);
expect('sidebar has modal ask attrs', strpos($sidebar, 'data-ask-sources-label') !== false && strpos($sidebar, 'wiki-ask-open-last') !== false);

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
