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
expect('settings has mailbox list and modal', strpos($settings, 'wiki-add-mailbox') !== false && strpos($settings, 'wiki-mailbox-modal-template') !== false && strpos($settings, 'name="mailbox_id"') !== false);
expect('settings removes moved team and mailbox from old provider card', substr_count($settings, ".find('.wiki-provider-card').not(\$card)") >= 2);
expect('settings gates teams on teams_available', strpos($settings, '$teamsAvailable') !== false && strpos($settings, 'wiki-provider-teams-block') !== false);
expect('settings has delete provider button', strpos($settings, 'wiki-delete-provider') !== false);
expect('settings has no delete checkbox', strpos($settings, 'wiki.provider_configs_delete') === false);
$provider = file_get_contents(dirname(__DIR__).'/Providers/WikiServiceProvider.php');
expect('no separate wiki teams manage menu', strpos($provider, 'menu.manage.after_mailboxes') === false);
expect('settings.section_settings avoids full settings view build', strpos($provider, "\$view = \$wikiSettingsView();") === false);
expect('settings view uses grouped team and mailbox loaders', strpos($provider, 'teamsGroupedByConfig()') !== false && strpos($provider, 'mailboxesGroupedByConfig()') !== false);
expect('unused teams/index view removed', !file_exists(dirname(__DIR__).'/Resources/views/teams/index.blade.php'));
$teamCtrl = file_get_contents(dirname(__DIR__).'/Http/Controllers/WikiTeamController.php');
$ajaxCtrl = file_get_contents(dirname(__DIR__).'/Http/Controllers/WikiSettingsAjaxController.php');
expect('controllers avoid hardcoded Outline in url-key error', strpos($teamCtrl, 'Paste the Outline key') === false && strpos($ajaxCtrl, 'Paste the Outline key') === false);
$ticketCtrl = file_get_contents(dirname(__DIR__).'/Http/Controllers/WikiTicketController.php');
expect('ticket read avoids duplicate readConnections call', strpos($ticketCtrl, 'readFirstFromConnections(') !== false);
$wikiAskSrc = file_get_contents(dirname(__DIR__).'/Support/WikiAsk.php');
expect('WikiAsk reuses CurlHttpTransport withTimeout', strpos($wikiAskSrc, 'getJsonLong(') === false && strpos($wikiAskSrc, 'postJsonLong(') === false && strpos($wikiAskSrc, 'withTimeout(self::HTTP_TIMEOUT)') !== false);
$de = json_decode(file_get_contents(dirname(__DIR__).'/Resources/lang/de.json'), true);
$en = json_decode(file_get_contents(dirname(__DIR__).'/Resources/lang/en.json'), true);
expect('de.json and en.json are valid json', is_array($de) && is_array($en));
expect('de has Mailbox translation', ($de['Mailbox'] ?? '') === 'Postfach');
expect('de has provider-neutral url-key translation', isset($de['The API key looks like a URL. Paste the service account API key, not the base URL.']));
expect('de has no-expiry share warning translation', isset($de['This article will be readable on the internet without login. This provider cannot set an automatic expiry; revoke the share in the wiki when finished.']));
expect('de has Knowledge providers', isset($de['Knowledge providers']) && $de['Knowledge providers'] === 'Wissensanbieter');
expect('de has Add provider', isset($de['Add provider']) && $de['Add provider'] === 'Anbieter hinzufügen');
expect('de has New documents', isset($de['New documents']) && $de['New documents'] === 'Neue Dokumente');
expect('de has Browse as Durchsuchen', isset($de['Browse']) && $de['Browse'] === 'Durchsuchen');

$js = file_get_contents(dirname(__DIR__).'/Public/js/module.js');
expect('share warn supports no expiry', strpos($js, 'share-warning-no-expiry') !== false || strpos($js, 'share_expiry') !== false);
expect('share warn skips days when no expiry', strpos($js, 'shareExpiry') !== false);
expect('test connection sends provider_config_id', strpos($js, 'provider_config_id') !== false);

