@extends('layouts.app')

@section('title', __('Wiki team'))
@section('content_class', 'content-wrap')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-xs-12">
            <h1 class="margin-bottom">{{ $team->first_name }}</h1>
            <p class="block-help">
                {{ __('Store the Outline group and the API key of a service account that is only a member of that group.') }}
            </p>

            @if (session('flash_error'))
                <div class="alert alert-danger">{{ session('flash_error') }}</div>
            @endif

            <form class="form-horizontal" method="POST" action="{{ route('wiki.teams.save', ['id' => $team->id]) }}">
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
                    <label class="col-sm-2 control-label">{{ __('Group') }}</label>
                    <div class="col-sm-6">
                        <select class="form-control" name="group_id" id="wiki-group-id" required>
                            @if (!empty($connection['group_id']))
                                <option value="{{ $connection['group_id'] }}" selected>{{ $connection['group_name'] ?: $connection['group_id'] }}</option>
                            @else
                                <option value="">{{ __('Select a group') }}</option>
                            @endif
                        </select>
                        <input type="hidden" name="group_name" id="wiki-group-name" value="{{ $connection['group_name'] ?? '' }}">
                        <p class="help-block">
                            @if ($hasAdminKey)
                                <a href="#" id="wiki-load-groups">{{ __('Load groups') }}</a>
                            @else
                                {{ __('Set an admin API key under Settings → Wiki to load groups.') }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __('Service account API key') }}</label>
                    <div class="col-sm-6">
                        <input type="password" class="form-control" name="api_key" value="" autocomplete="new-password" placeholder="{{ !empty($connection['has_key']) ? '********' : '' }}" @if (empty($connection['has_key'])) required @endif>
                        <p class="help-block">{{ __('Leave blank to keep the current key. The key stays on the server and is never sent to the browser after save.') }}</p>
                    </div>
                </div>

                <div class="form-group margin-top">
                    <div class="col-sm-6 col-sm-offset-2">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a class="btn btn-link" href="{{ route('wiki.teams') }}">{{ __('Back') }}</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('javascript')
    @parent
    <script>
        (function ($) {
            $('#wiki-load-groups').on('click', function (e) {
                e.preventDefault();
                var provider = $('select[name="provider"]').val();
                $.ajax({
                    url: @json(route('wiki.groups')),
                    method: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        provider: provider
                    }
                }).done(function (data) {
                    if (!data || data.status !== 'success') {
                        alert((data && data.msg) ? data.msg : 'Error');
                        return;
                    }
                    var $select = $('#wiki-group-id');
                    var current = $select.val();
                    $select.empty();
                    $select.append($('<option>', { value: '', text: @json(__('Select a group')) }));
                    (data.groups || []).forEach(function (group) {
                        $select.append($('<option>', {
                            value: group.id,
                            text: group.name,
                            selected: group.id === current
                        }));
                    });
                }).fail(function () {
                    alert('Error');
                });
            });

            $('#wiki-group-id').on('change', function () {
                var name = $(this).find('option:selected').text();
                $('#wiki-group-name').val(name || '');
            });
        })(jQuery);
    </script>
@endsection
