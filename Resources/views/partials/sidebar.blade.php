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
     data-draft-url="{{ route('wiki.ticket.draft') }}"
     data-draft-tree-url="{{ route('wiki.ticket.draft_tree') }}"
     data-share-url="{{ route('wiki.ticket.share') }}"
     data-ask-url="{{ route('wiki.ticket.ask') }}"
     data-ask-note-url="{{ route('wiki.ticket.ask_note') }}"
     data-ask-enabled="{{ !empty($panel['ask_enabled']) ? '1' : '0' }}"
     data-ask-prefill="{{ $panel['ask_prefill'] ?? '' }}"
     data-ask-label="{{ __('Ask wiki') }}"
     data-ask-submit-label="{{ __('Ask') }}"
     data-ask-note-label="{{ __('Add answer as note') }}"
     data-ask-error-label="{{ __('Could not reach the AI endpoint.') }}"
     data-ask-search-tab-label="{{ __('Search') }}"
     data-ask-loading-label="{{ __('Searching wiki and generating answer…') }}"
     data-ask-sources-label="{{ __('Sources') }}"
     data-ask-search-query-label="{{ __('Search terms') }}"
     data-ask-placeholder-label="{{ __('Ask a question about the wiki…') }}"
     data-ask-empty-hint-label="{{ __('Ask a question above to search the wiki and get a formatted answer with sources.') }}"
     data-drafts='@json($panel['drafts'] ?? [])'
     data-shares-sent='@json($panel['shares_sent'] ?? [])'
     data-share-label="{{ __('Share with customer') }}"
     data-share-short-label="{{ __('Customer') }}"
     data-share-warning="{{ __('This article will be readable on the internet without login for the chosen number of days.') }}"
     data-share-warning-no-expiry="{{ __('This article will be readable on the internet without login. This provider cannot set an automatic expiry; revoke the share in the wiki when finished.') }}"
     data-share-days-label="{{ __('Days') }}"
     data-share-confirm-label="{{ __('Create share') }}"
     data-share-cancel-label="{{ __('Cancel') }}"
     data-share-days-error="{{ __('Share duration must be 1 to 7 days.') }}"
     data-share-no-create-label="{{ __('Cannot create a new share with this key.') }}"
     data-editor-reply-label="{{ __('Share wiki with customer') }}"
     data-shares-sent-label="{{ __('Sent to customer') }}"
     data-empty-label="{{ __('No wiki hits yet.') }}"
     data-draft-label="{{ __('Create draft') }}"
     data-draft-confirm-label="{{ __('Create draft here') }}"
     data-draft-team-label="{{ __('Choose team') }}"
     data-draft-place-label="{{ __('Choose place') }}"
     data-draft-no-write-label="{{ __('No write access for drafts.') }}"
     data-draft-no-place-label="{{ __('Draft place is missing.') }}"
     data-draft-no-mode-label="{{ __('Draft mode is not configured for this team.') }}"
     data-draft-place-required-label="{{ __('Choose a place for the draft.') }}"
     data-draft-next-label="{{ __('Next') }}"
     data-draft-change-place-label="{{ __('Change place') }}"
     data-draft-title-label="{{ __('Title') }}"
     data-draft-content-label="{{ __('Content') }}"
     data-draft-save-draft-label="{{ __('Save as draft') }}"
     data-draft-publish-label="{{ __('Publish') }}"
     data-draft-publish-hint="{{ __('Drafts stay unpublished in the team key account. Published articles are immediately visible and editable in the wiki.') }}"
     data-draft-created-label="{{ __('Draft created and linked to this ticket.') }}"
     data-draft-published-label="{{ __('Article published and linked to this ticket.') }}"
     data-draft-title-required-label="{{ __('Title required.') }}"
     data-draft-close-label="{{ __('Close') }}"
     data-link-label="{{ __('Link') }}"
     data-note-label="{{ __('Internal note') }}"
     data-note-short-label="{{ __('Note') }}"
     data-linked-label="{{ __('Linked') }}"
     data-unlink-label="{{ __('Unlink') }}"
     data-more-label="{{ __('Load more') }}"
     data-select-label="{{ __('Select a result to read.') }}"
     data-editor-label="{{ __('Link wiki page') }}"
     data-editor-insert-hint="{{ __('Open an article, then insert it into the editor.') }}"
     data-insert-label="{{ __('Insert') }}"
     data-outline-label="{{ __('Open in Outline') }}"
     data-open-in-template="{{ __('Open in :provider') }}"
     data-provider-labels='@json(app(\Modules\Wiki\Knowledge\ProviderRegistry::class)->choices())'
     data-base-urls='@json($panel['base_urls'] ?? [])'
     data-base-url="{{ !empty($panel['base_urls'][0]) ? $panel['base_urls'][0] : '' }}"
     data-mermaid-url="{{ \Module::getPublicPath('wiki') }}/js/mermaid.min.js">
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
            <div class="wiki-search-wrap">
                <input type="search" class="form-control input-sm" id="wiki-search-input"
                       placeholder="{{ __('Search wiki') }}"
                       value=""
                       autocomplete="off">
                <i class="glyphicon glyphicon-search wiki-search-icon" aria-hidden="true"></i>
            </div>
        </div>

        @if (!empty($panel['ask_enabled']))
            <div class="wiki-ask margin-bottom" id="wiki-ask">
                <label class="text-help text-uppercase small" for="wiki-ask-input">{{ __('Ask wiki') }}</label>
                <textarea class="form-control input-sm wiki-ask-input" id="wiki-ask-input" rows="3" placeholder="{{ __('Ask a question about the wiki…') }}">{{ $panel['ask_prefill'] ?? '' }}</textarea>
                <div class="wiki-ask-actions margin-top">
                    <button type="button" class="btn btn-default btn-sm wiki-ask-submit" id="wiki-ask-submit">
                        <i class="glyphicon glyphicon-comment" aria-hidden="true"></i>
                        {{ __('Ask') }}
                    </button>
                    <button type="button" class="btn btn-link btn-sm wiki-ask-open-last hide" id="wiki-ask-open-last">
                        {{ __('Show answer') }}
                    </button>
                </div>
                <p class="wiki-ask-status text-danger small hide" id="wiki-ask-status"></p>
            </div>
        @endif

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

        <div id="wiki-shares-sent" class="wiki-shares-sent margin-bottom">
            @if (!empty($panel['shares_sent']))
                <p class="text-help text-uppercase small">{{ __('Sent to customer') }}</p>
                <ul class="list-unstyled wiki-share-sent-list">
                    @foreach ($panel['shares_sent'] as $sent)
                        <li>
                            <a href="{{ $sent['url'] }}" target="_blank" rel="noopener noreferrer">{{ $sent['title'] ?: $sent['url'] }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div id="wiki-drafts" class="wiki-drafts margin-bottom">
            @php
                $drafts = $panel['drafts'] ?? [];
                $draftCreatable = array_values(array_filter($drafts, function ($d) {
                    return !empty($d['can_create']);
                }));
                $draftBlocked = array_values(array_filter($drafts, function ($d) {
                    return empty($d['can_create']) && !empty($d['mode']);
                }));
            @endphp
            @if (count($draftCreatable))
                <button type="button" class="btn btn-default btn-sm wiki-draft-open" id="wiki-draft-open">
                    <i class="glyphicon glyphicon-file" aria-hidden="true"></i>
                    {{ __('Create draft') }}
                </button>
            @elseif (count($draftBlocked))
                @php
                    $reason = $draftBlocked[0]['block_reason'] ?? '';
                    $reasonLabel = $reason === 'no_place'
                        ? __('Draft place is missing.')
                        : ($reason === 'no_mode'
                            ? __('Draft mode is not configured for this team.')
                            : __('No write access for drafts.'));
                @endphp
                <p class="text-help small wiki-draft-blocked">{{ $reasonLabel }}</p>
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
                    data-url="{{ $hit['url'] ?? '' }}"
                    data-base-url="{{ $hit['base_url'] ?? '' }}">
                    <div class="wiki-hit-title">{{ $hit['title'] ?? $hit['id'] }}</div>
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
                    @php
                        $hitBase = !empty($hit['base_url'])
                            ? (string) $hit['base_url']
                            : (!empty($panel['base_urls'][0]) ? (string) $panel['base_urls'][0] : '');
                        $outlineHref = \Modules\Wiki\Support\OutlineUrl::absolute(
                            $hitBase,
                            $hit['url'] ?? '',
                            $hit['id'] ?? ''
                        );
                    @endphp
                    <div class="wiki-hit-actions">
                        <button type="button"
                                class="btn btn-default btn-xs wiki-icon-btn wiki-tip wiki-link"
                                data-tip="{{ __('Link') }}"
                                aria-label="{{ __('Link') }}">
                            <i class="glyphicon glyphicon-link" aria-hidden="true"></i>
                        </button>
                        <button type="button"
                                class="btn btn-default btn-xs wiki-icon-btn wiki-tip wiki-note"
                                data-tip="{{ __('Internal note') }}"
                                aria-label="{{ __('Internal note') }}">
                            <i class="glyphicon glyphicon-comment" aria-hidden="true"></i>
                        </button>
                        <button type="button"
                                class="btn btn-default btn-xs wiki-icon-btn wiki-tip wiki-share"
                                data-tip="{{ __('Share with customer') }}"
                                aria-label="{{ __('Share with customer') }}">
                            <i class="glyphicon glyphicon-share-alt" aria-hidden="true"></i>
                        </button>
                        @php
                            $hitProvider = (string) ($hit['provider'] ?? 'outline');
                            $providerChoices = app(\Modules\Wiki\Knowledge\ProviderRegistry::class)->choices();
                            $providerName = $providerChoices[$hitProvider] ?? ucfirst($hitProvider);
                            $openInLabel = __('Open in :provider', ['provider' => $providerName]);
                        @endphp
                        @if ($outlineHref !== '')
                            <a class="btn btn-default btn-xs wiki-icon-btn wiki-open-hit wiki-tip"
                               href="{{ $outlineHref }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               data-tip="{{ $openInLabel }}"
                               aria-label="{{ $openInLabel }}">
                                <i class="glyphicon glyphicon-new-window" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <button type="button"
                class="btn btn-link btn-sm wiki-load-more {{ count($wikiHits) > $wikiPageSize ? '' : 'hide' }}"
                id="wiki-load-more">
            <i class="glyphicon glyphicon-chevron-down" aria-hidden="true"></i>
            {{ __('Load more') }}
        </button>
    </div>
</div>
</div>
