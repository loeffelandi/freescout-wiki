@extends('layouts.app')

@section('title', __('Wiki teams'))
@section('content_class', 'content-wrap')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-xs-12">
            <h1 class="margin-bottom">{{ __('Wiki teams') }}</h1>
            <p class="block-help">
                {{ __('Each FreeScout team gets its own provider connection and service-account key. The service account is not a FreeScout user.') }}
            </p>

            @if ($baseUrl === '')
                <div class="alert alert-warning">
                    {{ __('Set the wiki base URL under Manage → Settings → Wiki first.') }}
                    <a href="{{ route('settings', ['section' => 'wiki']) }}">{{ __('Open settings') }}</a>
                </div>
            @endif

            @if (!count($teams))
                <p class="text-help">{{ __('No teams found. Create a team in the Teams module first.') }}</p>
            @else
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Team') }}</th>
                            <th>{{ __('Provider') }}</th>
                            <th>{{ __('Group') }}</th>
                            <th>{{ __('Key') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($teams as $row)
                            <tr>
                                <td>{{ $row['name'] }}</td>
                                <td>{{ $row['connection']['provider'] ?? '—' }}</td>
                                <td>{{ $row['connection']['group_name'] ?? ($row['connection']['group_id'] ?? '—') }}</td>
                                <td>{{ !empty($row['connection']['has_key']) ? __('Set') : __('Missing') }}</td>
                                <td class="text-right">
                                    <a class="btn btn-default btn-sm" href="{{ route('wiki.teams.edit', ['id' => $row['id']]) }}">{{ __('Edit') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
@endsection
