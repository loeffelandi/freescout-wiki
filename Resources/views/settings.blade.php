<div class="container-fluid">
    <div class="row">
        <div class="col-xs-12">
            <form id="wiki-settings-form" class="form-horizontal margin-top" method="POST" action="{{ route('settings', ['section' => 'wiki']) }}">
                {{ csrf_field() }}

                <h4 class="margin-top">{{ __('Knowledge providers') }}</h4>
                <p class="text-help">{{ __('Named entries with type and HTTPS base URL. Teams pick an entry and keep their own API key.') }}</p>

                @php
                    $configs = $settings['wiki.provider_configs'] ?? [];
                    $typeChoices = $settings['wiki.provider_types'] ?? [];
                @endphp

                @if (count($configs))
                    <table class="table table-condensed">
                        <thead>
                            <tr>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Base URL') }}</th>
                                <th>{{ __('Teams') }}</th>
                                <th>{{ __('Delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($configs as $cfg)
                                <tr>
                                    <td>
                                        <input type="text" class="form-control input-sm" name="settings[wiki.provider_configs][{{ $cfg['id'] }}][label]" value="{{ $cfg['label'] }}" required>
                                        <input type="hidden" name="settings[wiki.provider_configs][{{ $cfg['id'] }}][id]" value="{{ $cfg['id'] }}">
                                    </td>
                                    <td>
                                        <select class="form-control input-sm" name="settings[wiki.provider_configs][{{ $cfg['id'] }}][type]" required>
                                            @foreach ($typeChoices as $typeId => $typeLabel)
                                                <option value="{{ $typeId }}" @if (($cfg['type'] ?? '') === $typeId) selected @endif>{{ $typeLabel }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="url" class="form-control input-sm" name="settings[wiki.provider_configs][{{ $cfg['id'] }}][base_url]" value="{{ $cfg['base_url'] }}" placeholder="https://knowledge.example.com" required>
                                    </td>
                                    <td class="text-muted">{{ (int) ($cfg['team_count'] ?? 0) }}</td>
                                    <td>
                                        <label class="checkbox-inline">
                                            <input type="checkbox" name="settings[wiki.provider_configs_delete][]" value="{{ $cfg['id'] }}">
                                            {{ __('Delete') }}
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="text-help">{{ __('No provider entries yet. Add one below.') }}</p>
                @endif

                <div class="well well-sm">
                    <p class="text-help margin-bottom"><strong>{{ __('Add provider') }}</strong></p>
                    <div class="row">
                        <div class="col-sm-3">
                            <input type="text" class="form-control" name="settings[wiki.provider_config_new][label]" value="" placeholder="{{ __('Display name') }}">
                        </div>
                        <div class="col-sm-3">
                            <select class="form-control" name="settings[wiki.provider_config_new][type]">
                                <option value="">{{ __('Type') }}</option>
                                @foreach ($typeChoices as $typeId => $typeLabel)
                                    <option value="{{ $typeId }}">{{ $typeLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <input type="url" class="form-control" name="settings[wiki.provider_config_new][base_url]" value="" placeholder="https://knowledge.example.com">
                        </div>
                    </div>
                </div>

                @if (!empty($settings['wiki.draft_providers']))
                    <hr>
                    <h4 class="margin-top">{{ __('New documents from tickets') }}</h4>
                    <p class="text-help">{{ __('Choose per provider whether documents created from a ticket are saved as unpublished drafts, published immediately, or chosen by the agent.') }}</p>
                    @foreach ($settings['wiki.draft_providers'] as $pId => $pInfo)
                        <div class="form-group">
                            <label class="col-sm-2 control-label">{{ $pInfo['label'] }}</label>
                            <div class="col-sm-6">
                                @if (!empty($pInfo['supports_draft']))
                                    <select class="form-control" name="settings[wiki.draft_publish_policies][{{ $pId }}]">
                                        <option value="publish" {{ ($pInfo['policy'] ?? '') === 'publish' ? 'selected' : '' }}>{{ __('Publish immediately') }}</option>
                                        <option value="draft" {{ ($pInfo['policy'] ?? '') === 'draft' ? 'selected' : '' }}>{{ __('Always save as draft') }}</option>
                                        <option value="choice" {{ ($pInfo['policy'] ?? 'choice') === 'choice' ? 'selected' : '' }}>{{ __('Let agent choose (draft or publish)') }}</option>
                                    </select>
                                @else
                                    <input type="hidden" name="settings[wiki.draft_publish_policies][{{ $pId }}]" value="publish">
                                    <p class="form-control-static text-help">{{ __('Publish immediately (this provider does not support unpublished drafts via API).') }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif

                <hr>
                <h4 class="margin-top">{{ __('Wiki ask (optional)') }}</h4>
                <p class="text-help">{{ __('Without an endpoint the sidebar stays fulltext search only. This module never calls FreeScout AI Integration.') }}</p>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('AI endpoint') }}</label>
                    <div class="col-sm-6">
                        <input type="url" class="form-control" name="settings[wiki.ai_endpoint]" value="{{ $settings['wiki.ai_endpoint'] ?? '' }}" placeholder="https://api.openai.com/v1" autocomplete="off">
                        <p class="help-block">{{ __('OpenAI-compatible HTTPS base URL. Leave empty to hide the ask field.') }}</p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('AI API key') }}</label>
                    <div class="col-sm-6">
                        <input type="password" class="form-control" name="settings[wiki.ai_api_key]" value="" autocomplete="new-password" placeholder="{{ !empty($settings['wiki.ai_has_key']) ? '********' : '' }}">
                        <p class="help-block">{{ __('Leave blank to keep the current key.') }}</p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('AI model') }}</label>
                    <div class="col-sm-6">
                        <input type="text" class="form-control" name="settings[wiki.ai_model]" value="{{ $settings['wiki.ai_model'] ?? '' }}" placeholder="gpt-4o-mini" autocomplete="off">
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
