@php
    if (isset($wikiView) && is_array($wikiView)) {
        $settings = array_merge(is_array($settings) ? $settings : [], $wikiView);
    }
    $configs = $settings['wiki.provider_configs'] ?? [];
    $typeChoices = $settings['wiki.provider_types'] ?? [];
    $teamsAvailable = !empty($settings['wiki.teams_available']);
    $draftProviders = $settings['wiki.draft_providers'] ?? [];
    $draftMeta = [];
    foreach ($draftProviders as $pId => $pInfo) {
        $draftMeta[$pId] = [
            'supports_draft' => !empty($pInfo['supports_draft']),
            'policy' => (string) ($pInfo['policy'] ?? 'choice'),
        ];
    }
@endphp
<div class="container-fluid">
    <div class="row">
        <div class="col-xs-12">
            <form id="wiki-settings-form" class="form-horizontal margin-top" method="POST" action="{{ route('settings', ['section' => 'wiki']) }}">
                {{ csrf_field() }}

                <h4>{{ __('Knowledge providers') }}</h4>
                <p class="text-help">{{ __('Named entries with type and HTTPS base URL. Attach mailboxes and, when the Teams module is active, teams. Each attachment keeps its own API key.') }}</p>

                <div id="wiki-provider-list"
                     data-draft-meta='@json($draftMeta)'
                     data-teams-available="{{ $teamsAvailable ? '1' : '0' }}"
                     data-delete-url="{{ $settings['wiki.provider_delete_url'] ?? '' }}"
                     data-team-save-url="{{ $settings['wiki.team_save_url'] ?? '' }}"
                     data-team-detach-url="{{ $settings['wiki.team_detach_url'] ?? '' }}"
                     data-attachable-url="{{ $settings['wiki.attachable_teams_url'] ?? '' }}"
                     data-mailbox-save-url="{{ $settings['wiki.mailbox_save_url'] ?? '' }}"
                     data-mailbox-detach-url="{{ $settings['wiki.mailbox_detach_url'] ?? '' }}"
                     data-attachable-mailboxes-url="{{ $settings['wiki.attachable_mailboxes_url'] ?? '' }}"
                     data-test-url="{{ $settings['wiki.test_url'] ?? '' }}"
                     data-confirm-delete="{{ __('Delete this knowledge provider?') }}"
                     data-confirm-detach="{{ __('Remove this team from the provider?') }}"
                     data-confirm-detach-mailbox="{{ __('Remove this mailbox from the provider?') }}"
                     data-delete-label="{{ __('Delete') }}"
                     data-remove-label="{{ __('Remove') }}"
                     data-cancel-label="{{ __('Cancel') }}"
                     data-save-label="{{ __('Save') }}"
                     data-add-team-title="{{ __('Add team') }}"
                     data-edit-team-title="{{ __('Edit team') }}"
                     data-add-mailbox-title="{{ __('Add mailbox') }}"
                     data-edit-mailbox-title="{{ __('Edit mailbox') }}"
                     data-key-set-label="{{ __('Set') }}"
                     data-key-missing-label="{{ __('Missing') }}">
                    @forelse ($configs as $cfg)
                        @php
                            $type = (string) ($cfg['type'] ?? '');
                            $cfgTeams = $teamsAvailable ? ($cfg['teams'] ?? []) : [];
                            $cfgMailboxes = $cfg['mailboxes'] ?? [];
                        @endphp
                        <div class="panel panel-default wiki-provider-card" data-config-id="{{ $cfg['id'] }}" data-config-label="{{ $cfg['label'] }}">
                            <div class="panel-body">
                                <input type="hidden" name="settings[wiki.provider_configs][{{ $cfg['id'] }}][id]" value="{{ $cfg['id'] }}">

                                <div class="form-group">
                                    <label class="col-sm-2 control-label">{{ __('Display name') }}</label>
                                    <div class="col-sm-6">
                                        <input type="text" class="form-control" name="settings[wiki.provider_configs][{{ $cfg['id'] }}][label]" value="{{ $cfg['label'] }}" required>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-sm-2 control-label">{{ __('Type') }}</label>
                                    <div class="col-sm-6">
                                        <select class="form-control wiki-provider-type" name="settings[wiki.provider_configs][{{ $cfg['id'] }}][type]" required>
                                            @foreach ($typeChoices as $typeId => $typeLabel)
                                                <option value="{{ $typeId }}" @if ($type === $typeId) selected @endif>{{ $typeLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-sm-2 control-label">{{ __('Base URL') }}</label>
                                    <div class="col-sm-6">
                                        <input type="url" class="form-control" name="settings[wiki.provider_configs][{{ $cfg['id'] }}][base_url]" value="{{ $cfg['base_url'] }}" placeholder="https://knowledge.example.com" required>
                                    </div>
                                </div>

                                @if ($teamsAvailable)
                                <div class="form-group wiki-provider-teams-block">
                                    <label class="col-sm-2 control-label">{{ __('Teams') }}</label>
                                    <div class="col-sm-6">
                                        <ul class="list-unstyled wiki-provider-teams margin-bottom-10" style="margin-bottom:10px;">
                                            @forelse ($cfgTeams as $teamRow)
                                                <li class="wiki-provider-team" data-team-id="{{ $teamRow['id'] }}"
                                                    data-draft-mode="{{ $teamRow['draft_mode'] ?? '' }}"
                                                    data-draft-place-type="{{ $teamRow['draft_place_type'] ?? '' }}"
                                                    data-draft-place-id="{{ $teamRow['draft_place_id'] ?? '' }}"
                                                    data-draft-publish-policy="{{ $teamRow['draft_publish_policy'] ?? 'choice' }}"
                                                    data-has-key="{{ !empty($teamRow['has_key']) ? '1' : '0' }}">
                                                    <a href="#" class="wiki-edit-team">{{ $teamRow['name'] }}</a>
                                                    <span class="text-muted">· {{ !empty($teamRow['has_key']) ? __('Key set') : __('Key missing') }}</span>
                                                    <button type="button" class="btn btn-link btn-xs wiki-detach-team" title="{{ __('Remove') }}">&times;</button>
                                                </li>
                                            @empty
                                                <li class="text-muted wiki-provider-teams-empty">{{ __('No teams attached yet.') }}</li>
                                            @endforelse
                                        </ul>
                                        <button type="button" class="btn btn-default btn-sm wiki-add-team">{{ __('Add team') }}</button>
                                    </div>
                                </div>
                                @endif

                                <div class="form-group">
                                    <label class="col-sm-2 control-label">{{ __('Mailboxes') }}</label>
                                    <div class="col-sm-6">
                                        <ul class="list-unstyled wiki-provider-mailboxes margin-bottom-10" style="margin-bottom:10px;">
                                            @forelse ($cfgMailboxes as $mailboxRow)
                                                <li class="wiki-provider-mailbox" data-mailbox-id="{{ $mailboxRow['id'] }}"
                                                    data-draft-mode="{{ $mailboxRow['draft_mode'] ?? '' }}"
                                                    data-draft-place-type="{{ $mailboxRow['draft_place_type'] ?? '' }}"
                                                    data-draft-place-id="{{ $mailboxRow['draft_place_id'] ?? '' }}"
                                                    data-draft-publish-policy="{{ $mailboxRow['draft_publish_policy'] ?? 'choice' }}"
                                                    data-has-key="{{ !empty($mailboxRow['has_key']) ? '1' : '0' }}">
                                                    <a href="#" class="wiki-edit-mailbox">{{ $mailboxRow['name'] }}</a>
                                                    <span class="text-muted">· {{ !empty($mailboxRow['has_key']) ? __('Key set') : __('Key missing') }}</span>
                                                    <button type="button" class="btn btn-link btn-xs wiki-detach-mailbox" title="{{ __('Remove') }}">&times;</button>
                                                </li>
                                            @empty
                                                <li class="text-muted wiki-provider-mailboxes-empty">{{ __('No mailboxes attached yet.') }}</li>
                                            @endforelse
                                        </ul>
                                        <button type="button" class="btn btn-default btn-sm wiki-add-mailbox">{{ __('Add mailbox') }}</button>
                                        <button type="button" class="btn btn-link btn-sm text-danger wiki-delete-provider pull-right">{{ __('Delete provider') }}</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-help">{{ __('No provider entries yet. Add one below.') }}</p>
                    @endforelse
                </div>

                <div class="panel panel-default" id="wiki-provider-add">
                    <div class="panel-heading">{{ __('Add provider') }}</div>
                    <div class="panel-body">
                        <div class="form-group">
                            <label class="col-sm-2 control-label">{{ __('Display name') }}</label>
                            <div class="col-sm-6">
                                <input type="text" class="form-control" name="settings[wiki.provider_config_new][label]" value="" placeholder="{{ __('e.g. Outline production') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-2 control-label">{{ __('Type') }}</label>
                            <div class="col-sm-6">
                                <select class="form-control wiki-provider-type" name="settings[wiki.provider_config_new][type]" id="wiki-provider-new-type">
                                    <option value="">{{ __('Select…') }}</option>
                                    @foreach ($typeChoices as $typeId => $typeLabel)
                                        <option value="{{ $typeId }}">{{ $typeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-2 control-label">{{ __('Base URL') }}</label>
                            <div class="col-sm-6">
                                <input type="url" class="form-control" name="settings[wiki.provider_config_new][base_url]" value="" placeholder="https://knowledge.example.com">
                            </div>
                        </div>
                    </div>
                </div>

                <hr>
                <h4 class="margin-top">{{ __('Wiki ask') }}</h4>
                <p class="text-help">{{ __('Without an endpoint the sidebar stays fulltext search only. This module never calls FreeScout AI Integration.') }}</p>

                @php
                    $aiEndpoint = (string) ($settings['wiki.ai_endpoint'] ?? '');
                    $aiModel = (string) ($settings['wiki.ai_model'] ?? '');
                    $aiProvider = (string) ($settings['wiki.ai_provider'] ?? 'custom');
                    $aiModels = $settings['wiki.ai_models'] ?? [];
                    $aiProviders = $settings['wiki.ai_providers'] ?? [];
                    $aiDefaultSystemPrompt = (string) ($settings['wiki.ai_default_system_prompt'] ?? '');
                    $aiSystemPrompt = (string) ($settings['wiki.ai_system_prompt'] ?? $aiDefaultSystemPrompt);
                    $aiActive = $aiEndpoint !== '';
                    $aiDefaultBase = '';
                    if (isset($aiProviders[$aiProvider]['base_url'])) {
                        $aiDefaultBase = (string) $aiProviders[$aiProvider]['base_url'];
                    }
                @endphp

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('Status') }}</label>
                    <div class="col-sm-6">
                        <label class="control-label">
                            @if ($aiActive)
                                <strong class="text-success"><i class="glyphicon glyphicon-ok"></i> {{ __('Active') }}</strong>
                            @else
                                <strong class="text-warning">{{ __('Inactive') }}</strong>
                            @endif
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="wiki_ai_provider" class="col-sm-2 control-label">{{ __('AI Provider') }}</label>
                    <div class="col-sm-6">
                        <select id="wiki_ai_provider" class="form-control input-sized-lg" name="settings[wiki.ai_provider]">
                            @foreach ($aiProviders as $providerId => $provider)
                                <option value="{{ $providerId }}"
                                    data-wiki-base-url="{{ $provider['base_url'] ?? '' }}"
                                    @if ($aiProvider === $providerId) selected @endif>{{ $provider['name'] ?? $providerId }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="wiki_ai_api_key" class="col-sm-2 control-label">{{ __('API Key') }}</label>
                    <div class="col-sm-6">
                        <input id="wiki_ai_api_key" type="password" class="form-control input-sized-lg" name="settings[wiki.ai_api_key]" value="" autocomplete="new-password" placeholder="{{ !empty($settings['wiki.ai_has_key']) ? '********' : '' }}">
                        <p class="form-help">{{ __('Leave blank to keep the current key.') }}</p>
                    </div>
                </div>

                <div class="form-group">
                    <label for="wiki_ai_endpoint" class="col-sm-2 control-label">{{ __('Base URL') }}</label>
                    <div class="col-sm-6">
                        <input id="wiki_ai_endpoint" type="url" class="form-control input-sized-lg" name="settings[wiki.ai_endpoint]" value="{{ $aiEndpoint }}" placeholder="https://api.openai.com/v1" autocomplete="off">
                        <p class="form-help" id="wiki_ai_default_base_url" @if ($aiDefaultBase === '') style="display:none;" @endif>
                            {{ __('Default') }}: <i id="wiki_ai_default_base_url_value">{{ $aiDefaultBase }}</i>
                        </p>
                    </div>
                </div>

                <div class="form-group">
                    <label for="wiki_ai_model" class="col-sm-2 control-label">{{ __('Model') }}</label>
                    <div class="col-sm-6">
                        <div class="input-group input-sized-lg wiki-model-group">
                            <select id="wiki_ai_model" class="form-control" name="settings[wiki.ai_model]" autocomplete="off">
                                <option value=""></option>
                                @if ($aiModel !== '' && !in_array($aiModel, $aiModels, true))
                                    <option value="{{ $aiModel }}" selected="selected">{{ $aiModel }}</option>
                                @endif
                                @foreach ($aiModels as $modelOption)
                                    <option value="{{ $modelOption }}" @if ((string) $modelOption === $aiModel) selected="selected" @endif>{{ $modelOption }}</option>
                                @endforeach
                            </select>
                            <span class="input-group-btn">
                                <button class="btn btn-primary" type="button" id="wiki_ai_load_models"
                                        data-url="{{ $settings['wiki.ai_models_url'] ?? route('wiki.ai.models') }}"
                                        data-loading-text="{{ __('Loading…') }}"
                                        data-label="{{ __('Load models') }}">
                                    {{ __('Load models') }}
                                </button>
                            </span>
                        </div>
                        <p id="wiki_ai_models_status" class="help-block" aria-live="polite"></p>
                    </div>
                </div>

                <div class="form-group">
                    <label for="wiki_ai_system_prompt" class="col-sm-2 control-label">{{ __('System prompt') }}</label>
                    <div class="col-sm-6">
                        <textarea id="wiki_ai_system_prompt" class="form-control" name="settings[wiki.ai_system_prompt]" rows="5" maxlength="{{ \Modules\Wiki\Support\InstanceSettings::MAX_AI_SYSTEM_PROMPT }}">{{ $aiSystemPrompt }}</textarea>
                        <p class="form-help">{{ __('Additional instructions for Wiki ask. Grounding to wiki excerpts and source citations are always enforced.') }}</p>
                        <button type="button" id="wiki_ai_reset_prompt" class="btn btn-default btn-sm margin-top-5" data-default="{{ $aiDefaultSystemPrompt }}">{{ __('Reset to Default') }}</button>
                    </div>
                </div>

                <div class="form-group margin-top">
                    <div class="col-sm-6 col-sm-offset-2">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                    </div>
                </div>
            </form>

                @if ($teamsAvailable)
                {{-- Team attach/edit modal template (cloned into showModal) --}}
                <div id="wiki-team-modal-template" class="hide">
                    <form class="form-horizontal wiki-team-modal-form">
                        <input type="hidden" name="provider_config_id" value="">
                        <input type="hidden" name="editing_team_id" value="">
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{ __('Team') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" name="team_id" required></select>
                                <p class="help-block wiki-team-bound-hint hide">{{ __('This team is already linked to another provider and will be moved.') }}</p>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{ __('Service account API key') }}</label>
                            <div class="col-sm-8">
                                <input type="password" class="form-control" name="api_key" value="" autocomplete="new-password">
                                <p class="help-block">{{ __('Leave blank to keep the current key. The key stays on the server and is never sent to the browser after save.') }}</p>
                            </div>
                        </div>
                        <div class="form-group wiki-modal-publish-row hide">
                            <label class="col-sm-3 control-label">{{ __('New documents') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" name="draft_publish_policy">
                                    <option value="publish">{{ __('Publish immediately') }}</option>
                                    <option value="draft">{{ __('Always save as draft') }}</option>
                                    <option value="choice" selected>{{ __('Let agent choose (draft or publish)') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{ __('Draft placement') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" name="draft_mode">
                                    <option value="">{{ __('Not configured') }}</option>
                                    <option value="fixed">{{ __('Fixed place') }}</option>
                                    <option value="free">{{ __('Agent chooses') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group wiki-modal-place-fields hide">
                            <label class="col-sm-3 control-label">{{ __('Fixed place') }}</label>
                            <div class="col-sm-8">
                                <div class="row">
                                    <div class="col-xs-4">
                                        <select class="form-control" name="draft_place_type">
                                            <option value="collection">{{ __('Collection') }}</option>
                                            <option value="document">{{ __('Parent document') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-xs-8">
                                        <input type="text" class="form-control" name="draft_place_id" value="" placeholder="{{ __('Collection or document id') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group margin-top">
                            <div class="col-sm-8 col-sm-offset-3">
                                <button type="button" class="btn btn-primary wiki-team-modal-save">{{ __('Save') }}</button>
                                <button type="button" class="btn btn-default wiki-team-modal-test">{{ __('Test connection') }}</button>
                                <button type="button" class="btn btn-link" data-dismiss="modal">{{ __('Cancel') }}</button>
                                <p class="help-block wiki-team-modal-status hide" aria-live="polite"></p>
                            </div>
                        </div>
                    </form>
                </div>
                @endif

                {{-- Mailbox attach/edit modal template (cloned into showModal) --}}
                <div id="wiki-mailbox-modal-template" class="hide">
                    <form class="form-horizontal wiki-mailbox-modal-form">
                        <input type="hidden" name="provider_config_id" value="">
                        <input type="hidden" name="editing_mailbox_id" value="">
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{ __('Mailbox') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" name="mailbox_id" required></select>
                                <p class="help-block wiki-mailbox-bound-hint hide">{{ __('This mailbox is already linked to another provider and will be moved.') }}</p>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{ __('Service account API key') }}</label>
                            <div class="col-sm-8">
                                <input type="password" class="form-control" name="api_key" value="" autocomplete="new-password">
                                <p class="help-block">{{ __('Leave blank to keep the current key. The key stays on the server and is never sent to the browser after save.') }}</p>
                            </div>
                        </div>
                        <div class="form-group wiki-modal-publish-row hide">
                            <label class="col-sm-3 control-label">{{ __('New documents') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" name="draft_publish_policy">
                                    <option value="publish">{{ __('Publish immediately') }}</option>
                                    <option value="draft">{{ __('Always save as draft') }}</option>
                                    <option value="choice" selected>{{ __('Let agent choose (draft or publish)') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{ __('Draft placement') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" name="draft_mode">
                                    <option value="">{{ __('Not configured') }}</option>
                                    <option value="fixed">{{ __('Fixed place') }}</option>
                                    <option value="free">{{ __('Agent chooses') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group wiki-modal-place-fields hide">
                            <label class="col-sm-3 control-label">{{ __('Fixed place') }}</label>
                            <div class="col-sm-8">
                                <div class="row">
                                    <div class="col-xs-4">
                                        <select class="form-control" name="draft_place_type">
                                            <option value="collection">{{ __('Collection') }}</option>
                                            <option value="document">{{ __('Parent document') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-xs-8">
                                        <input type="text" class="form-control" name="draft_place_id" value="" placeholder="{{ __('Collection or document id') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group margin-top">
                            <div class="col-sm-8 col-sm-offset-3">
                                <button type="button" class="btn btn-primary wiki-mailbox-modal-save">{{ __('Save') }}</button>
                                <button type="button" class="btn btn-default wiki-mailbox-modal-test">{{ __('Test connection') }}</button>
                                <button type="button" class="btn btn-link" data-dismiss="modal">{{ __('Cancel') }}</button>
                                <p class="help-block wiki-mailbox-modal-status hide" aria-live="polite"></p>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@section('javascript')
    @parent
(function () {
    function wikiEscapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function wikiInitModelSelect2($model) {
        if (!$.fn.select2 || !$model || !$model.length) return;
        $model.select2({
            tags: true,
            allowClear: true,
            placeholder: 'gpt-4o-mini',
            width: '100%'
        });
    }

    function wikiFillModelPicker(models, selected) {
        var select = document.getElementById('wiki_ai_model');
        if (!select) return;
        var $select = $(select);
        var current = selected !== undefined ? String(selected || '') : String($select.val() || '');
        if ($.fn.select2 && $select.data('select2')) {
            $select.select2('destroy');
        }
        while (select.firstChild) {
            select.removeChild(select.firstChild);
        }
        var emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        select.appendChild(emptyOpt);

        var list = (models || []).map(function (m) { return String(m); });
        if (current && list.indexOf(current) === -1) {
            var customOpt = document.createElement('option');
            customOpt.value = current;
            customOpt.textContent = current;
            select.appendChild(customOpt);
        }
        list.forEach(function (id) {
            var opt = document.createElement('option');
            opt.value = id;
            opt.textContent = id;
            select.appendChild(opt);
        });
        if (current) {
            select.value = current;
        } else if (list.length) {
            select.value = list[0];
        } else {
            select.value = '';
        }
        wikiInitModelSelect2($select);
    }

    function wikiInitAiSettings() {
        var $provider = $('#wiki_ai_provider');
        var $endpoint = $('#wiki_ai_endpoint');
        var $model = $('#wiki_ai_model');
        var $btn = $('#wiki_ai_load_models');
        var $status = $('#wiki_ai_models_status');
        if (!$provider.length || !$model.length || !$btn.length) return;
        wikiInitModelSelect2($model);

        function wikiNormUrl(url) {
            return $.trim(url || '').replace(/\/+$/, '').toLowerCase();
        }
        function wikiSelectedBase() {
            return $provider.find(':selected').attr('data-wiki-base-url') || '';
        }
        function wikiIsPresetUrl(url) {
            var n = wikiNormUrl(url);
            if (!n) return false;
            var found = false;
            $provider.find('option').each(function () {
                var base = wikiNormUrl($(this).attr('data-wiki-base-url') || '');
                if (base && base === n) found = true;
            });
            return found;
        }
        var endpointTouched = $.trim($endpoint.val() || '') !== '' && !wikiIsPresetUrl($endpoint.val());

        $(document).on('submit', '.wiki-team-modal-form, .wiki-mailbox-modal-form', function (e) {
            e.preventDefault();
        });

        $('#wiki_ai_reset_prompt').on('click', function () {
            $('#wiki_ai_system_prompt').val($(this).attr('data-default') || '');
        });

        $endpoint.on('input', function () {
            var current = $.trim($endpoint.val() || '');
            endpointTouched = current !== '' && wikiNormUrl(current) !== wikiNormUrl(wikiSelectedBase());
        });

        $provider.on('change', function () {
            var base = wikiSelectedBase();
            if (base) {
                $('#wiki_ai_default_base_url_value').text(base);
                $('#wiki_ai_default_base_url').show();
            } else {
                $('#wiki_ai_default_base_url').hide();
            }
            if (!endpointTouched) {
                $endpoint.val(base);
            }
        });

        $btn.on('click', function () {
            if ($btn.prop('disabled')) return;
            var url = $btn.attr('data-url') || $btn.data('url');
            if (!url) {
                $status.removeClass('text-success').addClass('text-danger')
                    .text(@json(__('Could not load models.')));
                return;
            }
            var endpoint = $.trim($endpoint.val() || '');
            var apiKey = $.trim($('#wiki_ai_api_key').val() || '');
            if (!endpoint) {
                $status.removeClass('text-success').addClass('text-danger')
                    .text(@json(__('AI endpoint must be an https URL with a host.')));
                return;
            }
            $btn.prop('disabled', true).text($btn.attr('data-loading-text') || $btn.data('loading-text') || '…');
            $status.removeClass('text-success text-danger').text('');
            $.ajax({
                url: url,
                method: 'POST',
                dataType: 'json',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    endpoint: endpoint,
                    api_key: apiKey
                }
            }).done(function (data) {
                if (data && data.status === 'success' && $.isArray(data.models) && data.models.length) {
                    wikiFillModelPicker(data.models, $model.val());
                    $status.removeClass('text-danger').addClass('text-success')
                        .text(String(data.models.length) + ' ' + @json(__('models loaded.')));
                } else {
                    var msg = (data && data.msg) ? data.msg : @json(__('Could not load models.'));
                    $status.removeClass('text-success').addClass('text-danger').text(msg);
                    wikiFlash('error', msg);
                }
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.msg)
                    ? xhr.responseJSON.msg
                    : @json(__('Could not load models.'));
                $status.removeClass('text-success').addClass('text-danger').text(msg);
                wikiFlash('error', msg);
            }).always(function () {
                $btn.prop('disabled', false).text($btn.attr('data-label') || $btn.data('label') || 'Load models');
            });
        });
    }

    function wikiToken() {
        return $('meta[name="csrf-token"]').attr('content');
    }

    function wikiFlash(type, msg) {
        if (typeof window.showFloatingAlert === 'function') {
            window.showFloatingAlert(type, msg);
            return;
        }
        alert(msg);
    }

    function wikiInitProviderTeams() {
        var $list = $('#wiki-provider-list');
        if (!$list.length) return;
        if (String($list.data('teams-available')) !== '1') return;

        var teamSaveUrl = $list.data('team-save-url');
        var teamDetachUrl = $list.data('team-detach-url');
        var attachableUrl = $list.data('attachable-url');
        var testUrl = $list.data('test-url');

        function upsertTeamRow($card, team) {
            $list.find('.wiki-provider-card').not($card).each(function () {
                var $otherCard = $(this);
                var $stale = $otherCard.find('.wiki-provider-team[data-team-id="' + team.id + '"]');
                if ($stale.length) {
                    $stale.remove();
                    if (!$otherCard.find('.wiki-provider-team').length) {
                        $otherCard.find('.wiki-provider-teams').html(
                            '<li class="text-muted wiki-provider-teams-empty">' +
                            wikiEscapeHtml(@json(__('No teams attached yet.'))) + '</li>'
                        );
                    }
                }
            });
            var $ul = $card.find('.wiki-provider-teams');
            $ul.find('.wiki-provider-teams-empty').remove();
            var $existing = $ul.find('.wiki-provider-team[data-team-id="' + team.id + '"]');
            var keyLabel = team.has_key
                ? ($list.data('key-set-label') || 'Set')
                : ($list.data('key-missing-label') || 'Missing');
            var html = '<li class="wiki-provider-team" data-team-id="' + team.id + '"'
                + ' data-draft-mode="' + wikiEscapeHtml(team.draft_mode || '') + '"'
                + ' data-draft-place-type="' + wikiEscapeHtml(team.draft_place_type || '') + '"'
                + ' data-draft-place-id="' + wikiEscapeHtml(team.draft_place_id || '') + '"'
                + ' data-draft-publish-policy="' + wikiEscapeHtml(team.draft_publish_policy || 'choice') + '"'
                + ' data-has-key="' + (team.has_key ? '1' : '0') + '">'
                + '<a href="#" class="wiki-edit-team">' + wikiEscapeHtml(team.name) + '</a>'
                + ' <span class="text-muted">· ' + wikiEscapeHtml(keyLabel) + '</span>'
                + ' <button type="button" class="btn btn-link btn-xs wiki-detach-team" title="'
                + wikiEscapeHtml($list.data('remove-label') || 'Remove') + '">&times;</button></li>';
            if ($existing.length) {
                $existing.replaceWith(html);
            } else {
                $ul.append(html);
            }
        }

        $list.on('click', '.wiki-detach-team', function (e) {
            e.preventDefault();
            var $li = $(this).closest('.wiki-provider-team');
            var $card = $(this).closest('.wiki-provider-card');
            var teamId = $li.data('team-id');
            var name = $li.find('.wiki-edit-team').text();
            var text = ($list.data('confirm-detach') || 'Remove?') + ' <strong>' + wikiEscapeHtml(name) + '</strong>';
            function doDetach() {
                $.ajax({
                    url: teamDetachUrl,
                    method: 'POST',
                    dataType: 'json',
                    data: { _token: wikiToken(), team_id: teamId }
                }).done(function (data) {
                    if (data && data.status === 'success') {
                        $li.remove();
                        if (!$card.find('.wiki-provider-team').length) {
                            $card.find('.wiki-provider-teams').html(
                                '<li class="text-muted wiki-provider-teams-empty">' +
                                wikiEscapeHtml(@json(__('No teams attached yet.'))) + '</li>'
                            );
                        }
                        wikiFlash('success', data.msg || 'OK');
                    } else {
                        wikiFlash('error', (data && data.msg) || 'Error');
                    }
                }).fail(function (xhr) {
                    wikiFlash('error', (xhr.responseJSON && xhr.responseJSON.msg) || 'Error');
                });
            }
            if (typeof showModalConfirm !== 'function') {
                if (!window.confirm(text.replace(/<[^>]+>/g, ''))) return;
                doDetach();
                return;
            }
            showModalConfirm(text, 'wiki-confirm-detach-team', {
                on_show: function (modal) {
                    modal.find('.wiki-confirm-detach-team').on('click', function () {
                        modal.modal('hide');
                        doDetach();
                    });
                }
            }, $list.data('remove-label') || 'Remove');
        });

        function openTeamModal($card, editTeam) {
            var configId = $card.data('config-id');
            var tpl = $('#wiki-team-modal-template').html();
            if (!tpl || typeof showModal !== 'function') return;
            var title = editTeam
                ? ($list.data('edit-team-title') || 'Edit team')
                : ($list.data('add-team-title') || 'Add team');

            showModal({
                title: title,
                body: '<div class="wiki-team-modal-body">' + tpl + '</div>',
                no_footer: 'true',
                on_show: function (modal) {
                    var $form = modal.find('.wiki-team-modal-form');
                    $form.find('[name="provider_config_id"]').val(configId);
                    var $teamSelect = $form.find('[name="team_id"]');
                    var $hint = $form.find('.wiki-team-bound-hint');
                    var $place = $form.find('.wiki-modal-place-fields');
                    var draftMeta = $list.data('draft-meta') || {};
                    if (typeof draftMeta === 'string') {
                        try { draftMeta = JSON.parse(draftMeta); } catch (err) { draftMeta = {}; }
                    }
                    var providerType = $card.find('.wiki-provider-type').val() || '';
                    var supportsDraft = !!(draftMeta[providerType] && draftMeta[providerType].supports_draft);
                    $form.find('.wiki-modal-publish-row').toggleClass('hide', !supportsDraft);
                    if (editTeam && editTeam.draft_publish_policy) {
                        $form.find('[name="draft_publish_policy"]').val(editTeam.draft_publish_policy);
                    }

                    $form.find('[name="draft_mode"]').on('change', function () {
                        $place.toggleClass('hide', $(this).val() !== 'fixed');
                    });

                    $teamSelect.on('change', function () {
                        var bound = $(this).find(':selected').data('bound') || '';
                        $hint.toggleClass('hide', !bound || bound === configId);
                    });

                    function loadTeams(done) {
                        $.ajax({
                            url: attachableUrl,
                            method: 'POST',
                            dataType: 'json',
                            data: { _token: wikiToken(), provider_config_id: configId }
                        }).done(function (data) {
                            var teams = (data && data.teams) ? data.teams : [];
                            var html = '';
                            if (editTeam) {
                                html += '<option value="' + editTeam.id + '" selected>' +
                                    wikiEscapeHtml(editTeam.name) + '</option>';
                                $teamSelect.prop('disabled', true);
                                $form.find('[name="editing_team_id"]').val(editTeam.id);
                                $form.find('[name="draft_mode"]').val(editTeam.draft_mode || '').trigger('change');
                                $form.find('[name="draft_place_type"]').val(editTeam.draft_place_type || 'collection');
                                $form.find('[name="draft_place_id"]').val(editTeam.draft_place_id || '');
                                if (editTeam.has_key) {
                                    $form.find('[name="api_key"]').attr('placeholder', '********');
                                }
                            } else {
                                html += '<option value="">' + wikiEscapeHtml(@json(__('Select…'))) + '</option>';
                                teams.forEach(function (t) {
                                    html += '<option value="' + t.id + '" data-bound="' +
                                        wikiEscapeHtml(t.bound_config_id || '') + '">' +
                                        wikiEscapeHtml(t.name) +
                                        (t.bound_config_id ? ' *' : '') +
                                        '</option>';
                                });
                            }
                            $teamSelect.html(html);
                            if (typeof done === 'function') done();
                        }).fail(function () {
                            wikiFlash('error', 'Error');
                        });
                    }

                    loadTeams();

                    $form.find('.wiki-team-modal-test').on('click', function () {
                        var $status = $form.find('.wiki-team-modal-status').removeClass('hide text-success text-danger');
                        $.ajax({
                            url: testUrl,
                            method: 'POST',
                            dataType: 'json',
                            data: {
                                _token: wikiToken(),
                                provider_config_id: configId,
                                team_id: $teamSelect.val() || $form.find('[name="editing_team_id"]').val() || 0,
                                api_key: $form.find('[name="api_key"]').val() || ''
                            }
                        }).done(function (data) {
                            var ok = data && data.status === 'success';
                            $status.addClass(ok ? 'text-success' : 'text-danger')
                                .text((data && data.msg) || (ok ? 'OK' : 'Error'));
                        }).fail(function (xhr) {
                            $status.addClass('text-danger')
                                .text((xhr.responseJSON && xhr.responseJSON.msg) || 'Error');
                        });
                    });

                    $form.find('.wiki-team-modal-save').on('click', function () {
                        var teamId = $teamSelect.prop('disabled')
                            ? $form.find('[name="editing_team_id"]').val()
                            : $teamSelect.val();
                        if (!teamId) {
                            wikiFlash('error', @json(__('Select…')));
                            return;
                        }
                        var $status = $form.find('.wiki-team-modal-status').removeClass('hide text-success text-danger');
                        $.ajax({
                            url: teamSaveUrl,
                            method: 'POST',
                            dataType: 'json',
                            data: {
                                _token: wikiToken(),
                                provider_config_id: configId,
                                team_id: teamId,
                                api_key: $form.find('[name="api_key"]').val() || '',
                                draft_mode: $form.find('[name="draft_mode"]').val() || '',
                                draft_place_type: $form.find('[name="draft_place_type"]').val() || '',
                                draft_place_id: $form.find('[name="draft_place_id"]').val() || '',
                                draft_publish_policy: supportsDraft
                                    ? ($form.find('[name="draft_publish_policy"]').val() || 'choice')
                                    : 'publish'
                            }
                        }).done(function (data) {
                            if (data && data.status === 'success' && data.team) {
                                upsertTeamRow($card, data.team);
                                modal.modal('hide');
                                wikiFlash('success', data.msg || 'OK');
                            } else {
                                $status.addClass('text-danger').text((data && data.msg) || 'Error');
                            }
                        }).fail(function (xhr) {
                            $status.addClass('text-danger')
                                .text((xhr.responseJSON && xhr.responseJSON.msg) || 'Error');
                        });
                    });
                }
            });
        }

        $list.on('click', '.wiki-add-team', function (e) {
            e.preventDefault();
            openTeamModal($(this).closest('.wiki-provider-card'), null);
        });

        $list.on('click', '.wiki-edit-team', function (e) {
            e.preventDefault();
            var $li = $(this).closest('.wiki-provider-team');
            openTeamModal($(this).closest('.wiki-provider-card'), {
                id: $li.data('team-id'),
                name: $(this).text(),
                draft_mode: $li.data('draft-mode') || '',
                draft_place_type: $li.data('draft-place-type') || '',
                draft_place_id: $li.data('draft-place-id') || '',
                draft_publish_policy: $li.attr('data-draft-publish-policy') || 'choice',
                has_key: String($li.data('has-key')) === '1'
            });
        });
    }

    function wikiInitProviderMailboxes() {
        var $list = $('#wiki-provider-list');
        if (!$list.length) return;
        var deleteUrl = $list.data('delete-url');
        var mailboxSaveUrl = $list.data('mailbox-save-url');
        var mailboxDetachUrl = $list.data('mailbox-detach-url');
        var attachableMailboxesUrl = $list.data('attachable-mailboxes-url');
        var testUrl = $list.data('test-url');

        function upsertMailboxRow($card, mailbox) {
            $list.find('.wiki-provider-card').not($card).each(function () {
                var $otherCard = $(this);
                var $stale = $otherCard.find('.wiki-provider-mailbox[data-mailbox-id="' + mailbox.id + '"]');
                if ($stale.length) {
                    $stale.remove();
                    if (!$otherCard.find('.wiki-provider-mailbox').length) {
                        $otherCard.find('.wiki-provider-mailboxes').html(
                            '<li class="text-muted wiki-provider-mailboxes-empty">' +
                            wikiEscapeHtml(@json(__('No mailboxes attached yet.'))) + '</li>'
                        );
                    }
                }
            });
            var $ul = $card.find('.wiki-provider-mailboxes');
            $ul.find('.wiki-provider-mailboxes-empty').remove();
            var $existing = $ul.find('.wiki-provider-mailbox[data-mailbox-id="' + mailbox.id + '"]');
            var keyLabel = mailbox.has_key
                ? ($list.data('key-set-label') || 'Set')
                : ($list.data('key-missing-label') || 'Missing');
            var html = '<li class="wiki-provider-mailbox" data-mailbox-id="' + mailbox.id + '"'
                + ' data-draft-mode="' + wikiEscapeHtml(mailbox.draft_mode || '') + '"'
                + ' data-draft-place-type="' + wikiEscapeHtml(mailbox.draft_place_type || '') + '"'
                + ' data-draft-place-id="' + wikiEscapeHtml(mailbox.draft_place_id || '') + '"'
                + ' data-draft-publish-policy="' + wikiEscapeHtml(mailbox.draft_publish_policy || 'choice') + '"'
                + ' data-has-key="' + (mailbox.has_key ? '1' : '0') + '">'
                + '<a href="#" class="wiki-edit-mailbox">' + wikiEscapeHtml(mailbox.name) + '</a>'
                + ' <span class="text-muted">· ' + wikiEscapeHtml(keyLabel) + '</span>'
                + ' <button type="button" class="btn btn-link btn-xs wiki-detach-mailbox" title="'
                + wikiEscapeHtml($list.data('remove-label') || 'Remove') + '">&times;</button></li>';
            if ($existing.length) {
                $existing.replaceWith(html);
            } else {
                $ul.append(html);
            }
        }

        $list.on('click', '.wiki-delete-provider', function (e) {
            e.preventDefault();
            var $card = $(this).closest('.wiki-provider-card');
            var id = $card.data('config-id');
            var label = $card.data('config-label') || id;
            var text = ($list.data('confirm-delete') || 'Delete?') + ' <strong>' + wikiEscapeHtml(label) + '</strong>';
            if (typeof showModalConfirm !== 'function') {
                if (!window.confirm(text.replace(/<[^>]+>/g, ''))) return;
                doDelete();
                return;
            }
            showModalConfirm(text, 'wiki-confirm-delete-provider', {
                on_show: function (modal) {
                    modal.find('.wiki-confirm-delete-provider').on('click', function () {
                        modal.modal('hide');
                        doDelete();
                    });
                }
            }, $list.data('delete-label') || 'Delete');

            function doDelete() {
                $.ajax({
                    url: deleteUrl,
                    method: 'POST',
                    dataType: 'json',
                    data: { _token: wikiToken(), id: id }
                }).done(function (data) {
                    if (data && data.status === 'success') {
                        $card.slideUp(150, function () { $card.remove(); });
                        wikiFlash('success', data.msg || 'OK');
                    } else {
                        wikiFlash('error', (data && data.msg) || 'Error');
                    }
                }).fail(function (xhr) {
                    wikiFlash('error', (xhr.responseJSON && xhr.responseJSON.msg) || 'Error');
                });
            }
        });

        $list.on('click', '.wiki-detach-mailbox', function (e) {
            e.preventDefault();
            var $li = $(this).closest('.wiki-provider-mailbox');
            var $card = $(this).closest('.wiki-provider-card');
            var mailboxId = $li.data('mailbox-id');
            var name = $li.find('.wiki-edit-mailbox').text();
            var text = ($list.data('confirm-detach-mailbox') || 'Remove?') + ' <strong>' + wikiEscapeHtml(name) + '</strong>';
            function doDetach() {
                $.ajax({
                    url: mailboxDetachUrl,
                    method: 'POST',
                    dataType: 'json',
                    data: { _token: wikiToken(), mailbox_id: mailboxId }
                }).done(function (data) {
                    if (data && data.status === 'success') {
                        $li.remove();
                        if (!$card.find('.wiki-provider-mailbox').length) {
                            $card.find('.wiki-provider-mailboxes').html(
                                '<li class="text-muted wiki-provider-mailboxes-empty">' +
                                wikiEscapeHtml(@json(__('No mailboxes attached yet.'))) + '</li>'
                            );
                        }
                        wikiFlash('success', data.msg || 'OK');
                    } else {
                        wikiFlash('error', (data && data.msg) || 'Error');
                    }
                }).fail(function (xhr) {
                    wikiFlash('error', (xhr.responseJSON && xhr.responseJSON.msg) || 'Error');
                });
            }
            if (typeof showModalConfirm !== 'function') {
                if (!window.confirm(text.replace(/<[^>]+>/g, ''))) return;
                doDetach();
                return;
            }
            showModalConfirm(text, 'wiki-confirm-detach-mailbox', {
                on_show: function (modal) {
                    modal.find('.wiki-confirm-detach-mailbox').on('click', function () {
                        modal.modal('hide');
                        doDetach();
                    });
                }
            }, $list.data('remove-label') || 'Remove');
        });

        function openMailboxModal($card, editMailbox) {
            var configId = $card.data('config-id');
            var tpl = $('#wiki-mailbox-modal-template').html();
            if (!tpl || typeof showModal !== 'function') return;
            var title = editMailbox
                ? ($list.data('edit-mailbox-title') || 'Edit mailbox')
                : ($list.data('add-mailbox-title') || 'Add mailbox');

            showModal({
                title: title,
                body: '<div class="wiki-mailbox-modal-body">' + tpl + '</div>',
                no_footer: 'true',
                on_show: function (modal) {
                    var $form = modal.find('.wiki-mailbox-modal-form');
                    $form.find('[name="provider_config_id"]').val(configId);
                    var $mailboxSelect = $form.find('[name="mailbox_id"]');
                    var $hint = $form.find('.wiki-mailbox-bound-hint');
                    var $place = $form.find('.wiki-modal-place-fields');
                    var draftMeta = $list.data('draft-meta') || {};
                    if (typeof draftMeta === 'string') {
                        try { draftMeta = JSON.parse(draftMeta); } catch (err) { draftMeta = {}; }
                    }
                    var providerType = $card.find('.wiki-provider-type').val() || '';
                    var supportsDraft = !!(draftMeta[providerType] && draftMeta[providerType].supports_draft);
                    $form.find('.wiki-modal-publish-row').toggleClass('hide', !supportsDraft);
                    if (editMailbox && editMailbox.draft_publish_policy) {
                        $form.find('[name="draft_publish_policy"]').val(editMailbox.draft_publish_policy);
                    }

                    $form.find('[name="draft_mode"]').on('change', function () {
                        $place.toggleClass('hide', $(this).val() !== 'fixed');
                    });

                    $mailboxSelect.on('change', function () {
                        var bound = $(this).find(':selected').data('bound') || '';
                        $hint.toggleClass('hide', !bound || bound === configId);
                    });

                    function loadMailboxes(done) {
                        $.ajax({
                            url: attachableMailboxesUrl,
                            method: 'POST',
                            dataType: 'json',
                            data: { _token: wikiToken(), provider_config_id: configId }
                        }).done(function (data) {
                            var mailboxes = (data && data.mailboxes) ? data.mailboxes : [];
                            var html = '';
                            if (editMailbox) {
                                html += '<option value="' + editMailbox.id + '" selected>' +
                                    wikiEscapeHtml(editMailbox.name) + '</option>';
                                $mailboxSelect.prop('disabled', true);
                                $form.find('[name="editing_mailbox_id"]').val(editMailbox.id);
                                $form.find('[name="draft_mode"]').val(editMailbox.draft_mode || '').trigger('change');
                                $form.find('[name="draft_place_type"]').val(editMailbox.draft_place_type || 'collection');
                                $form.find('[name="draft_place_id"]').val(editMailbox.draft_place_id || '');
                                if (editMailbox.has_key) {
                                    $form.find('[name="api_key"]').attr('placeholder', '********');
                                }
                            } else {
                                html += '<option value="">' + wikiEscapeHtml(@json(__('Select…'))) + '</option>';
                                mailboxes.forEach(function (m) {
                                    html += '<option value="' + m.id + '" data-bound="' +
                                        wikiEscapeHtml(m.bound_config_id || '') + '">' +
                                        wikiEscapeHtml(m.name) +
                                        (m.bound_config_id ? ' *' : '') +
                                        '</option>';
                                });
                            }
                            $mailboxSelect.html(html);
                            if (typeof done === 'function') done();
                        }).fail(function () {
                            wikiFlash('error', 'Error');
                        });
                    }

                    loadMailboxes();

                    $form.find('.wiki-mailbox-modal-test').on('click', function () {
                        var $status = $form.find('.wiki-mailbox-modal-status').removeClass('hide text-success text-danger');
                        $.ajax({
                            url: testUrl,
                            method: 'POST',
                            dataType: 'json',
                            data: {
                                _token: wikiToken(),
                                provider_config_id: configId,
                                mailbox_id: $mailboxSelect.val() || $form.find('[name="editing_mailbox_id"]').val() || 0,
                                api_key: $form.find('[name="api_key"]').val() || ''
                            }
                        }).done(function (data) {
                            var ok = data && data.status === 'success';
                            $status.addClass(ok ? 'text-success' : 'text-danger')
                                .text((data && data.msg) || (ok ? 'OK' : 'Error'));
                        }).fail(function (xhr) {
                            $status.addClass('text-danger')
                                .text((xhr.responseJSON && xhr.responseJSON.msg) || 'Error');
                        });
                    });

                    $form.find('.wiki-mailbox-modal-save').on('click', function () {
                        var mailboxId = $mailboxSelect.prop('disabled')
                            ? $form.find('[name="editing_mailbox_id"]').val()
                            : $mailboxSelect.val();
                        if (!mailboxId) {
                            wikiFlash('error', @json(__('Select…')));
                            return;
                        }
                        var $status = $form.find('.wiki-mailbox-modal-status').removeClass('hide text-success text-danger');
                        $.ajax({
                            url: mailboxSaveUrl,
                            method: 'POST',
                            dataType: 'json',
                            data: {
                                _token: wikiToken(),
                                provider_config_id: configId,
                                mailbox_id: mailboxId,
                                api_key: $form.find('[name="api_key"]').val() || '',
                                draft_mode: $form.find('[name="draft_mode"]').val() || '',
                                draft_place_type: $form.find('[name="draft_place_type"]').val() || '',
                                draft_place_id: $form.find('[name="draft_place_id"]').val() || '',
                                draft_publish_policy: supportsDraft
                                    ? ($form.find('[name="draft_publish_policy"]').val() || 'choice')
                                    : 'publish'
                            }
                        }).done(function (data) {
                            if (data && data.status === 'success' && data.mailbox) {
                                upsertMailboxRow($card, data.mailbox);
                                modal.modal('hide');
                                wikiFlash('success', data.msg || 'OK');
                            } else {
                                $status.addClass('text-danger').text((data && data.msg) || 'Error');
                            }
                        }).fail(function (xhr) {
                            $status.addClass('text-danger')
                                .text((xhr.responseJSON && xhr.responseJSON.msg) || 'Error');
                        });
                    });
                }
            });
        }

        $list.on('click', '.wiki-add-mailbox', function (e) {
            e.preventDefault();
            openMailboxModal($(this).closest('.wiki-provider-card'), null);
        });

        $list.on('click', '.wiki-edit-mailbox', function (e) {
            e.preventDefault();
            var $li = $(this).closest('.wiki-provider-mailbox');
            openMailboxModal($(this).closest('.wiki-provider-card'), {
                id: $li.data('mailbox-id'),
                name: $(this).text(),
                draft_mode: $li.data('draft-mode') || '',
                draft_place_type: $li.data('draft-place-type') || '',
                draft_place_id: $li.data('draft-place-id') || '',
                draft_publish_policy: $li.attr('data-draft-publish-policy') || 'choice',
                has_key: String($li.data('has-key')) === '1'
            });
        });
    }

    if (window.jQuery) {
        jQuery(function () {
            wikiInitAiSettings();
            wikiInitProviderTeams();
            wikiInitProviderMailboxes();
        });
    } else {
        document.addEventListener('DOMContentLoaded', function () {
            wikiInitAiSettings();
            wikiInitProviderTeams();
            wikiInitProviderMailboxes();
        });
    }
})();
@endsection
