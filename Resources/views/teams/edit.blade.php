@extends('layouts.app')

@section('title', __('Wiki team'))
@section('content_class', 'content-wrap')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-xs-12">
            <h1 class="margin-bottom">{{ $team->first_name }}</h1>
            <p class="block-help">
                {{ __('Choose a named provider from Wiki settings and paste the service-account credentials. Access is whatever that key can see.') }}
            </p>
            <p class="block-help">
                {{ __('Beta providers are untested against live instances. See docs/providers.md in the Wiki module for formats and how to help validate them.') }}
            </p>

            @if (!count($providers))
                <div class="alert alert-warning">
                    {{ __('Create a knowledge provider under Manage → Settings → Wiki first.') }}
                    <a href="{{ route('settings', ['section' => 'wiki']) }}">{{ __('Open settings') }}</a>
                </div>
            @endif

            @if (session('flash_error'))
                <div class="alert alert-danger">{{ session('flash_error') }}</div>
            @endif

            <form id="wiki-team-form" class="form-horizontal" method="POST" action="{{ route('wiki.teams.save', ['id' => $team->id]) }}">
                {{ csrf_field() }}

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('Provider') }}</label>
                    <div class="col-sm-6">
                        <select class="form-control" name="provider_config_id" id="wiki-provider-config" @if (count($providers)) required @endif @if (!count($providers)) disabled @endif>
                            <option value="">{{ __('Select…') }}</option>
                            @foreach ($providers as $id => $label)
                                <option value="{{ $id }}"
                                    data-type="{{ $configMeta[$id]['type'] ?? '' }}"
                                    data-base-url="{{ $configMeta[$id]['base_url'] ?? '' }}"
                                    @if (($connection['provider_config_id'] ?? '') === $id) selected @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p id="wiki-provider-note" class="help-block" data-notes='@json($providerNotes ?? [])'></p>
                        <p id="wiki-provider-meta" class="help-block text-muted"></p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('Service account API key') }}</label>
                    <div class="col-sm-6">
                        <input type="password" class="form-control" name="api_key" id="wiki-api-key" value="" autocomplete="new-password" placeholder="{{ !empty($connection['has_key']) ? '********' : '' }}" @if (empty($connection['has_key']) && count($providers)) required @endif @if (!count($providers)) disabled @endif>
                        <p class="help-block" id="wiki-api-key-hint">{{ __('Leave blank to keep the current key. The key stays on the server and is never sent to the browser after save.') }}</p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('Draft placement') }}</label>
                    <div class="col-sm-6">
                        <select class="form-control" name="draft_mode" id="wiki-draft-mode" @if (!count($providers)) disabled @endif>
                            <option value="" @if (($connection['draft_mode'] ?? '') === '') selected @endif>{{ __('Not configured') }}</option>
                            <option value="fixed" @if (($connection['draft_mode'] ?? '') === 'fixed') selected @endif>{{ __('Fixed place') }}</option>
                            <option value="free" @if (($connection['draft_mode'] ?? '') === 'free') selected @endif>{{ __('Agent chooses') }}</option>
                        </select>
                        <p class="help-block">{{ __('Fixed: every draft lands at the place below. Free: the agent picks a writable place when creating.') }}</p>
                    </div>
                </div>

                <div class="form-group wiki-draft-place-fields @if (($connection['draft_mode'] ?? '') !== 'fixed') hide @endif">
                    <label class="col-sm-2 control-label">{{ __('Fixed place') }}</label>
                    <div class="col-sm-6">
                        <div class="row">
                            <div class="col-xs-4">
                                <select class="form-control" name="draft_place_type">
                                    <option value="collection" @if (($connection['draft_place_type'] ?? 'collection') === 'collection') selected @endif>{{ __('Collection') }}</option>
                                    <option value="document" @if (($connection['draft_place_type'] ?? '') === 'document') selected @endif>{{ __('Parent document') }}</option>
                                </select>
                            </div>
                            <div class="col-xs-8">
                                <input type="text" class="form-control" name="draft_place_id" value="{{ $connection['draft_place_id'] ?? '' }}" placeholder="{{ __('Collection or document id') }}">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group margin-top">
                    <div class="col-sm-6 col-sm-offset-2">
                        <button type="submit" class="btn btn-primary" @if (!count($providers)) disabled @endif>{{ __('Save') }}</button>
                        <button type="button"
                                class="btn btn-default"
                                id="wiki-test-connection"
                                data-test-url="{{ $testUrl }}"
                                data-team-id="{{ $team->id }}"
                                data-testing-label="{{ __('Testing…') }}"
                                data-test-label="{{ __('Test connection') }}"
                                @if (!count($providers)) disabled @endif>
                            {{ __('Test connection') }}
                        </button>
                        <a class="btn btn-link" href="{{ route('wiki.teams') }}">{{ __('Back') }}</a>
                        <p id="wiki-test-result" class="help-block margin-top hide" aria-live="polite"></p>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    var select = document.getElementById('wiki-provider-config');
    var noteEl = document.getElementById('wiki-provider-note');
    var metaEl = document.getElementById('wiki-provider-meta');
    var keyInput = document.getElementById('wiki-api-key');
    if (!select || !noteEl) return;
    var notes = {};
    try { notes = JSON.parse(noteEl.getAttribute('data-notes') || '{}'); } catch (e) { notes = {}; }
    var placeholders = {
        outline: 'ol_api_…',
        docmost: 'Bearer API key',
        bookstack: 'tokenId:tokenSecret',
        confluence: 'email:apiToken'
    };
    function refresh() {
        var opt = select.options[select.selectedIndex];
        var type = opt ? (opt.getAttribute('data-type') || '') : '';
        var baseUrl = opt ? (opt.getAttribute('data-base-url') || '') : '';
        var meta = notes[type] || {};
        noteEl.textContent = meta.note || '';
        if (metaEl) {
            metaEl.textContent = (type && baseUrl) ? (type + ' · ' + baseUrl) : '';
        }
        if (keyInput && !keyInput.value) {
            if (keyInput.getAttribute('placeholder') === '********') {
                keyInput.placeholder = '********';
            } else {
                keyInput.placeholder = placeholders[type] || '';
            }
        }
    }
    select.addEventListener('change', refresh);
    refresh();
})();
</script>
@endsection