$sidebar = file_get_contents(dirname(__DIR__).'/Resources/views/partials/sidebar.blade.php');
expect('sidebar empty state covers missing connection', strpos($sidebar, 'No wiki connection for this ticket.') !== false);
expect('sidebar hit carries mailbox id', strpos($sidebar, 'data-mailbox-id') !== false);
expect('js posts mailbox_id', strpos($js, 'mailbox_id') !== false);
expect('js passes mailbox-id on ask source click', strpos($js, "'mailbox-id': \$a.attr('data-mailbox-id') || 0") !== false);
expect('js passes link base_url after draft creation', strpos($js, "absoluteOutlineUrl(data.link.url, data.link.document_id, data.link.base_url || '')") !== false);
expect('js debounces search and guards search/read/ask ordering', strpos($js, 'searchDebounceTimer') !== false && strpos($js, 'searchSeq') !== false && strpos($js, 'readSeq') !== false && strpos($js, 'askSeq') !== false && strpos($js, "textStatus === 'abort'") !== false);
expect('sidebar has no-expiry warning attr', strpos($sidebar, 'data-share-warning-no-expiry') !== false);
expect('sidebar has base-urls attr', strpos($sidebar, 'data-base-urls') !== false);
expect('sidebar has modal ask attrs', strpos($sidebar, 'data-ask-sources-label') !== false && strpos($sidebar, 'wiki-ask-open-last') !== false);
expect('sidebar ask starts empty with ask-from-ticket button', strpos($sidebar, 'wiki-ask-from-ticket') !== false && strpos($sidebar, "ask_prefill'] ?? '' }}</textarea>") === false);
expect('sidebar has search and ask tabs with icons', strpos($sidebar, 'wiki-sidebar-tabs') !== false && strpos($sidebar, 'glyphicon-search') !== false && strpos($sidebar, 'glyphicon-question-sign') !== false);
expect('modal has search and ask tab icons', strpos($js, 'wiki-modal-tabs') !== false && strpos($js, 'glyphicon-search') !== false && strpos($js, 'glyphicon-question-sign') !== false);
expect('ask loading spinner exists in js and css', strpos($js, 'wiki-spinner') !== false && strpos($js, 'syncSidebarAskStatus') !== false && strpos($js, 'wiki-modal-ask-loading-box') !== false && strpos(file_get_contents(dirname(__DIR__).'/Public/css/module.css'), '.wiki-spinner') !== false);
expect('sidebar renders ask result and deduplicates same question', strpos($sidebar, 'id="wiki-ask-result"') !== false && strpos($sidebar, 'id="wiki-ask-answer"') !== false && strpos($sidebar, 'id="wiki-ask-sources"') !== false && strpos($js, 'renderAskSidebar') !== false && strpos($js, 'findAskHistoryByQuestion') !== false && strpos($js, 'findAskHistoryForTicket') !== false);
expect('ask textarea submits on enter and keeps shift+enter newline', strpos($js, 'e.shiftKey') !== false && strpos($js, "e.key !== 'Enter'") !== false);
expect('ask history UI hooks exist in sidebar, modal, css, js, and lang', strpos($sidebar, 'id="wiki-ask-history"') !== false && strpos($sidebar, 'data-ask-history-delete-url') !== false && strpos($sidebar, 'data-ask-history=') !== false && strpos($js, 'wiki-modal-ask-history') !== false && strpos($js, 'setAskHistory') !== false && strpos($js, 'deleteAskHistoryEntry') !== false && strpos(file_get_contents(dirname(__DIR__).'/Public/css/module.css'), '.wiki-ask-history-list') !== false && ($de['Previous answers'] ?? '') === 'Bisherige Antworten' && ($de['Remove from history'] ?? '') === 'Aus Verlauf entfernen');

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
$adr17 = glob(dirname(__DIR__).'/docs/architecture/decisions/0017-*.md');
expect('adr 0017 exists', is_array($adr17) && count($adr17) === 1);
$moduleJson = json_decode(file_get_contents(dirname(__DIR__).'/module.json'), true);
expect('module does not require teams', empty($moduleJson['requiredModules']['teams']));
expect('module description mentions mailboxes', strpos((string) ($moduleJson['description'] ?? ''), 'mailboxes') !== false);
$readme = file_get_contents(dirname(__DIR__).'/README.md');
expect('readme mailbox attachment', strpos($readme, 'mailbox') !== false && strpos($readme, 'Teams module') !== false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All team provider ui checks passed\n";
