@extends('layouts.app')

@section('title', __('Wiki team'))
@section('content_class', 'content-wrap')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-xs-12">
            <h1 class="margin-bottom">{{ $team->first_name }}</h1>
            <p class="block-help">
                {{ __('Paste the Outline API key of a service account. Access is whatever that key can see in Outline.') }}
            </p>

            @if ($baseUrl === '')
                <div class="alert alert-warning">
                    {{ __('Set the wiki base URL under Manage → Settings → Wiki first.') }}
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
                        <select class="form-control" name="provider" required>
                            @foreach ($providers as $id => $label)
                                <option value="{{ $id }}" @if (($connection['provider'] ?? 'outline') === $id) selected @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('Service account API key') }}</label>
                    <div class="col-sm-6">
                        <input type="password" class="form-control" name="api_key" value="" autocomplete="new-password" placeholder="{{ !empty($connection['has_key']) ? '********' : 'ol_api_…' }}" @if (empty($connection['has_key'])) required @endif>
                        <p class="help-block">{{ __('Leave blank to keep the current key. The key stays on the server and is never sent to the browser after save.') }}</p>
                    </div>
                </div>

                <div class="form-group margin-top">
                    <div class="col-sm-6 col-sm-offset-2">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <button type="button"
                                class="btn btn-default"
                                id="wiki-test-connection"
                                data-test-url="{{ $testUrl }}"
                                data-team-id="{{ $team->id }}"
                                data-testing-label="{{ __('Testing…') }}"
                                data-test-label="{{ __('Test connection') }}">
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
@endsection
