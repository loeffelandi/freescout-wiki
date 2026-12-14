<div class="container-fluid">
    <div class="row">
        <div class="col-xs-12">
            <form class="form-horizontal margin-top" method="POST" action="{{ route('settings', ['section' => 'wiki']) }}">
                {{ csrf_field() }}

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('Base URL') }}</label>
                    <div class="col-sm-6">
                        <input type="url" class="form-control" name="settings[wiki.base_url]" value="{{ $settings['wiki.base_url'] ?? '' }}" placeholder="https://knowledge.example.com" required>
                        <p class="help-block">{{ __('Public HTTPS URL of the knowledge base. Used for every provider call.') }}</p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('Admin API key') }}</label>
                    <div class="col-sm-6">
                        <input type="password" class="form-control" name="settings[wiki.admin_api_key]" value="" autocomplete="new-password" placeholder="{{ \Modules\Wiki\Support\InstanceSettings::hasAdminKey() ? '********' : '' }}">
                        <p class="help-block">{{ __('Lists groups only. Never used to search, read, create or share documents. Leave blank to keep the current key.') }}</p>
                    </div>
                </div>

                <div class="form-group margin-top">
                    <div class="col-sm-6 col-sm-offset-2">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a class="btn btn-link" href="{{ route('wiki.teams') }}">{{ __('Wiki teams') }}</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
