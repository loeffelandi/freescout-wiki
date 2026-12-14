@php
    $wikiHits = $panel['hits'] ?? [];
    $wikiPageSize = 3;
@endphp
<div class="conv-sidebar-block">
<div class="wiki-sidebar panel panel-default" id="wiki-sidebar"
     data-conversation-id="{{ (int) $conversation->id }}"
     data-fingerprint="{{ $panel['fingerprint'] ?? '' }}"
     data-thread-id="{{ (int) ($panel['thread_id'] ?? 0) }}"
     data-manual="0"
     data-hits='@json($wikiHits)'
     data-panel-url="{{ route('wiki.ticket.panel') }}"
     data-search-url="{{ route('wiki.ticket.search') }}"
     data-read-url="{{ route('wiki.ticket.read') }}"
     data-link-url="{{ route('wiki.ticket.link') }}"
     data-unlink-url="{{ route('wiki.ticket.unlink') }}"
     data-note-url="{{ route('wiki.ticket.note') }}"
     data-empty-label="{{ __('No wiki hits yet.') }}"
     data-link-label="{{ __('Link') }}"
     data-note-label="{{ __('Internal note') }}"
     data-linked-label="{{ __('Linked') }}"
     data-more-label="{{ __('Load more') }}"
     data-select-label="{{ __('Select a result to read.') }}">
    <div class="panel-heading">
        <strong>{{ __('Wiki') }}</strong>
        <button type="button"
                class="btn btn-link btn-xs wiki-expand"
                id="wiki-expand"
                title="{{ __('Open wiki') }}"
                aria-label="{{ __('Open wiki') }}">
            <i class="glyphicon glyphicon-fullscreen"></i>
        </button>
    </div>
    <div class="panel-body">
        <div class="form-group">
            <input type="search" class="form-control input-sm" id="wiki-search-input"
                   placeholder="{{ __('Search wiki') }}"
                   value=""
                   autocomplete="off">
        </div>

        <div id="wiki-links" class="wiki-links margin-bottom">
            @if (!empty($panel['links']))
                <p class="text-help text-uppercase small">{{ __('Linked') }}</p>
                <ul class="list-unstyled wiki-link-list">
                    @foreach ($panel['links'] as $link)
                        <li data-link-id="{{ $link['id'] }}">
                            <a href="#" class="wiki-read" data-provider="{{ $link['provider'] }}" data-document-id="{{ $link['document_id'] }}" data-team-id="0">{{ $link['title'] ?: $link['document_id'] }}</a>
                            <button type="button" class="btn btn-link btn-xs wiki-unlink" title="{{ __('Unlink') }}">&times;</button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div id="wiki-status" class="text-help small margin-bottom">
            @if (!empty($panel['empty_reason']) && $panel['empty_reason'] === 'no_team')
                {{ __('No wiki team connection for you.') }}
            @elseif (!empty($panel['empty_reason']) && $panel['empty_reason'] === 'no_hits' && empty($wikiHits))
                {{ __('No wiki hits yet.') }}
            @endif
        </div>

        <ul class="list-unstyled wiki-hit-list" id="wiki-hits">
            @foreach (array_slice($wikiHits, 0, $wikiPageSize) as $hit)
                <li class="wiki-hit"
                    data-provider="{{ $hit['provider'] ?? '' }}"
                    data-document-id="{{ $hit['id'] ?? '' }}"
                    data-team-id="{{ $hit['team_id'] ?? 0 }}"
                    data-title="{{ $hit['title'] ?? '' }}"
                    data-collection="{{ $hit['collection'] ?? '' }}"
                    data-url="{{ $hit['url'] ?? '' }}">
                    <a href="#" class="wiki-read">{{ $hit['title'] ?? $hit['id'] }}</a>
                    @php
                        $collection = $hit['collection'] ?? '';
                        $collectionLooksUuid = is_string($collection) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $collection);
                    @endphp
                    @if ($collection !== '' && !$collectionLooksUuid)
                        <div class="text-help small">{{ $collection }}</div>
                    @endif
                    @if (!empty($hit['snippet']))
                        <div class="small">{{ str_limit(strip_tags($hit['snippet']), 140) }}</div>
                    @endif
                    <div class="wiki-hit-actions">
                        <button type="button" class="btn btn-default btn-xs wiki-link">{{ __('Link') }}</button>
                        <button type="button" class="btn btn-default btn-xs wiki-note">{{ __('Internal note') }}</button>
                    </div>
                </li>
            @endforeach
        </ul>

        <button type="button"
                class="btn btn-link btn-sm wiki-load-more {{ count($wikiHits) > $wikiPageSize ? '' : 'hide' }}"
                id="wiki-load-more">
            {{ __('Load more') }}
        </button>

        <div id="wiki-reader" class="wiki-reader hide">
            <div class="wiki-reader-head">
                <strong id="wiki-reader-title"></strong>
                <button type="button" class="btn btn-link btn-xs" id="wiki-reader-close">&times;</button>
            </div>
            <div id="wiki-reader-body" class="wiki-reader-body small"></div>
            <div id="wiki-reader-error" class="text-danger small hide"></div>
        </div>
    </div>
</div>
</div>
