/* global jQuery, showModal */
(function ($) {
    var PAGE_SIZE = 3;
    var MODAL_PAGE_SIZE = 20;
    var allHits = [];
    var shownSidebar = 0;
    var shownModal = 0;
    var $openModal = null;
    var editorInsert = {
        active: false,
        forReply: false,
        textarea: null,
        pendingHtml: null
    };
    var askHistory = [];
    var searchDebounceTimer = null;
    var searchSeq = 0;
    var activeSearchXhr = null;
    var readSeq = 0;
    var activeReadXhr = null;
    var askSeq = 0;
    var askState = {
        question: '',
        fromTicket: false,
        lastKey: '',
        answer: '',
        answerHtml: '',
        sources: [],
        searchQuery: '',
        loading: false,
        error: ''
    };

    function root() {
        return $('#wiki-sidebar');
    }

    function escapeAttr(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showShareError(msg) {
        var text = String(msg || 'Error');
        if (typeof window.showFloatingAlert === 'function') {
            window.showFloatingAlert('error', text);
            return;
        }
        if ($openModal && $openModal.length) {
            var $err = $openModal.find('.wiki-reader-error');
            if ($err.length) {
                $err.removeClass('hide').text(text);
                return;
            }
        }
        $('#wiki-status').text(text);
    }

    function conversationId() {
        return root().data('conversation-id');
    }

    function token() {
        return $('meta[name="csrf-token"]').attr('content');
    }

    function post(url, data) {
        data = data || {};
        data._token = token();
        data.conversation_id = conversationId();
        return $.ajax({ url: url, method: 'POST', data: data });
    }

    function isUuid(value) {
        return /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(String(value || ''));
    }

    function collectionLabel(value) {
        if (!value || isUuid(value)) {
            return '';
        }
        return String(value);
    }

    function providerLabel(providerId) {
        var id = String(providerId || 'outline').toLowerCase();
        var map = root().data('provider-labels') || {};
        if (map && map[id]) {
            return String(map[id]);
        }
        if (!id) {
            return 'Outline';
        }
        return id.charAt(0).toUpperCase() + id.slice(1);
    }

    function openInLabel(providerId) {
        var tpl = root().data('open-in-template') || 'Open in :provider';
        return String(tpl).replace(/:provider/g, providerLabel(providerId));
    }

    function actionLabel(kind, providerId) {
        if (kind === 'link') {
            return root().data('link-label') || 'Link';
        }
        if (kind === 'note') {
            return root().data('note-label') || 'Internal note';
        }
        return openInLabel(providerId);
    }

    function actionShortLabel(kind) {
        if (kind === 'note') {
            return root().data('note-short-label') || 'Note';
        }
        return actionLabel(kind);
    }

    function setTip($el, label) {
        if (!$el || !$el.length) {
            return;
        }
        $el.attr('data-tip', label).attr('aria-label', label);
    }

    var $tipFloat = null;

    function tipFloat() {
        if (!$tipFloat || !$tipFloat.length) {
            $tipFloat = $('<div class="wiki-tip-float hide"/>').appendTo(document.body);
        }
        return $tipFloat;
    }

    function hideTipFloat() {
        tipFloat().addClass('hide').text('');
    }

    function showTipFloat($el) {
        var text = String($el.attr('data-tip') || '').trim();
        if (!text) {
            hideTipFloat();
            return;
        }
        var $tip = tipFloat().text(text).removeClass('hide');
        var rect = $el[0].getBoundingClientRect();
        var tipW = $tip.outerWidth() || 0;
        var tipH = $tip.outerHeight() || 0;
        var left = rect.left + (rect.width / 2) - (tipW / 2);
        var top = rect.bottom + 6;
        var pad = 8;
        left = Math.max(pad, Math.min(left, window.innerWidth - tipW - pad));
        if (top + tipH > window.innerHeight - pad) {
            top = Math.max(pad, rect.top - tipH - 6);
        }
        $tip.css({ left: left + 'px', top: top + 'px' });
    }

    $(document).on('mouseenter focusin', '.wiki-tip[data-tip]', function () {
        showTipFloat($(this));
    });
    $(document).on('mouseleave focusout', '.wiki-tip[data-tip]', function () {
        hideTipFloat();
    });
    $(document).on('scroll', hideTipFloat);
    $(window).on('resize', hideTipFloat);

    function actionIcon(kind) {
        if (kind === 'link') {
            return 'glyphicon-link';
        }
        if (kind === 'note') {
            return 'glyphicon-comment';
        }
        return 'glyphicon-new-window';
    }

    /** Action control: icon-only (with fast tip) or icon+label. */
    function iconAction(kind, opts) {
        opts = opts || {};
        var size = opts.size || 'xs';
        var label = actionLabel(kind, opts.provider);
        var shortLabel = actionShortLabel(kind);
        var icon = actionIcon(kind);
        var withLabel = !!opts.withLabel;
        var classes = 'btn btn-default btn-' + size + ' wiki-icon-btn';
        if (withLabel) {
            classes += ' wiki-icon-btn-labeled';
        } else {
            classes += ' wiki-tip';
        }
        if (kind === 'link') {
            classes += ' wiki-link';
        } else if (kind === 'note') {
            classes += ' wiki-note';
        } else if (opts.openHit) {
            classes += ' wiki-open-hit';
        } else {
            classes += ' wiki-open-outline';
        }
        var $icon = $('<i class="glyphicon" aria-hidden="true"/>').addClass(icon);
        if (kind === 'outline') {
            var $a = $('<a/>')
                .addClass(classes)
                .attr('href', opts.href || '#')
                .attr('target', '_blank')
                .attr('rel', 'noopener noreferrer')
                .attr('aria-label', label)
                .append($icon);
            if (!withLabel) {
                $a.attr('data-tip', label);
            }
            if (opts.hide) {
                $a.addClass('hide');
            }
            return $a;
        }
        var $btn = $('<button type="button"/>')
            .addClass(classes)
            .attr('aria-label', label)
            .append($icon);
        if (withLabel) {
            $btn.append($('<span/>').text(shortLabel));
        } else {
            $btn.attr('data-tip', label);
        }
        return $btn;
    }

    function insertLabel() {
        return root().data('insert-label') || 'Insert';
    }

    function insertActionButton(size) {
        var label = insertLabel();
        return $('<button type="button"/>')
            .addClass('btn btn-default btn-' + (size || 'xs') + ' wiki-icon-btn wiki-tip wiki-insert')
            .attr('aria-label', label)
            .attr('data-tip', label)
            .append($('<i class="glyphicon glyphicon-import" aria-hidden="true"/>'));
    }

    function shareLabel() {
        return root().data('share-label') || 'Share with customer';
    }

    function shareActionButton(size) {
        var label = shareLabel();
        return $('<button type="button"/>')
            .addClass('btn btn-default btn-' + (size || 'xs') + ' wiki-icon-btn wiki-tip wiki-share')
            .attr('aria-label', label)
            .attr('data-tip', label)
            .append($('<i class="glyphicon glyphicon-share-alt" aria-hidden="true"/>'));
    }

    function hitElement(hit, opts) {
        opts = opts || {};
        var insertMode = !!opts.insertMode;
        var provider = hit.provider || 'outline';
        var $li = $('<li class="wiki-hit"/>')
            .attr('data-provider', provider)
            .attr('data-document-id', hit.id || '')
            .attr('data-team-id', hit.team_id || 0)
            .attr('data-mailbox-id', hit.mailbox_id || 0)
            .attr('data-title', hit.title || '')
            .attr('data-collection', hit.collection || '')
            .attr('data-url', hit.url || '')
            .attr('data-base-url', hit.base_url || '');
        $li.append($('<div class="wiki-hit-title"/>').text(hit.title || hit.id));
        var collection = collectionLabel(hit.collection);
        if (collection) {
            $li.append($('<div class="text-help small"/>').text(collection));
        }
        if (hit.snippet) {
            $li.append($('<div class="small"/>').text(String(hit.snippet).replace(/<[^>]+>/g, '').slice(0, 140)));
        }
        var $actions = $('<div class="wiki-hit-actions"/>');
        if (insertMode) {
            $actions.append(insertActionButton('xs'));
        } else {
            $actions.append(iconAction('link', { provider: provider }));
            $actions.append(iconAction('note', { provider: provider }));
            $actions.append(shareActionButton('xs'));
            var outlineHref = absoluteOutlineUrl(hit.url || '', hit.id || '', hit.base_url || '');
            if (outlineHref) {
                $actions.append(iconAction('outline', { href: outlineHref, openHit: true, provider: provider }));
            }
        }
        $li.append($actions);
        return $li;
    }

    function docAttrsFrom($el) {
        var $ctx = $el.closest('.wiki-hit');
        if (!$ctx.length) {
            $ctx = $el.closest('.wiki-reader');
        }
        if (!$ctx.length) {
            $ctx = $el;
        }
        return {
            provider: $ctx.attr('data-provider') || $ctx.data('provider') || 'outline',
            document_id: $ctx.attr('data-document-id') || $ctx.data('document-id') || '',
            team_id: $ctx.attr('data-team-id') || $ctx.data('team-id') || 0,
            mailbox_id: $ctx.attr('data-mailbox-id') || $ctx.data('mailbox-id') || 0,
            title: $ctx.attr('data-title') || $ctx.data('title') || '',
            collection: $ctx.attr('data-collection') || $ctx.data('collection') || '',
            url: $ctx.attr('data-url') || $ctx.data('url') || ''
        };
    }

    function wikiBaseUrls() {
        var multi = root().data('base-urls');
        var list = [];
        if ($.isArray(multi)) {
            list = multi;
        } else if (multi && typeof multi === 'object') {
            list = $.map(multi, function (v) { return v; });
        }
        if (!list.length) {
            var single = root().data('base-url');
            if (single) {
                list = [single];
            }
        }
        return $.map(list, function (u) {
            return String(u || '').replace(/\/+$/, '');
        }).filter(function (u) {
            return !!u;
        });
    }

    function sameWikiOrigin(url, preferredBase) {
        var bases = preferredBase
            ? [String(preferredBase || '').replace(/\/+$/, '')].concat(wikiBaseUrls())
            : wikiBaseUrls();
        try {
            var target = new URL(url);
            if (target.protocol !== 'https:') {
                return false;
            }
            for (var i = 0; i < bases.length; i++) {
                try {
                    var origin = new URL(bases[i]);
                    if (origin.protocol === 'https:' && target.host === origin.host) {
                        return true;
                    }
                } catch (inner) { /* skip */ }
            }
            return false;
        } catch (err) {
            return false;
        }
    }

    function absoluteOutlineUrl(pathOrUrl, documentId, preferredBase) {
        pathOrUrl = String(pathOrUrl || '').trim();
        if (/^[a-z][a-z0-9+.-]*:/i.test(pathOrUrl)) {
            if (/^https:\/\//i.test(pathOrUrl) && sameWikiOrigin(pathOrUrl, preferredBase)) {
                return pathOrUrl;
            }
            pathOrUrl = '';
        }
        var base = String(preferredBase || '').replace(/\/+$/, '') || wikiBaseUrls()[0] || '';
        if (pathOrUrl !== '' && base !== '' && pathOrUrl.indexOf('//') !== 0) {
            return base + '/' + pathOrUrl.replace(/^\/+/, '');
        }
        documentId = String(documentId || '').trim();
        if (base !== '' && documentId !== '') {
            return base + '/doc/' + documentId;
        }
        return '';
    }

    function updateMoreButton($btn, shown) {
        if (!$btn || !$btn.length) {
            return;
        }
        if (shown < allHits.length) {
            $btn.removeClass('hide').prop('disabled', false);
        } else {
            $btn.addClass('hide');
        }
    }

    function renderMermaid($body) {
        var nodes = $body.find('.wiki-mermaid .mermaid, pre.mermaid').get();
        if (!nodes.length) {
            return;
        }
        function run() {
            if (!window.mermaid || typeof window.mermaid.run !== 'function') {
                return;
            }
            try {
                window.mermaid.run({ nodes: nodes });
            } catch (err) {
                // Keep source visible if a diagram fails.
            }
        }
        if (window.mermaid) {
            run();
            return;
        }
        var src = String(root().data('mermaid-url') || '').trim();
        if (!src) {
            // Same folder as module.js (CSP: script-src 'self' only).
            var moduleSrc = $('script[src*="module.js"]').filter(function () {
                return /Wiki|wiki/.test(this.src || this.getAttribute('src') || '');
            }).attr('src') || '';
            src = String(moduleSrc).replace(/module\.js(\?.*)?$/, 'mermaid.min.js');
        }
        if (!src || /jsdelivr|cdn\./i.test(src)) {
            return;
        }
        if (window.__wikiMermaidLoading) {
            $(document).one('wiki-mermaid-ready', run);
            return;
        }
        window.__wikiMermaidLoading = true;
        var script = document.createElement('script');
        script.src = src;
        script.async = true;
        script.onload = function () {
            try {
                window.mermaid.initialize({
                    startOnLoad: false,
                    theme: 'neutral',
                    securityLevel: 'strict'
                });
            } catch (err) {
                // ignore
            }
            window.__wikiMermaidLoading = false;
            $(document).trigger('wiki-mermaid-ready');
            run();
        };
        script.onerror = function () {
            window.__wikiMermaidLoading = false;
        };
        document.head.appendChild(script);
    }

    function renderList($list, $moreBtn, start, pageSize, opts) {
        opts = opts || {};
        if (typeof opts.insertMode === 'undefined') {
            opts.insertMode = !!(editorInsert.active && $list.closest('.wiki-modal').length);
        }
        var next = allHits.slice(start, start + pageSize);
        next.forEach(function (hit) {
            $list.append(hitElement(hit, opts));
        });
        return start + next.length;
    }

    function applyModalInsertMode(modal) {
        modal = modal || $openModal;
        if (!modal || !modal.length) {
            return;
        }
        var insert = !!editorInsert.active;
        modal.toggleClass('wiki-modal-insert-mode', insert);
        modal.find('.wiki-modal-tabs').toggleClass('hide', insert || !askEnabled());
        modal.find('.wiki-reader-actions-normal').toggleClass('hide', insert);
        modal.find('.wiki-reader-actions-insert').toggleClass('hide', !insert);
        if (insert) {
            setModalTab(modal, 'search');
            var hint = root().data('editor-insert-hint') || '';
            if (hint) {
                modal.find('.wiki-status').text(hint);
            }
        }
    }

    function setHits(hits) {
        allHits = hits || [];
        shownSidebar = 0;
        shownModal = 0;

        var $sidebarList = $('#wiki-hits').empty();
        var $sidebarMore = $('#wiki-load-more');
        if (!allHits.length) {
            $('#wiki-status').text(root().data('empty-label') || '');
            updateMoreButton($sidebarMore, 0);
            if ($openModal && $openModal.length) {
                $openModal.find('.wiki-hit-list').empty();
                $openModal.find('.wiki-status').text(root().data('empty-label') || '');
                updateMoreButton($openModal.find('.wiki-load-more'), 0);
            }
            return;
        }

        $('#wiki-status').text('');
        shownSidebar = renderList($sidebarList, $sidebarMore, 0, PAGE_SIZE);
        updateMoreButton($sidebarMore, shownSidebar);

        if ($openModal && $openModal.length) {
            var $modalList = $openModal.find('.wiki-hit-list').empty();
            $openModal.find('.wiki-status').text(editorInsert.active
                ? (root().data('editor-insert-hint') || '')
                : '');
            shownModal = renderList($modalList, $openModal.find('.wiki-load-more'), 0, MODAL_PAGE_SIZE, {
                insertMode: editorInsert.active
            });
            updateMoreButton($openModal.find('.wiki-load-more'), shownModal);
            applyModalInsertMode($openModal);
        }
    }

    function showMoreSidebar() {
        shownSidebar = renderList($('#wiki-hits'), $('#wiki-load-more'), shownSidebar, PAGE_SIZE);
        updateMoreButton($('#wiki-load-more'), shownSidebar);
    }

    function showMoreModal() {
        if (!$openModal || !$openModal.length) {
            return;
        }
        shownModal = renderList(
            $openModal.find('.wiki-hit-list'),
            $openModal.find('.wiki-load-more'),
            shownModal,
            MODAL_PAGE_SIZE,
            { insertMode: editorInsert.active }
        );
        updateMoreButton($openModal.find('.wiki-load-more'), shownModal);
    }

    function backgroundRefresh() {
        var $el = root();
        if (!$el.length || String($el.data('manual')) === '1') {
            return;
        }
        post($el.data('search-url'), { persist: 1 }).done(function (data) {
            if (!data || data.status !== 'success' || !data.allowed) {
                return;
            }
            if (String($el.data('manual')) === '1') {
                return;
            }
            if (data.thread_id) {
                $el.attr('data-thread-id', data.thread_id);
            }
            if (data.fingerprint && data.fingerprint === String($el.data('fingerprint'))) {
                return;
            }
            $el.data('fingerprint', data.fingerprint || '');
            setHits(data.hits || []);
        });
    }

    function runSearch(q) {
        var $el = root();
        var seq = ++searchSeq;
        if (activeSearchXhr && activeSearchXhr.readyState !== 4) {
            activeSearchXhr.abort();
        }
        if (q === '') {
            $el.data('manual', 0);
            activeSearchXhr = post($el.data('panel-url')).done(function (data) {
                if (seq !== searchSeq || !data || !data.allowed) {
                    return;
                }
                if (data.thread_id) {
                    $el.attr('data-thread-id', data.thread_id);
                }
                if ($.isArray(data.ask_history) && !askState.loading) {
                    setAskHistory(data.ask_history);
                    renderAskModal($openModal);
                }
                $el.data('fingerprint', data.fingerprint || '');
                setHits(data.hits || []);
                if (data.empty_reason === 'no_hits') {
                    $('#wiki-status').text($el.data('empty-label') || '');
                }
            });
            return;
        }
        $el.data('manual', 1);
        activeSearchXhr = post($el.data('search-url'), { q: q, persist: 0 }).done(function (data) {
            if (seq !== searchSeq || !data || !data.allowed) {
                return;
            }
            setHits(data.hits || []);
            if (!(data.hits || []).length) {
                $('#wiki-status').text($el.data('empty-label') || '');
            }
        });
    }

    function askEnabled() {
        var $el = root();
        return String($el.attr('data-ask-enabled') || $el.data('ask-enabled') || '') === '1';
    }

    function askFromTicketEnabled() {
        var $el = root();
        return String($el.attr('data-ask-from-ticket-enabled') || $el.data('ask-from-ticket-enabled') || '') === '1';
    }

    function setModalTab($modal, tab) {
        $modal = $modal || $openModal;
        if (!$modal || !$modal.length) {
            return;
        }
        var active = (tab === 'ask' && askEnabled() && !editorInsert.active) ? 'ask' : 'search';
        $modal.find('.wiki-modal-tabs > li').each(function () {
            $(this).toggleClass('active', $(this).attr('data-wiki-tab') === active);
        });
        $modal.find('.wiki-modal-pane-search').toggleClass('hide', active !== 'search');
        $modal.find('.wiki-modal-pane-ask').toggleClass('hide', active !== 'ask');
        if (active === 'ask') {
            renderAskModal($modal);
        }
    }

    function askLoadingHtml(label) {
        return '<span class="wiki-spinner" role="status" aria-label="' + escapeAttr(label || 'Loading…') + '"></span>';
    }

    function askMetaText() {
        var $el = root();
        var metaParts = [];
        if (askState.fromTicket) {
            metaParts.push($el.data('ask-ticket-source-label') || 'Based on ticket');
        }
        if (askState.searchQuery) {
            var qLabel = $el.data('ask-search-query-label') || 'Search terms';
            metaParts.push(qLabel + ': ' + askState.searchQuery);
        }
        return metaParts.join(' · ');
    }

    function renderAskSources($sources) {
        if (!$sources || !$sources.length) {
            return;
        }
        var $el = root();
        $sources.empty();
        if (askState.sources && askState.sources.length) {
            var sourcesLabel = $el.data('ask-sources-label') || 'Sources';
            $sources.append(
                $('<div class="wiki-ask-sources-head"/>').text(sourcesLabel + ' (' + askState.sources.length + ')')
            );
            var $list = $('<ol class="wiki-ask-sources-list"/>').appendTo($sources);
            askState.sources.forEach(function (src, idx) {
                var title = src.title || src.id || '';
                var provider = src.provider || 'outline';
                var teamId = src.team_id || 0;
                var mailboxId = src.mailbox_id || 0;
                var docId = src.id || '';
                var col = collectionLabel(src.collection);
                var openUrl = src.open_url || '';
                if (!openUrl && src.base_url) {
                    openUrl = absoluteOutlineUrl(src.url || '', docId, src.base_url);
                }

                var $li = $('<li class="wiki-ask-source-item"/>');
                $li.append($('<span class="wiki-ask-source-num"/>').text('[' + (idx + 1) + ']'));

                var $main = $('<div class="wiki-ask-source-main"/>').appendTo($li);
                $('<a href="#" class="wiki-ask-source-open"/>')
                    .attr('data-provider', provider)
                    .attr('data-team-id', teamId)
                    .attr('data-mailbox-id', mailboxId)
                    .attr('data-document-id', docId)
                    .attr('data-title', title)
                    .attr('data-collection', src.collection || '')
                    .attr('data-url', src.url || '')
                    .attr('data-base-url', src.base_url || '')
                    .text(title)
                    .appendTo($main);
                if (col) {
                    $('<div class="text-help small"/>').text(col).appendTo($main);
                }

                if (openUrl) {
                    var openLabel = openInLabel(provider);
                    $('<a class="btn btn-default btn-xs wiki-icon-btn wiki-tip" target="_blank" rel="noopener noreferrer"/>')
                        .attr('href', openUrl)
                        .attr('data-tip', openLabel)
                        .attr('aria-label', openLabel)
                        .append($('<i class="glyphicon glyphicon-new-window" aria-hidden="true"/>'))
                        .appendTo($li);
                }
                $list.append($li);
            });
            $sources.removeClass('hide');
        } else {
            $sources.addClass('hide');
        }
    }

    function normalizeAskQuestion(q) {
        return $.trim(q || '').replace(/\s+/g, ' ').toLowerCase();
    }

    function currentThreadId() {
        var $el = root();
        return Number($el.attr('data-thread-id') || $el.data('thread-id') || 0);
    }

    function setAskHistory(list) {
        if (!$.isArray(list)) {
            askHistory = [];
            return;
        }
        askHistory = list.filter(function (item) {
            return item && typeof item === 'object' && (item.key || item.request_hash) && (item.answerHtml || item.answer_html || item.answer);
        }).map(function (item) {
            var key = String(item.key || item.request_hash || '');
            return {
                id: Number(item.id || 0),
                key: key,
                request_hash: String(item.request_hash || key),
                from_ticket: !!(item.from_ticket || item.fromTicket),
                thread_id: Number(item.thread_id || 0),
                question: String(item.question || ''),
                search_query: String(item.search_query || ''),
                answer: String(item.answer || ''),
                answer_html: String(item.answer_html || item.answerHtml || ''),
                sources: $.isArray(item.sources) ? item.sources : [],
                updated_ts: Number(item.updated_ts || 0)
            };
        });
    }

    function initialAskHistory() {
        var raw = root().attr('data-ask-history');
        if (!raw) {
            return [];
        }
        try {
            var parsed = JSON.parse(raw);
            return $.isArray(parsed) ? parsed : [];
        } catch (err) {
            return [];
        }
    }

    function findAskHistoryByKey(key) {
        if (!key) {
            return null;
        }
        for (var i = 0; i < askHistory.length; i++) {
            if (askHistory[i] && askHistory[i].key === key) {
                return askHistory[i];
            }
        }
        return null;
    }

    function findAskHistoryByQuestion(question) {
        var norm = normalizeAskQuestion(question);
        if (!norm) {
            return null;
        }
        for (var i = 0; i < askHistory.length; i++) {
            var item = askHistory[i];
            if (item && !item.from_ticket && normalizeAskQuestion(item.question) === norm) {
                return item;
            }
        }
        return null;
    }

    function findAskHistoryForTicket() {
        var tid = currentThreadId();
        for (var i = 0; i < askHistory.length; i++) {
            var item = askHistory[i];
            if (item && item.from_ticket && Number(item.thread_id || 0) === tid) {
                return item;
            }
        }
        return null;
    }

    function upsertAskEntry(entry) {
        if (!entry || typeof entry !== 'object') {
            return null;
        }
        var entryKey = String(entry.key || entry.request_hash || '');
        setAskHistory([entry].concat(askHistory.filter(function (item) {
            return item && item.key !== entryKey;
        })));
        return askHistory[0] || null;
    }

    function applyAskEntry(entry, options) {
        if (!entry) {
            return;
        }
        var fillInput = !(options && options.fillInput === false);
        askState.fromTicket = !!entry.from_ticket;
        askState.lastKey = String(entry.key || entry.request_hash || '');
        askState.answer = String(entry.answer || '');
        askState.answerHtml = String(entry.answer_html || '');
        askState.sources = $.isArray(entry.sources) ? entry.sources : [];
        askState.searchQuery = String(entry.search_query || '');
        askState.error = '';
        askState.loading = false;
        if (fillInput && !entry.from_ticket) {
            askState.question = String(entry.question || '');
            $('#wiki-ask-input').val(askState.question);
            if ($openModal && $openModal.length) {
                $openModal.find('.wiki-modal-ask-input').val(askState.question);
            }
        }
        renderAskModal($openModal);
    }

    function formatAskTime(ts) {
        if (!ts) {
            return '';
        }
        var d = new Date(ts);
        if (isNaN(d.getTime())) {
            return '';
        }
        var now = new Date();
        var hh = ('0' + d.getHours()).slice(-2);
        var mm = ('0' + d.getMinutes()).slice(-2);
        if (d.getFullYear() === now.getFullYear()
            && d.getMonth() === now.getMonth()
            && d.getDate() === now.getDate()) {
            return hh + ':' + mm;
        }
        var dd = ('0' + d.getDate()).slice(-2);
        var mo = ('0' + (d.getMonth() + 1)).slice(-2);
        return dd + '.' + mo + '. ' + hh + ':' + mm;
    }

    function renderAskHistory($container) {
        if (!$container || !$container.length) {
            return;
        }
        $container.empty();
        if (!askHistory.length) {
            $container.addClass('hide');
            return;
        }
        var $el = root();
        var headLabel = $el.data('ask-history-label') || 'Previous answers';
        var removeLabel = $el.data('ask-history-remove-label') || 'Remove from history';
        var ticketLabel = $el.data('ask-from-ticket-label') || 'Ask from ticket';
        $container.append(
            $('<div class="wiki-ask-history-head"/>').text(headLabel + ' (' + askHistory.length + ')')
        );
        var $list = $('<ul class="wiki-ask-history-list"/>').appendTo($container);
        askHistory.forEach(function (item) {
            var label = item.from_ticket ? ticketLabel : (item.question || ticketLabel);
            var timeStr = formatAskTime(item.updated_ts);
            var $li = $('<li class="wiki-ask-history-item"/>')
                .toggleClass('is-active', item.key === askState.lastKey);
            var $pick = $('<button type="button" class="wiki-ask-history-pick"/>')
                .attr('data-ask-key', item.key)
                .attr('title', label);
            $('<span class="wiki-ask-history-label"/>').text(label).appendTo($pick);
            if (timeStr) {
                $('<span class="wiki-ask-history-time"/>').text(timeStr).appendTo($pick);
            }
            $li.append($pick);
            $('<button type="button" class="wiki-ask-history-remove">&times;</button>')
                .attr('data-ask-key', item.key)
                .attr('title', removeLabel)
                .attr('aria-label', removeLabel)
                .appendTo($li);
            $list.append($li);
        });
        $container.removeClass('hide');
    }

    function deleteAskHistoryEntry(key, $btn) {
        var $el = root();
        var url = $el.data('ask-history-delete-url');
        if (!url || !key) {
            return;
        }
        if ($btn && $btn.length) {
            $btn.prop('disabled', true);
        }
        post(url, { request_hash: key }).done(function (data) {
            if (!data || data.status !== 'success') {
                if ($btn && $btn.length) {
                    $btn.prop('disabled', false);
                }
                return;
            }
            askHistory = askHistory.filter(function (item) {
                return item && item.key !== key;
            });
            if (askState.lastKey === key) {
                askState.lastKey = '';
                askState.answer = '';
                askState.answerHtml = '';
                askState.sources = [];
                askState.searchQuery = '';
                askState.fromTicket = false;
                askState.error = '';
            }
            renderAskModal($openModal);
        }).fail(function () {
            if ($btn && $btn.length) {
                $btn.prop('disabled', false);
            }
        });
    }

    function syncSidebarAskStatus() {
        renderAskSidebar();
    }

    function renderAskSidebar() {
        var $el = root();
        var $sidebarStatus = $('#wiki-ask-status');
        var $result = $('#wiki-ask-result');
        var $query = $('#wiki-ask-query');
        var $ans = $('#wiki-ask-answer');
        var $actions = $('#wiki-ask-result-actions');
        var $sources = $('#wiki-ask-sources');
        var $history = $('#wiki-ask-history');
        var hasAnswer = !!(askState.answerHtml || askState.answer);

        $('#wiki-ask-submit').prop('disabled', !!askState.loading);
        $('#wiki-ask-from-ticket').prop('disabled', !!askState.loading);
        $('#wiki-ask-note').prop('disabled', !!askState.loading);
        $('#wiki-ask-regenerate').prop('disabled', !!askState.loading);

        renderAskHistory($history);

        if (askState.error && !askState.loading) {
            $sidebarStatus.removeClass('hide text-muted').addClass('text-danger')
                .text(askState.error);
        } else {
            $sidebarStatus.addClass('hide').removeClass('text-danger text-muted').empty();
        }

        if (!askState.loading && !hasAnswer) {
            $result.addClass('hide');
            $query.addClass('hide').text('');
            $ans.empty();
            $actions.addClass('hide');
            $('#wiki-ask-open-last').addClass('hide');
            $sources.addClass('hide').empty();
            return;
        }

        $result.removeClass('hide');
        var metaText = askState.loading ? '' : askMetaText();
        if (metaText) {
            $query.removeClass('hide').text(metaText);
        } else {
            $query.addClass('hide').text('');
        }

        if (askState.loading) {
            $ans.html('<div class="wiki-modal-ask-loading-box">'
                + askLoadingHtml($el.data('ask-loading-label') || 'Loading…')
                + '</div>');
            $actions.addClass('hide');
            $('#wiki-ask-open-last').addClass('hide');
            $sources.addClass('hide').empty();
            return;
        }

        if (askState.answerHtml) {
            $ans.html(askState.answerHtml);
        } else if (askState.answer) {
            $ans.html($('<div/>').text(askState.answer).html().replace(/\n/g, '<br>'));
        }

        if (hasAnswer) {
            $actions.removeClass('hide');
            $('#wiki-ask-open-last').removeClass('hide');
        } else {
            $actions.addClass('hide');
            $('#wiki-ask-open-last').addClass('hide');
        }

        renderAskSources($sources);
    }

    function renderAskModal($modal) {
        $modal = $modal || $openModal;
        renderAskSidebar();
        if (!$modal || !$modal.length) {
            return;
        }
        var $el = root();
        var $input = $modal.find('.wiki-modal-ask-input');
        var $btn = $modal.find('.wiki-modal-ask-submit');
        var $note = $modal.find('.wiki-modal-ask-note');
        var $regen = $modal.find('.wiki-modal-ask-regenerate');
        var $status = $modal.find('.wiki-modal-ask-status');
        var $query = $modal.find('.wiki-modal-ask-query');
        var $ans = $modal.find('.wiki-modal-ask-answer');
        var $sources = $modal.find('.wiki-modal-ask-sources');
        var $history = $modal.find('.wiki-modal-ask-history');

        if (askState.question && $.trim($input.val() || '') !== askState.question) {
            $input.val(askState.question);
        } else if (!askState.question && !$.trim($input.val() || '')) {
            $input.val($('#wiki-ask-input').val() || '');
        }

        $btn.prop('disabled', !!askState.loading);
        $modal.find('.wiki-modal-ask-from-ticket').prop('disabled', !!askState.loading);
        $regen.prop('disabled', !!askState.loading);
        renderAskHistory($history);

        if (askState.error && !askState.loading) {
            $status.removeClass('hide text-muted').addClass('text-danger')
                .text(askState.error);
        } else {
            $status.addClass('hide').removeClass('text-danger text-muted').empty();
        }

        var metaText = askState.loading ? '' : askMetaText();
        if (metaText) {
            $query.removeClass('hide').text(metaText);
        } else {
            $query.addClass('hide').text('');
        }

        if (askState.loading) {
            $ans.html('<div class="wiki-modal-ask-loading-box">'
                + askLoadingHtml($el.data('ask-loading-label') || 'Loading…')
                + '</div>');
            $note.addClass('hide');
            $regen.addClass('hide');
            $sources.addClass('hide').empty();
            return;
        }

        if (askState.answerHtml) {
            $ans.html(askState.answerHtml);
            $note.removeClass('hide').prop('disabled', false);
            $regen.removeClass('hide');
        } else if (askState.answer) {
            $ans.html($('<div/>').text(askState.answer).html().replace(/\n/g, '<br>'));
            $note.removeClass('hide').prop('disabled', false);
            $regen.removeClass('hide');
        } else {
            var hint = $el.data('ask-empty-hint-label') || '';
            $ans.html('<span class="wiki-reader-placeholder">' + escapeAttr(hint) + '</span>');
            $note.addClass('hide');
            $regen.addClass('hide');
        }

        renderAskSources($sources);
    }

    function submitAskRequest(payload, fromTicket, localKey) {
        var $el = root();
        var seq = ++askSeq;
        askState.fromTicket = !!fromTicket;
        askState.lastKey = localKey || '';
        askState.loading = true;
        askState.error = '';
        renderAskModal($openModal);

        post($el.data('ask-url'), payload).done(function (data) {
            if (seq !== askSeq) {
                return;
            }
            askState.loading = false;
            if (data && $.isArray(data.hits)) {
                $el.data('fingerprint', data.fingerprint || '');
                setHits(data.hits);
                if (data.search_query) {
                    $('#wiki-search-input').val(data.search_query);
                    if ($openModal && $openModal.length) {
                        $openModal.find('.wiki-search-input').val(data.search_query);
                    }
                }
            }
            if (!data || data.status !== 'success') {
                askState.error = (data && data.msg) || $el.data('ask-error-label') || 'Error';
                renderAskModal($openModal);
                return;
            }
            if (data.entry && typeof data.entry === 'object') {
                var saved = upsertAskEntry(data.entry);
                if (saved) {
                    applyAskEntry(saved, { fillInput: false });
                    return;
                }
            }
            askState.answer = String(data.answer || '');
            askState.answerHtml = String(data.answer_html || '');
            askState.sources = $.isArray(data.sources) ? data.sources : [];
            askState.searchQuery = String(data.search_query || '');
            askState.error = '';
            renderAskModal($openModal);
        }).fail(function (xhr, textStatus) {
            if (seq !== askSeq || textStatus === 'abort' || (xhr && xhr.statusText === 'abort')) {
                return;
            }
            askState.loading = false;
            askState.error = $el.data('ask-error-label') || 'Error';
            renderAskModal($openModal);
        });
    }

    function runAsk(explicitQuestion, options) {
        if (!askEnabled()) {
            return;
        }
        var raw = typeof explicitQuestion === 'string'
            ? explicitQuestion
            : ($('#wiki-ask-input').val() || '');
        var question = $.trim(raw);
        if (!question) {
            return;
        }
        var force = !!(options && options.force);
        var localKey = 'q:' + normalizeAskQuestion(question);
        askState.question = question;
        $('#wiki-ask-input').val(question);
        if (!force) {
            var cached = findAskHistoryByQuestion(question);
            if (askState.loading && (askState.lastKey === localKey || (cached && askState.lastKey === cached.key))) {
                return;
            }
            if (cached) {
                applyAskEntry(cached);
                return;
            }
        }
        submitAskRequest(force ? { question: question, force: 1 } : { question: question }, false, localKey);
    }

    function activeSidebarTab() {
        var $active = root().find('.wiki-sidebar-tabs > li.active').first();
        return $active.attr('data-wiki-tab') === 'ask' ? 'ask' : 'search';
    }

    function setSidebarTab(tab) {
        var $el = root();
        var active = (tab === 'ask' && askEnabled()) ? 'ask' : 'search';
        $el.find('.wiki-sidebar-tabs > li').each(function () {
            $(this).toggleClass('active', $(this).attr('data-wiki-tab') === active);
        });
        $el.find('.wiki-sidebar-pane-search').toggleClass('hide', active !== 'search');
        $el.find('.wiki-sidebar-pane-ask').toggleClass('hide', active !== 'ask');
        if (active === 'ask') {
            renderAskSidebar();
        }
    }

    function runAskFromTicket(options) {
        if (!askEnabled() || !askFromTicketEnabled()) {
            return;
        }
        var force = !!(options && options.force);
        var localKey = 'ticket:' + String(currentThreadId());
        if (!force) {
            var cached = findAskHistoryForTicket();
            if (askState.loading && (askState.lastKey === localKey || (cached && askState.lastKey === cached.key))) {
                return;
            }
            if (cached) {
                applyAskEntry(cached, { fillInput: false });
                return;
            }
        }
        submitAskRequest(force ? { from_ticket: 1, force: 1 } : { from_ticket: 1 }, true, localKey);
    }

    function ensureModal(onReady) {
        if ($openModal && $openModal.length && $openModal.is(':visible')) {
            syncModalLinks($openModal);
            if (typeof onReady === 'function') {
                onReady($openModal);
            }
            return;
        }
        if (typeof showModal !== 'function') {
            return;
        }
        var placeholder = root().data('select-label') || 'Select a result to read.';
        var searchTabLabel = root().data('ask-search-tab-label') || 'Search';
        var askTabLabel = root().data('ask-tab-label') || root().data('ask-label') || 'Ask';
        var askSubmitLabel = root().data('ask-submit-label') || 'Ask';
        var askFromTicketLabel = root().data('ask-from-ticket-label') || 'Ask from ticket';
        var askNoteLabel = root().data('ask-note-label') || 'Add answer as note';
        var askRegenerateLabel = root().data('ask-regenerate-label') || 'Regenerate';
        var askPlaceholder = root().data('ask-placeholder-label') || '';
        // Outer wrapper must stay: FreeScout showModal uses $(body).html() and drops the root node.
        var body = [
            '<div><div class="wiki-modal">',
            '  <ul class="nav nav-tabs wiki-modal-tabs' + (askEnabled() && !editorInsert.active ? '' : ' hide') + '">',
            '    <li class="active" data-wiki-tab="search"><a href="#" class="wiki-modal-tab-btn" data-wiki-tab="search"><i class="glyphicon glyphicon-search" aria-hidden="true"></i> <span>' + escapeAttr(searchTabLabel) + '</span></a></li>',
            '    <li data-wiki-tab="ask"><a href="#" class="wiki-modal-tab-btn" data-wiki-tab="ask"><i class="glyphicon glyphicon-question-sign" aria-hidden="true"></i> <span>' + escapeAttr(askTabLabel) + '</span></a></li>',
            '  </ul>',
            '  <div class="wiki-modal-pane wiki-modal-pane-search">',
            '    <div class="form-group">',
            '      <div class="wiki-search-wrap">',
            '        <input type="search" class="form-control wiki-search-input" placeholder="' + escapeAttr($('#wiki-search-input').attr('placeholder') || '') + '" autocomplete="off">',
            '        <i class="glyphicon glyphicon-search wiki-search-icon" aria-hidden="true"></i>',
            '      </div>',
            '    </div>',
            '    <div class="wiki-modal-grid">',
            '      <div class="wiki-modal-list">',
            '        <div class="wiki-modal-links wiki-links hide"></div>',
            '        <div class="wiki-status text-help small margin-bottom"></div>',
            '        <ul class="list-unstyled wiki-hit-list"></ul>',
            '        <button type="button" class="btn btn-link btn-sm wiki-load-more hide">' +
            '<i class="glyphicon glyphicon-chevron-down" aria-hidden="true"></i> ' +
            escapeAttr(root().data('more-label') || 'Load more') + '</button>',
            '      </div>',
            '      <div class="wiki-modal-reader">',
            '        <div class="wiki-reader">',
            '          <div class="wiki-reader-head">',
            '            <strong class="wiki-reader-title"></strong>',
            '            <div class="wiki-reader-actions wiki-reader-actions-normal">',
            '              <button type="button" class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-link hide" data-tip="' +
            escapeAttr(actionLabel('link')) + '" aria-label="' +
            escapeAttr(actionLabel('link')) + '"><i class="glyphicon glyphicon-link" aria-hidden="true"></i></button>',
            '              <button type="button" class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-note hide" data-tip="' +
            escapeAttr(actionLabel('note')) + '" aria-label="' +
            escapeAttr(actionLabel('note')) + '"><i class="glyphicon glyphicon-comment" aria-hidden="true"></i></button>',
            '              <button type="button" class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-share hide" data-tip="' +
            escapeAttr(shareLabel()) + '" aria-label="' +
            escapeAttr(shareLabel()) + '"><i class="glyphicon glyphicon-share-alt" aria-hidden="true"></i></button>',
            '              <a class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-open-outline hide" href="#" target="_blank" rel="noopener noreferrer" data-tip="' +
            escapeAttr(actionLabel('outline')) + '" aria-label="' +
            escapeAttr(actionLabel('outline')) + '"><i class="glyphicon glyphicon-new-window" aria-hidden="true"></i></a>',
            '            </div>',
            '            <div class="wiki-reader-actions wiki-reader-actions-insert hide">',
            '              <button type="button" class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-insert hide" data-tip="' +
            escapeAttr(insertLabel()) + '" aria-label="' +
            escapeAttr(insertLabel()) + '"><i class="glyphicon glyphicon-import" aria-hidden="true"></i></button>',
            '            </div>',
            '          </div>',
            '          <div class="wiki-reader-body"><span class="wiki-reader-placeholder">' + escapeAttr(placeholder) + '</span></div>',
            '          <div class="wiki-reader-error text-danger small hide"></div>',
            '        </div>',
            '      </div>',
            '    </div>',
            '  </div>',
            '  <div class="wiki-modal-pane wiki-modal-pane-ask hide">',
            '    <div class="wiki-modal-ask-form">',
            '      <textarea class="form-control wiki-modal-ask-input" rows="3" placeholder="' + escapeAttr(askPlaceholder) + '"></textarea>',
            '      <div class="wiki-modal-ask-actions">',
            '        <button type="button" class="btn btn-primary btn-sm wiki-modal-ask-submit"><i class="glyphicon glyphicon-question-sign" aria-hidden="true"></i> ' + escapeAttr(askSubmitLabel) + '</button>',
            '        <button type="button" class="btn btn-default btn-sm wiki-modal-ask-from-ticket' + (askFromTicketEnabled() ? '' : ' hide') + '">' + escapeAttr(askFromTicketLabel) + '</button>',
            '        <button type="button" class="btn btn-default btn-sm wiki-modal-ask-note hide">' + escapeAttr(askNoteLabel) + '</button>',
            '        <button type="button" class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-modal-ask-regenerate hide" data-tip="' + escapeAttr(askRegenerateLabel) + '" aria-label="' + escapeAttr(askRegenerateLabel) + '"><i class="glyphicon glyphicon-refresh" aria-hidden="true"></i></button>',
            '        <span class="wiki-modal-ask-query text-help small hide"></span>',
            '      </div>',
            '      <div class="wiki-modal-ask-status small hide" aria-live="polite"></div>',
            '    </div>',
            '    <div class="wiki-modal-ask-result">',
            '      <div class="wiki-modal-ask-answer wiki-reader-body"></div>',
            '      <div class="wiki-modal-ask-sources hide"></div>',
            '      <div class="wiki-ask-history wiki-modal-ask-history hide"></div>',
            '    </div>',
            '  </div>',
            '</div></div>'
        ].join('');

        showModal({
            title: root().find('.panel-heading strong').first().text() || 'Wiki',
            body: body,
            size: 'lg',
            class: 'wiki-modal-dialog',
            no_footer: true,
            on_show: function (modal) {
                $openModal = modal;
                modal.off('hidden.bs.modal.wikiInsert');
                modal.on('hidden.bs.modal.wikiInsert', function () {
                    $openModal = null;
                    shownModal = 0;
                    if (editorInsert.pendingHtml) {
                        pastePendingIntoEditor();
                    } else {
                        editorInsert.active = false;
                        editorInsert.textarea = null;
                    }
                });
                var q = $.trim($('#wiki-search-input').val() || '');
                modal.find('.wiki-search-input').val(q);
                shownModal = 0;
                applyModalInsertMode(modal);
                if (allHits.length) {
                    modal.find('.wiki-status').text(editorInsert.active
                        ? (root().data('editor-insert-hint') || '')
                        : '');
                    shownModal = renderList(modal.find('.wiki-hit-list'), modal.find('.wiki-load-more'), 0, MODAL_PAGE_SIZE, {
                        insertMode: editorInsert.active
                    });
                    updateMoreButton(modal.find('.wiki-load-more'), shownModal);
                } else {
                    modal.find('.wiki-status').text(
                        editorInsert.active
                            ? (root().data('editor-insert-hint') || root().data('empty-label') || '')
                            : (root().data('empty-label') || '')
                    );
                    updateMoreButton(modal.find('.wiki-load-more'), 0);
                }
                syncModalLinks(modal);
                if (typeof onReady === 'function') {
                    onReady(modal);
                }
            }
        });
    }

    function modalReader($modal) {
        $modal = $modal || $openModal;
        return {
            box: $modal.find('.wiki-reader'),
            title: $modal.find('.wiki-reader-title'),
            body: $modal.find('.wiki-reader-body'),
            error: $modal.find('.wiki-reader-error'),
            link: $modal.find('.wiki-reader-actions-normal .wiki-link'),
            note: $modal.find('.wiki-reader-actions-normal .wiki-note'),
            share: $modal.find('.wiki-reader-actions-normal .wiki-share'),
            outline: $modal.find('.wiki-reader-actions-normal .wiki-open-outline'),
            insert: $modal.find('.wiki-reader-actions-insert .wiki-insert')
        };
    }

    function hitFromAttrs(attrs) {
        var $hit = $('<li/>');
        Object.keys(attrs || {}).forEach(function (key) {
            $hit.attr('data-' + key, attrs[key]);
        });
        return $hit;
    }

    function parseWikiDocHref(href) {
        var m = String(href || '').match(/^#wiki-doc\/([^/]+)\/([0-9]+)\/(.+)$/);
        if (!m) {
            return null;
        }
        return {
            provider: decodeURIComponent(m[1]),
            team_id: parseInt(m[2], 10) || 0,
            document_id: decodeURIComponent(m[3])
        };
    }

    function wikiDocHref(provider, teamId, documentId) {
        return '#wiki-doc/'
            + encodeURIComponent(String(provider || 'outline')) + '/'
            + (parseInt(teamId, 10) || 0) + '/'
            + encodeURIComponent(String(documentId || ''));
    }

    function linkRowElement(link) {
        var $li = $('<li/>').attr('data-link-id', link.id);
        $li.append(
            $('<a href="#" class="wiki-read"/>')
                .attr('data-provider', link.provider || 'outline')
                .attr('data-document-id', link.document_id || '')
                .attr('data-team-id', link.team_id || 0)
                .text(link.title || link.document_id || '')
        );
        $li.append(
            $('<button type="button" class="btn btn-link btn-xs wiki-unlink"/>')
                .attr('title', root().data('unlink-label') || 'Unlink')
                .html('&times;')
        );
        return $li;
    }

    function ensureLinkList($box) {
        var $list = $box.find('.wiki-link-list');
        if ($list.length) {
            return $list;
        }
        $box.append(
            $('<p class="text-help text-uppercase small"/>').text(root().data('linked-label') || 'Linked')
        );
        $list = $('<ul class="list-unstyled wiki-link-list"/>').appendTo($box);
        return $list;
    }

    function collectSidebarLinks() {
        var links = [];
        $('#wiki-links .wiki-link-list li').each(function () {
            var $li = $(this);
            var $a = $li.find('a.wiki-read').first();
            links.push({
                id: $li.attr('data-link-id') || $li.data('link-id'),
                provider: $a.attr('data-provider') || 'outline',
                document_id: $a.attr('data-document-id') || '',
                team_id: $a.attr('data-team-id') || 0,
                title: $.trim($a.text())
            });
        });
        return links;
    }

    function syncModalLinks($modal) {
        $modal = $modal || $openModal;
        if (!$modal || !$modal.length) {
            return;
        }
        var $box = $modal.find('.wiki-modal-links');
        if (!$box.length) {
            return;
        }
        var links = collectSidebarLinks();
        $box.empty();
        if (!links.length) {
            $box.addClass('hide');
            return;
        }
        var $list = ensureLinkList($box);
        links.forEach(function (link) {
            $list.append(linkRowElement(link));
        });
        $box.removeClass('hide');
    }

    function addLinkEverywhere(link) {
        if (!link || !link.id) {
            return;
        }
        var $sidebarBox = $('#wiki-links');
        var $sidebarList = ensureLinkList($sidebarBox);
        if (!$sidebarList.find('[data-link-id="' + link.id + '"]').length) {
            $sidebarList.append(linkRowElement(link));
        }
        if ($openModal && $openModal.length) {
            var $modalBox = $openModal.find('.wiki-modal-links');
            var $modalList = ensureLinkList($modalBox);
            if (!$modalList.find('[data-link-id="' + link.id + '"]').length) {
                $modalList.append(linkRowElement(link));
            }
            $modalBox.removeClass('hide');
        }
    }

    function removeLinkEverywhere(linkId) {
        $('[data-link-id="' + linkId + '"]').remove();
        if (!$('#wiki-links .wiki-link-list li').length) {
            $('#wiki-links').empty();
        }
        if ($openModal && $openModal.length) {
            var $box = $openModal.find('.wiki-modal-links');
            if (!$box.find('.wiki-link-list li').length) {
                $box.empty().addClass('hide');
            }
        }
    }

    function buildWikiLinkHtml(doc) {
        var href = wikiDocHref(doc.provider, doc.team_id, doc.document_id);
        var title = doc.title || doc.document_id || href;
        return '<a href="' + escapeAttr(href) + '">'
            + escapeAttr(title)
            + '</a>&nbsp;';
    }

    function buildShareLinkHtml(url, title) {
        var href = String(url || '').trim();
        if (!/^https:\/\//i.test(href) || !sameWikiOrigin(href)) {
            return '';
        }
        var label = title || href;
        return '<a href="' + escapeAttr(href) + '">'
            + escapeAttr(label)
            + '</a>&nbsp;';
    }

    function pastePendingIntoEditor() {
        var html = editorInsert.pendingHtml;
        var textarea = editorInsert.textarea;
        editorInsert.pendingHtml = null;
        editorInsert.active = false;
        if (!html || !textarea) {
            editorInsert.textarea = null;
            return;
        }
        try {
            if ($(textarea).summernote) {
                try {
                    $(textarea).summernote('restoreRange');
                } catch (e) {
                    // ignore
                }
                $(textarea).summernote('focus');
                $(textarea).summernote('pasteHTML', html);
            } else {
                throw new Error('no summernote');
            }
        } catch (err) {
            var editable = textarea.parentNode
                ? textarea.parentNode.querySelector('.note-editable')
                : null;
            if (editable) {
                editable.focus();
                document.execCommand('insertHTML', false, html);
                editable.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
        editorInsert.textarea = null;
    }

    function openEditorWikiInsert(textarea, triggerEl) {
        editorInsert.active = true;
        editorInsert.forReply = !isNoteEditor(textarea || triggerEl);
        editorInsert.textarea = textarea || null;
        editorInsert.pendingHtml = null;
        if (textarea) {
            try {
                $(textarea).summernote('saveRange');
            } catch (err) {
                // ignore
            }
        }
        ensureModal(function (modal) {
            applyModalInsertMode(modal);
            var $list = modal.find('.wiki-hit-list').empty();
            shownModal = 0;
            if (allHits.length) {
                shownModal = renderList($list, modal.find('.wiki-load-more'), 0, MODAL_PAGE_SIZE, {
                    insertMode: true
                });
                updateMoreButton(modal.find('.wiki-load-more'), shownModal);
                modal.find('.wiki-status').text(root().data('editor-insert-hint') || '');
            } else {
                updateMoreButton(modal.find('.wiki-load-more'), 0);
                modal.find('.wiki-status').text(
                    root().data('editor-insert-hint') || root().data('empty-label') || ''
                );
            }
            syncModalLinks(modal);
            modal.find('.wiki-search-input').trigger('focus');
        });
    }

    function queueEditorInsertFrom($el) {
        if (!editorInsert.active) {
            return;
        }
        var doc = docAttrsFrom($el);
        if (!doc.document_id) {
            return;
        }
        if (editorInsert.forReply) {
            prepareCustomerShare(doc, { forEditor: true });
            return;
        }
        editorInsert.pendingHtml = buildWikiLinkHtml(doc);
        editorInsert.active = false;
        if ($openModal && $openModal.length) {
            $openModal.modal('hide');
        } else {
            pastePendingIntoEditor();
        }
    }

    function isNoteCompose() {
        // FreeScout toggles this class in showNoteForm/showReplyForm; more reliable than
        // is_note alone because .val() does not fire change and stored notes skip clicks.
        if ($('.conv-reply-block.conv-note-block').filter(':visible').length
            || $('.conv-reply-block.conv-note-block').not('.hidden').length) {
            return true;
        }
        var val;
        if (typeof window.isNote === 'function') {
            val = window.isNote();
        } else {
            val = $('.form-reply:first :input[name="is_note"]:first').val();
        }
        return !!val && String(val) !== '0';
    }

    function isNoteEditor(el) {
        if (el) {
            var $el = $(el);
            // Existing note edit form (.thread-editor-container.conv-note-block / .thread-type-note)
            // and new note compose (.conv-reply-block.conv-note-block).
            if ($el.closest('.conv-note-block, .thread-type-note').length) {
                return true;
            }
            var $replyBlock = $el.closest('.conv-reply-block');
            if ($replyBlock.length) {
                if ($replyBlock.hasClass('conv-note-block')) {
                    return true;
                }
                var $input = $replyBlock.find(':input[name="is_note"]:first');
                if ($input.length) {
                    var val = $input.val();
                    return !!val && String(val) !== '0';
                }
                return false;
            }
            var $threadEditor = $el.closest('.thread-editor-container');
            if ($threadEditor.length) {
                return $threadEditor.hasClass('conv-note-block');
            }
        }
        return isNoteCompose();
    }

    function syncEditorWikiButtons() {
        $('.wiki-editor-btn-group').removeClass('hide');
        var noteTip = root().data('editor-label') || 'Link wiki page';
        var replyTip = root().data('editor-reply-label') || 'Share wiki with customer';
        $('.wiki-editor-btn').each(function () {
            var tip = isNoteEditor(this) ? noteTip : replyTip;
            $(this).attr('data-tip', tip).attr('aria-label', tip);
        });
    }

    function watchEditorComposeMode() {
        var block = document.querySelector('.conv-reply-block');
        if (!block || !window.MutationObserver || block.getAttribute('data-wiki-mode-watch')) {
            return;
        }
        block.setAttribute('data-wiki-mode-watch', '1');
        new MutationObserver(function () {
            syncEditorWikiButtons();
        }).observe(block, { attributes: true, attributeFilter: ['class'] });
    }

    function injectEditorButtons() {
        if (!root().length) {
            return;
        }
        var label = root().data('editor-label') || 'Link wiki page';
        var toolbars = document.querySelectorAll('.note-toolbar');
        Array.prototype.forEach.call(toolbars, function (toolbar) {
            if (toolbar.closest && toolbar.closest('.wiki-draft-modal')) {
                return;
            }
            if (!toolbar.getAttribute('data-wiki-injected')) {
                toolbar.setAttribute('data-wiki-injected', '1');
                var noteEditor = toolbar.closest('.note-editor');
                var textarea = noteEditor ? noteEditor.previousElementSibling : null;
                var group = document.createElement('div');
                group.className = 'note-btn-group btn-group wiki-editor-btn-group';
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'note-btn btn btn-default btn-sm wiki-tip wiki-editor-btn';
                b.setAttribute('tabindex', '-1');
                b.setAttribute('data-tip', label);
                b.setAttribute('aria-label', label);
                b.innerHTML = '<i class="glyphicon glyphicon-book" aria-hidden="true"></i>';
                b.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                });
                b.addEventListener('click', function (e) {
                    e.preventDefault();
                    openEditorWikiInsert(textarea, b);
                });
                group.appendChild(b);
                if (toolbar.firstChild) {
                    toolbar.insertBefore(group, toolbar.firstChild);
                } else {
                    toolbar.appendChild(group);
                }
            }
        });
        syncEditorWikiButtons();
    }

    function prepareCustomerShare(doc, opts) {
        opts = opts || {};
        var $el = root();
        var payload = {
            provider: doc.provider || 'outline',
            document_id: doc.document_id || doc.id || '',
            team_id: doc.team_id || 0,
            mailbox_id: doc.mailbox_id || 0,
            title: doc.title || '',
            collection: doc.collection || '',
            place_type: 'document',
            create: 0
        };
        post($el.data('share-url'), payload).done(function (data) {
            if (!data || data.status !== 'success') {
                if (opts.forEditor) {
                    editorInsert.active = false;
                }
                showShareError((data && data.msg) || 'Error');
                return;
            }
            if (data.needs_create) {
                if (!data.can_create) {
                    if (opts.forEditor) {
                        editorInsert.active = false;
                    }
                    if (typeof showModal === 'function') {
                        showModal({
                            title: $el.data('share-label') || 'Share',
                            body: '<div><p class="text-danger">' +
                                escapeAttr($el.data('share-no-create-label') || 'Cannot create a new share.') +
                                '</p></div>',
                            size: 'md',
                            no_footer: true
                        });
                    }
                    return;
                }
                openShareWarning(doc, $.extend({}, opts, {
                    share_expiry: data.share_expiry !== false
                }));
                return;
            }
            finishCustomerShare(doc, data, opts);
        }).fail(function (xhr) {
            if (opts.forEditor) {
                editorInsert.active = false;
            }
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Error';
            showShareError(msg);
        });
    }

    function openShareWarning(doc, opts) {
        opts = opts || {};
        var $el = root();
        if (typeof showModal !== 'function') {
            return;
        }
        var shareExpiry = opts.share_expiry !== false;
        var warn = shareExpiry
            ? ($el.data('share-warning') ||
                'This article will be readable on the internet without login for the chosen number of days.')
            : ($el.data('share-warning-no-expiry') ||
                'This article will be readable on the internet without login. This provider cannot set an automatic expiry.');
        var daysLabel = $el.data('share-days-label') || 'Days';
        var confirmLabel = $el.data('share-confirm-label') || 'Create share';
        var body = [
            '<div class="wiki-share-warn">',
            '  <p>' + $('<div/>').text(warn).html() + '</p>'
        ];
        if (shareExpiry) {
            body.push(
                '  <div class="form-group">',
                '    <label>' + $('<div/>').text(daysLabel).html() + '</label>',
                '    <select class="form-control wiki-share-days">'
            );
            for (var d = 1; d <= 7; d++) {
                body.push('<option value="' + d + '"' + (d === 7 ? ' selected' : '') + '>' + d + '</option>');
            }
            body.push('</select></div>');
        }
        body.push(
            '  <p class="wiki-share-warn-status text-danger small hide"></p>',
            '  <button type="button" class="btn btn-primary wiki-share-confirm">' +
            $('<div/>').text(confirmLabel).html() + '</button>',
            '  <button type="button" class="btn btn-link wiki-share-cancel" data-dismiss="modal">' +
            $('<div/>').text($el.data('share-cancel-label') || 'Cancel').html() + '</button>',
            '</div>'
        );
        showModal({
            title: $el.data('share-label') || 'Share with customer',
            body: '<div>' + body.join('') + '</div>',
            size: 'md',
            no_footer: true,
            on_show: function (modal) {
                modal.on('click', '.wiki-share-confirm', function (e) {
                    e.preventDefault();
                    var $status = modal.find('.wiki-share-warn-status').addClass('hide').text('');
                    var payload = {
                        provider: doc.provider || 'outline',
                        document_id: doc.document_id || '',
                        team_id: doc.team_id || 0,
                        mailbox_id: doc.mailbox_id || 0,
                        title: doc.title || '',
                        collection: doc.collection || '',
                        place_type: 'document',
                        create: 1
                    };
                    if (shareExpiry) {
                        var days = parseInt(modal.find('.wiki-share-days').val(), 10) || 0;
                        if (days < 1 || days > 7) {
                            $status.removeClass('hide').text($el.data('share-days-error') || 'Choose 1 to 7 days.');
                            return;
                        }
                        payload.days = days;
                    }
                    var $btn = $(this).prop('disabled', true);
                    post($el.data('share-url'), payload).done(function (data) {
                        if (!data || data.status !== 'success' || !data.url) {
                            $status.removeClass('hide').text((data && data.msg) || 'Error');
                            $btn.prop('disabled', false);
                            return;
                        }
                        modal.modal('hide');
                        finishCustomerShare(doc, data, opts);
                    }).fail(function () {
                        $status.removeClass('hide').text('Error');
                        $btn.prop('disabled', false);
                    });
                });
            }
        });
    }

    function finishCustomerShare(doc, data, opts) {
        opts = opts || {};
        if (data.link) {
            addLinkEverywhere(data.link);
        }
        var html = buildShareLinkHtml(data.url, doc.title || data.document_id || data.url);
        if (!html) {
            showShareError('Error');
            return;
        }
        if (opts.forEditor && editorInsert.active) {
            editorInsert.pendingHtml = html;
            editorInsert.forReply = true;
            editorInsert.active = false;
            if ($openModal && $openModal.length) {
                $openModal.modal('hide');
            } else {
                pastePendingIntoEditor();
            }
            return;
        }
        if ($openModal && $openModal.length) {
            $openModal.one('hidden.bs.modal.wikiSharePaste', function () {
                pasteShareIntoReply(html);
            });
            $openModal.modal('hide');
            return;
        }
        pasteShareIntoReply(html);
    }

    function pasteShareIntoReply(html) {
        if (isNoteCompose() && $('.conv-reply:first').length) {
            $('.conv-reply:first').click();
        }
        var $body = $('#body');
        try {
            if ($body.length && $body.summernote) {
                $body.summernote('focus');
                $body.summernote('pasteHTML', html);
                return;
            }
        } catch (err) {
            // fall through
        }
        var editable = document.querySelector('.form-reply .note-editable');
        if (editable) {
            editable.focus();
            document.execCommand('insertHTML', false, html);
        }
    }

    function loadDocumentIntoModal($hit) {
        ensureModal(function (modal) {
            setModalTab(modal, 'search');
            var reader = modalReader(modal);
            var $el = root();
            var provider = $hit.attr('data-provider') || $hit.data('provider') || 'outline';
            var teamId = $hit.attr('data-team-id') || $hit.data('team-id') || 0;
            var mailboxId = $hit.attr('data-mailbox-id') || $hit.data('mailbox-id') || 0;
            var documentId = $hit.attr('data-document-id') || $hit.data('document-id') || '';
            var title = $hit.attr('data-title') || $hit.data('title') || documentId;
            var collection = $hit.attr('data-collection') || $hit.data('collection') || '';
            var url = $hit.attr('data-url') || $hit.data('url') || '';
            reader.box.removeClass('hide');
            reader.box
                .attr('data-provider', provider)
                .attr('data-document-id', documentId)
                .attr('data-team-id', teamId)
                .attr('data-mailbox-id', mailboxId)
                .attr('data-title', title)
                .attr('data-collection', collection)
                .attr('data-url', url);
            reader.title.text(title);
            reader.body.html('');
            reader.error.addClass('hide').text('');
            reader.link.addClass('hide');
            reader.note.addClass('hide');
            reader.outline.addClass('hide').attr('href', '#');
            if (reader.share && reader.share.length) {
                reader.share.addClass('hide');
            }
            if (reader.insert && reader.insert.length) {
                reader.insert.addClass('hide');
            }
            applyModalInsertMode(modal);
            modal.find('.wiki-status').text(editorInsert.active
                ? (root().data('editor-insert-hint') || '')
                : '');
            var seq = ++readSeq;
            if (activeReadXhr && activeReadXhr.readyState !== 4) {
                activeReadXhr.abort();
            }
            activeReadXhr = post($el.data('read-url'), {
                provider: provider,
                document_id: documentId,
                team_id: teamId,
                mailbox_id: mailboxId
            }).done(function (data) {
                if (seq !== readSeq) {
                    return;
                }
                if (!data || data.status !== 'success') {
                    reader.error.removeClass('hide').text((data && data.msg) || 'Error');
                    return;
                }
                var shownTitle = data.title || title;
                reader.title.text(shownTitle);
                reader.box.attr('data-title', shownTitle);
                if (data.id) {
                    reader.box.attr('data-document-id', data.id);
                }
                if (data.outline_url) {
                    reader.box.attr('data-url', data.outline_url);
                }
                reader.body.removeClass(function (i, cls) {
                    return (cls.match(/(^|\s)wiki-provider-\S+/g) || []).join(' ');
                });
                if (data.reader_class) {
                    reader.body.addClass(data.reader_class);
                }
                if (data.html) {
                    reader.body.html(data.html);
                    renderMermaid(reader.body);
                } else {
                    reader.body.text(data.text || '');
                }
                reader.body.data('provider', provider);
                reader.body.data('team-id', teamId);
                if (editorInsert.active) {
                    if (reader.insert && reader.insert.length) {
                        reader.insert.removeClass('hide');
                    }
                } else {
                    setTip(reader.link, actionLabel('link', provider));
                    setTip(reader.note, actionLabel('note', provider));
                    setTip(reader.outline, openInLabel(provider));
                    reader.link.removeClass('hide');
                    reader.note.removeClass('hide');
                    if (reader.share && reader.share.length) {
                        // Keep share icon-only (strip leftover label from older builds).
                        reader.share
                            .removeClass('wiki-icon-btn-labeled')
                            .addClass('wiki-tip')
                            .find('span')
                            .remove();
                        if (!reader.share.find('.glyphicon').length) {
                            reader.share.prepend(
                                $('<i class="glyphicon glyphicon-share-alt" aria-hidden="true"/>')
                            );
                        }
                        setTip(reader.share, shareLabel());
                        reader.share.removeClass('hide');
                    }
                    if (data.outline_url) {
                        reader.outline.removeClass('hide').attr('href', data.outline_url);
                    }
                }
            }).fail(function (xhr, textStatus) {
                if (seq !== readSeq || textStatus === 'abort' || (xhr && xhr.statusText === 'abort')) {
                    return;
                }
                reader.error.removeClass('hide').text('Error');
            });
        });
    }

    $(document).on('input', '#wiki-search-input, .wiki-modal .wiki-search-input', function () {
        var q = $.trim($(this).val());
        if ($(this).is('#wiki-search-input') && $openModal && $openModal.length) {
            $openModal.find('.wiki-search-input').val(q);
        }
        if ($(this).hasClass('wiki-search-input') && !$(this).is('#wiki-search-input')) {
            $('#wiki-search-input').val(q);
        }
        if (searchDebounceTimer) {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = null;
        }
        if (q === '') {
            runSearch('');
            return;
        }
        searchDebounceTimer = setTimeout(function () {
            searchDebounceTimer = null;
            runSearch(q);
        }, 250);
    });

    $(document).on('click', '#wiki-load-more', function (e) {
        e.preventDefault();
        showMoreSidebar();
    });

    $(document).on('click', '.wiki-modal .wiki-load-more', function (e) {
        e.preventDefault();
        showMoreModal();
    });

    $(document).on('click', '#wiki-expand', function (e) {
        e.preventDefault();
        var initialTab = activeSidebarTab();
        ensureModal(function (modal) {
            setModalTab(modal, initialTab);
        });
    });

    $(document).on('click', '.wiki-sidebar-tab-btn', function (e) {
        e.preventDefault();
        setSidebarTab($(this).attr('data-wiki-tab') || 'search');
    });

    $(document).on('click', '.wiki-hit', function (e) {
        if ($(e.target).closest('.wiki-hit-actions').length) {
            return;
        }
        e.preventDefault();
        loadDocumentIntoModal($(this));
    });

    $(document).on('click', '.wiki-insert', function (e) {
        e.preventDefault();
        e.stopPropagation();
        queueEditorInsertFrom($(this));
    });

    $(document).on('click', '.wiki-share', function (e) {
        e.preventDefault();
        e.stopPropagation();
        prepareCustomerShare(docAttrsFrom($(this)), { forEditor: false });
    });

    $(document).on('click', '.wiki-read', function (e) {
        e.preventDefault();
        var $a = $(this);
        var $li = $a.closest('li');
        // Linked entries store attrs on the <a>; hits store them on the <li>.
        loadDocumentIntoModal(hitFromAttrs({
            provider: $a.attr('data-provider') || $li.attr('data-provider') || 'outline',
            'document-id': $a.attr('data-document-id') || $li.attr('data-document-id') || '',
            'team-id': $a.attr('data-team-id') || $li.attr('data-team-id') || 0,
            title: $.trim($a.text()) || $li.attr('data-title') || '',
            collection: $li.attr('data-collection') || '',
            url: $li.attr('data-url') || ''
        }));
    });

    $(document).on('click', '.wiki-link', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var doc = docAttrsFrom($(this));
        if (!doc.document_id) {
            return;
        }
        var $el = root();
        post($el.data('link-url'), {
            provider: doc.provider,
            document_id: doc.document_id,
            title: doc.title,
            collection: doc.collection,
            url: doc.url,
            team_id: doc.team_id || 0,
            mailbox_id: doc.mailbox_id || 0
        }).done(function (data) {
            if (!data || data.status !== 'success' || !data.link) {
                return;
            }
            addLinkEverywhere(data.link);
        });
    });

    $(document).on('click', '.wiki-unlink', function (e) {
        e.preventDefault();
        var $li = $(this).closest('li');
        var linkId = $li.attr('data-link-id') || $li.data('link-id');
        var $el = root();
        post($el.data('unlink-url'), { link_id: linkId }).done(function () {
            removeLinkEverywhere(linkId);
        });
    });

    $(document).on('click', '.wiki-note', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var doc = docAttrsFrom($(this));
        if (!doc.document_id) {
            return;
        }
        var $el = root();
        post($el.data('note-url'), {
            title: doc.title,
            document_id: doc.document_id,
            provider: doc.provider || 'outline',
            team_id: doc.team_id || 0,
            mailbox_id: doc.mailbox_id || 0,
            url: doc.url || '',
            collection: doc.collection || ''
        }).done(function (data) {
            if (data && data.status === 'success') {
                window.location.reload();
            }
        });
    });

    $(document).on('click', '#wiki-ask-submit', function (e) {
        e.preventDefault();
        runAsk($('#wiki-ask-input').val() || '');
    });

    $(document).on('click', '#wiki-ask-from-ticket, .wiki-modal-ask-from-ticket', function (e) {
        e.preventDefault();
        runAskFromTicket();
    });

    $(document).on('click', '#wiki-ask-regenerate, .wiki-modal-ask-regenerate', function (e) {
        e.preventDefault();
        if (askState.fromTicket && askState.lastKey) {
            runAskFromTicket({ force: true });
            return;
        }
        runAsk($('#wiki-ask-input').val() || askState.question, { force: true });
    });

    $(document).on('click', '.wiki-ask-history-pick', function (e) {
        e.preventDefault();
        if (askState.loading) {
            return;
        }
        var entry = findAskHistoryByKey($(this).attr('data-ask-key') || '');
        if (entry) {
            applyAskEntry(entry);
        }
    });

    $(document).on('click', '.wiki-ask-history-remove', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (askState.loading) {
            return;
        }
        deleteAskHistoryEntry($(this).attr('data-ask-key') || '', $(this));
    });

    $(document).on('click', '#wiki-ask-open-last', function (e) {
        e.preventDefault();
        ensureModal(function (modal) {
            setModalTab(modal, 'ask');
        });
    });

    $(document).on('click', '.wiki-modal-tab-btn', function (e) {
        e.preventDefault();
        var tab = $(this).attr('data-wiki-tab') || 'search';
        setModalTab($openModal, tab);
    });

    $(document).on('click', '.wiki-modal-ask-submit', function (e) {
        e.preventDefault();
        var $modal = $(this).closest('.wiki-modal');
        runAsk($modal.find('.wiki-modal-ask-input').val() || '');
    });

    $(document).on('input', '#wiki-ask-input', function () {
        var val = $(this).val() || '';
        askState.question = $.trim(val);
        if ($openModal && $openModal.length) {
            $openModal.find('.wiki-modal-ask-input').val(val);
        }
    });

    $(document).on('input', '.wiki-modal-ask-input', function () {
        var val = $(this).val() || '';
        askState.question = $.trim(val);
        $('#wiki-ask-input').val(val);
    });

    $(document).on('keydown', '#wiki-ask-input, .wiki-modal-ask-input', function (e) {
        if (e.key !== 'Enter' && e.keyCode !== 13) {
            return;
        }
        if (e.shiftKey || e.altKey || e.isComposing || e.keyCode === 229) {
            return;
        }
        e.preventDefault();
        runAsk($(this).val() || '');
    });

    $(document).on('click', '.wiki-ask-source-open', function (e) {
        e.preventDefault();
        var $a = $(this);
        loadDocumentIntoModal(hitFromAttrs({
            provider: $a.attr('data-provider') || 'outline',
            'team-id': $a.attr('data-team-id') || 0,
            'mailbox-id': $a.attr('data-mailbox-id') || 0,
            'document-id': $a.attr('data-document-id') || '',
            title: $a.attr('data-title') || $.trim($a.text()) || '',
            collection: $a.attr('data-collection') || '',
            url: $a.attr('data-url') || '',
            'base-url': $a.attr('data-base-url') || ''
        }));
    });

    $(document).on('click', '.wiki-modal-ask-note, #wiki-ask-note', function (e) {
        e.preventDefault();
        if (!askState.answer) {
            return;
        }
        var $el = root();
        var $btn = $(this).prop('disabled', true);
        post($el.data('ask-note-url'), {
            answer: askState.answer,
            sources: askState.sources
        }).done(function (data) {
            if (data && data.status === 'success') {
                window.location.reload();
                return;
            }
            askState.error = (data && data.msg) || 'Error';
            if ($openModal && $openModal.length) {
                renderAskModal($openModal);
            } else {
                $('#wiki-ask-status').removeClass('hide').text(askState.error);
            }
            $btn.prop('disabled', false);
        }).fail(function () {
            askState.error = $el.data('ask-error-label') || 'Error';
            if ($openModal && $openModal.length) {
                renderAskModal($openModal);
            } else {
                $('#wiki-ask-status').removeClass('hide').text(askState.error);
            }
            $btn.prop('disabled', false);
        });
    });

    // Notes and any #wiki-doc/... links open the modal reader.
    $(document).on('click', 'a[href^="#wiki-doc/"]', function (e) {
        e.preventDefault();
        var parsed = parseWikiDocHref($(this).attr('href'));
        if (!parsed || !parsed.document_id) {
            return;
        }
        loadDocumentIntoModal(hitFromAttrs({
            provider: parsed.provider || 'outline',
            'team-id': parsed.team_id || 0,
            'document-id': parsed.document_id,
            title: $.trim($(this).text()) || parsed.document_id
        }));
    });

    function draftTeams() {
        var raw = root().data('drafts');
        if (typeof raw === 'string') {
            try {
                raw = JSON.parse(raw);
            } catch (err) {
                raw = [];
            }
        }
        return $.isArray(raw) ? raw : [];
    }

    function draftBlockLabel(reason) {
        var $el = root();
        if (reason === 'no_place') {
            return $el.data('draft-no-place-label') || 'Draft place is missing.';
        }
        if (reason === 'no_mode') {
            return $el.data('draft-no-mode-label') || 'Draft mode is not configured.';
        }
        if (reason === 'place_required') {
            return $el.data('draft-place-required-label') || 'Choose a place.';
        }
        return $el.data('draft-no-write-label') || 'No write access for drafts.';
    }

    function createDraft(teamId, placeType, placeId, $status, opts) {
        var $el = root();
        opts = opts || {};
        var payload = {
            team_id: teamId,
            mailbox_id: opts.mailboxId || opts.mailbox_id || 0,
            place_type: placeType || '',
            place_id: placeId || ''
        };
        if (typeof opts.title === 'string') {
            payload.title = opts.title;
        }
        if (typeof opts.text === 'string') {
            payload.text = opts.text;
        }
        if (typeof opts.publish !== 'undefined') {
            payload.publish = opts.publish ? 1 : 0;
        }
        return post($el.data('draft-url'), payload).done(function (data) {
            if (!data || data.status !== 'success' || !data.link) {
                if ($status && $status.length) {
                    $status.text((data && data.msg) || 'Error');
                }
                return;
            }
            addLinkEverywhere(data.link);
            if ($status && $status.length) {
                $status.text('');
            }
        }).fail(function () {
            if ($status && $status.length) {
                $status.text('Error');
            }
        });
    }

    function openDraftFlow() {
        var teams = draftTeams().filter(function (t) {
            return !!t.can_create;
        });
        if (!teams.length) {
            return;
        }
        if (typeof showModal !== 'function') {
            return;
        }

        function renderBody(step, state) {
            state = state || {};
            var $el = root();
            var html = ['<div class="wiki-draft-modal">'];
            if (step === 'team') {
                html.push('<p class="text-help">' + escapeAttr($el.data('draft-team-label') || 'Choose team') + '</p>');
                html.push('<ul class="list-unstyled wiki-draft-team-list">');
                teams.forEach(function (t) {
                    html.push(
                        '<li><button type="button" class="btn btn-default btn-block wiki-draft-pick-team" data-team-id="' +
                        escapeAttr(t.team_id) + '" data-mailbox-id="' + escapeAttr(t.mailbox_id || 0) +
                        '" data-mode="' + escapeAttr(t.mode || '') + '">' +
                        escapeAttr(t.team_name || ('#' + (t.mailbox_id ? 'm' + t.mailbox_id : t.team_id))) +
                        ' <span class="text-help">(' + escapeAttr(t.mode || '') + ')</span></button></li>'
                    );
                });
                html.push('</ul>');
            } else {
                var isFixed = state.mode === 'fixed';
                html.push('<div class="wiki-draft-step-place' + (isFixed ? ' hide' : '') + '">');
                html.push('<p class="text-help">' + escapeAttr($el.data('draft-place-label') || 'Choose place') + '</p>');
                html.push(
                    '<div class="wiki-draft-filter-wrap">' +
                    '<input type="search" class="form-control input-sm wiki-draft-filter" placeholder="' +
                    escapeAttr($('#wiki-search-input').attr('placeholder') || 'Filter…') +
                    '" autocomplete="off">' +
                    '</div>'
                );
                html.push('<div class="wiki-draft-place-status text-help small margin-bottom"></div>');
                html.push('<div class="wiki-draft-tree-wrap"><ul class="list-unstyled wiki-draft-place-list wiki-draft-tree"></ul></div>');
                html.push(
                    '<div class="wiki-draft-footer">' +
                    '<div class="wiki-draft-selected text-help small"></div>' +
                    '<button type="button" class="btn btn-primary wiki-draft-next" disabled>' +
                    escapeAttr($el.data('draft-next-label') || 'Next') +
                    ' &rarr;</button>' +
                    '</div>'
                );
                html.push('</div>');

                html.push('<div class="wiki-draft-step-editor' + (isFixed ? '' : ' hide') + '">');
                if (!isFixed) {
                    html.push(
                        '<div class="wiki-draft-editor-place-bar">' +
                        '<span class="wiki-draft-editor-place text-help small"></span>' +
                        '<button type="button" class="btn btn-link btn-xs wiki-draft-back">&larr; ' +
                        escapeAttr($el.data('draft-change-place-label') || 'Change place') +
                        '</button>' +
                        '</div>'
                    );
                }
                html.push(
                    '<div class="form-group">' +
                    '<label>' + escapeAttr($el.data('draft-title-label') || 'Title') + '</label>' +
                    '<input type="text" class="form-control wiki-draft-title-input" maxlength="255" autocomplete="off">' +
                    '</div>'
                );
                html.push(
                    '<div class="form-group wiki-draft-editor-group">' +
                    '<label>' + escapeAttr($el.data('draft-content-label') || 'Content') + '</label>' +
                    '<textarea class="form-control wiki-draft-text-input" rows="12"></textarea>' +
                    '</div>'
                );
                html.push('<p class="text-help small wiki-draft-publish-hint">' + escapeAttr($el.data('draft-publish-hint') || '') + '</p>');
                html.push('<div class="wiki-draft-status text-danger small margin-bottom"></div>');
                html.push(
                    '<div class="wiki-draft-editor-actions">' +
                    '<button type="button" class="btn btn-default wiki-draft-save" data-publish="0">' +
                    escapeAttr($el.data('draft-save-draft-label') || 'Save as draft') +
                    '</button>' +
                    '<button type="button" class="btn btn-primary wiki-draft-save" data-publish="1">' +
                    escapeAttr($el.data('draft-publish-label') || 'Publish') +
                    '</button>' +
                    '</div>'
                );
                html.push('</div>');

                html.push('<div class="wiki-draft-step-done hide">');
                html.push('<div class="alert alert-success wiki-draft-done-msg"></div>');
                html.push('<p class="wiki-draft-done-title"></p>');
                html.push(
                    '<div class="wiki-draft-editor-actions">' +
                    '<button type="button" class="btn btn-default" data-dismiss="modal">' +
                    escapeAttr($el.data('draft-close-label') || 'Close') +
                    '</button>' +
                    '<a href="#" class="btn btn-primary wiki-draft-open-link hide" target="_blank" rel="noopener noreferrer"></a>' +
                    '</div>'
                );
                html.push('</div>');
            }
            html.push('</div>');
            return '<div>' + html.join('') + '</div>';
        }

        function buildDraftTree(nodes) {
            var byId = {};
            var ordered = [];
            nodes.forEach(function (node) {
                if (!node || !node.id) {
                    return;
                }
                var item = {
                    id: String(node.id),
                    parent_id: node.parent_id ? String(node.parent_id) : null,
                    title: node.title ? String(node.title) : String(node.id),
                    type: node.type === 'document' ? 'document' : 'collection',
                    children: [],
                    parent: null
                };
                byId[item.id] = item;
                ordered.push(item);
            });
            var roots = [];
            ordered.forEach(function (item) {
                if (item.parent_id && byId[item.parent_id] && item.parent_id !== item.id) {
                    var parent = byId[item.parent_id];
                    item.parent = parent;
                    parent.children.push(item);
                } else {
                    roots.push(item);
                }
            });
            return { roots: roots, byId: byId };
        }

        function nodePath(item) {
            var parts = [];
            var seen = {};
            var cur = item;
            while (cur && !seen[cur.id]) {
                seen[cur.id] = true;
                parts.unshift(cur.title);
                cur = cur.parent;
            }
            return parts.join(' › ');
        }

        function setItemExpanded($li, expanded) {
            $li.toggleClass('is-expanded', !!expanded).toggleClass('is-collapsed', !expanded);
            var $toggle = $li.children('.wiki-tree-row').children('.wiki-tree-toggle');
            if ($toggle.length) {
                $toggle.attr('aria-expanded', expanded ? 'true' : 'false');
                $toggle.children('.glyphicon')
                    .toggleClass('glyphicon-chevron-down', !!expanded)
                    .toggleClass('glyphicon-chevron-right', !expanded);
            }
        }

        function renderTreeList(items, depth, teamId, visited) {
            var $ul = $('<ul/>').addClass(depth === 0 ? 'list-unstyled wiki-draft-place-list wiki-draft-tree' : 'list-unstyled wiki-tree-children');
            items.forEach(function (item) {
                if (visited[item.id]) {
                    return;
                }
                visited[item.id] = true;
                var hasChildren = item.children.length > 0;
                var expanded = depth === 0;
                var $li = $('<li/>')
                    .addClass('wiki-tree-item')
                    .addClass('wiki-tree-type-' + item.type)
                    .attr('data-node-id', item.id)
                    .data('default-expanded', expanded)
                    .data('user-expanded', expanded);

                var $row = $('<div/>').addClass('wiki-tree-row');
                if (hasChildren) {
                    $row.append(
                        $('<button type="button"/>')
                            .addClass('wiki-tree-toggle')
                            .attr('aria-expanded', expanded ? 'true' : 'false')
                            .append($('<span/>').addClass('glyphicon ' + (expanded ? 'glyphicon-chevron-down' : 'glyphicon-chevron-right')))
                    );
                } else {
                    $row.append($('<span/>').addClass('wiki-tree-spacer').attr('aria-hidden', 'true'));
                }

                var iconClass = item.type === 'collection' ? 'glyphicon-folder-open' : 'glyphicon-file';
                $row.append(
                    $('<button type="button"/>')
                        .addClass('wiki-tree-select wiki-draft-pick-place')
                        .attr('data-team-id', teamId)
                        .attr('data-place-type', item.type)
                        .attr('data-place-id', item.id)
                        .append($('<span/>').addClass('glyphicon ' + iconClass + ' wiki-tree-icon'))
                        .append($('<span/>').addClass('wiki-tree-title').text(item.title))
                );
                $li.append($row);

                if (hasChildren) {
                    $li.append(renderTreeList(item.children, depth + 1, teamId, visited));
                    setItemExpanded($li, expanded);
                }
                $ul.append($li);
            });
            return $ul;
        }

        function filterTree($rootList, query, byId) {
            var q = $.trim(query || '').toLowerCase();
            function visit($li) {
                var id = $li.attr('data-node-id');
                var item = byId[id];
                var selfMatch = !q || (item && item.title.toLowerCase().indexOf(q) !== -1);
                var anyChildMatch = false;
                $li.children('.wiki-tree-children').children('.wiki-tree-item').each(function () {
                    if (visit($(this))) {
                        anyChildMatch = true;
                    }
                });
                var visible = selfMatch || anyChildMatch;
                $li.toggleClass('hide', !visible);
                if ($li.children('.wiki-tree-children').length) {
                    if (!q) {
                        setItemExpanded($li, !!$li.data('user-expanded'));
                    } else if (anyChildMatch) {
                        setItemExpanded($li, true);
                    }
                }
                return visible;
            }
            $rootList.children('.wiki-tree-item').each(function () {
                visit($(this));
            });
        }

        function safeMarkdownHref(href) {
            var url = $.trim(String(href || ''));
            if (!url) {
                return '';
            }
            if (/^(https?:\/\/|mailto:)/i.test(url)) {
                return url.replace(/\(/g, '%28').replace(/\)/g, '%29').replace(/ /g, '%20');
            }
            return '';
        }

        function wrapInlineMarker(text, marker) {
            if (!text || !$.trim(text)) {
                return text;
            }
            var lead = (text.match(/^\s*/) || [''])[0];
            var trail = (text.match(/\s*$/) || [''])[0];
            var inner = text.slice(lead.length, text.length - trail.length);
            return lead + marker + inner + marker + trail;
        }

        function htmlToMarkdown(html, flavor) {
            flavor = String(flavor || 'gfm');
            var doc;
            try {
                doc = new DOMParser().parseFromString('<div>' + String(html || '') + '</div>', 'text/html');
            } catch (err) {
                return $.trim($('<div/>').html(html || '').text());
            }
            var container = doc.body && doc.body.firstElementChild ? doc.body.firstElementChild : doc.body;
            if (!container) {
                return '';
            }

            function childrenToMd(node, listDepth) {
                var out = '';
                for (var i = 0; i < node.childNodes.length; i++) {
                    out += nodeToMd(node.childNodes[i], listDepth);
                }
                return out;
            }

            function tableToMd(table) {
                var rows = [];
                $(table).find('tr').each(function () {
                    var cells = [];
                    $(this).children('th, td').each(function () {
                        var cellText = $.trim(childrenToMd(this, 0)).replace(/\n+/g, ' ').replace(/\|/g, '\\|');
                        cells.push(cellText);
                    });
                    if (cells.length) {
                        rows.push(cells);
                    }
                });
                if (!rows.length) {
                    return '';
                }
                var colCount = 0;
                rows.forEach(function (r) {
                    if (r.length > colCount) {
                        colCount = r.length;
                    }
                });
                var norm = rows.map(function (r) {
                    while (r.length < colCount) {
                        r.push('');
                    }
                    return '| ' + r.join(' | ') + ' |';
                });
                var sep = '| ' + new Array(colCount + 1).join('--- | ').replace(/\s*\|\s*$/, '') + ' |';
                return '\n\n' + norm[0] + '\n' + sep + (norm.length > 1 ? '\n' + norm.slice(1).join('\n') : '') + '\n\n';
            }

            function listToMd(listNode, ordered, listDepth) {
                var lines = [];
                var index = 1;
                var indent = new Array(listDepth + 1).join('  ');
                for (var i = 0; i < listNode.childNodes.length; i++) {
                    var child = listNode.childNodes[i];
                    if (child.nodeType !== 1 || child.tagName.toLowerCase() !== 'li') {
                        continue;
                    }
                    var prefix = ordered ? (index++ + '. ') : '- ';
                    var content = '';
                    var nested = '';
                    for (var j = 0; j < child.childNodes.length; j++) {
                        var sub = child.childNodes[j];
                        if (sub.nodeType === 1 && (sub.tagName.toLowerCase() === 'ul' || sub.tagName.toLowerCase() === 'ol')) {
                            nested += '\n' + listToMd(sub, sub.tagName.toLowerCase() === 'ol', listDepth + 1).replace(/^\n+|\n+$/g, '');
                        } else {
                            content += nodeToMd(sub, listDepth + 1);
                        }
                    }
                    content = $.trim(content).replace(/\n{2,}/g, '\n' + indent + '  ');
                    lines.push(indent + prefix + content + nested);
                }
                if (!lines.length) {
                    return '';
                }
                return (listDepth === 0 ? '\n\n' : '\n') + lines.join('\n') + (listDepth === 0 ? '\n\n' : '');
            }

            function nodeToMd(node, listDepth) {
                if (node.nodeType === 3) {
                    return String(node.nodeValue || '').replace(/\u00a0/g, ' ');
                }
                if (node.nodeType !== 1) {
                    return '';
                }
                var tag = node.tagName.toLowerCase();
                if (tag === 'script' || tag === 'style') {
                    return '';
                }
                if (tag === 'br') {
                    return '\n';
                }
                if (tag === 'hr') {
                    return '\n\n---\n\n';
                }
                if (/^h[1-6]$/.test(tag)) {
                    var level = parseInt(tag.charAt(1), 10);
                    var hashes = new Array(level + 1).join('#');
                    var hText = $.trim(childrenToMd(node, listDepth)).replace(/\n+/g, ' ');
                    return hText ? '\n\n' + hashes + ' ' + hText + '\n\n' : '';
                }
                if (tag === 'strong' || tag === 'b') {
                    return wrapInlineMarker(childrenToMd(node, listDepth), '**');
                }
                if (tag === 'em' || tag === 'i') {
                    return wrapInlineMarker(childrenToMd(node, listDepth), '*');
                }
                if (tag === 'del' || tag === 's' || tag === 'strike') {
                    return wrapInlineMarker(childrenToMd(node, listDepth), '~~');
                }
                if (tag === 'code') {
                    if (node.parentNode && node.parentNode.tagName && node.parentNode.tagName.toLowerCase() === 'pre') {
                        return String(node.textContent || '');
                    }
                    var codeVal = String(node.textContent || '').replace(/`/g, '\\`');
                    return codeVal ? '`' + codeVal + '`' : '';
                }
                if (tag === 'pre') {
                    var preVal = String(node.textContent || '').replace(/\u00a0/g, ' ').replace(/\n+$/, '');
                    return '\n\n```\n' + preVal + '\n```\n\n';
                }
                if (tag === 'blockquote') {
                    var bq = $.trim(childrenToMd(node, listDepth));
                    if (!bq) {
                        return '';
                    }
                    return '\n\n' + bq.split('\n').map(function (line) {
                        return line !== '' ? '> ' + line : '>';
                    }).join('\n') + '\n\n';
                }
                if (tag === 'a') {
                    var href = safeMarkdownHref(node.getAttribute('href'));
                    var label = $.trim(childrenToMd(node, listDepth)).replace(/\n+/g, ' ');
                    if (!href) {
                        return label;
                    }
                    return '[' + (label || href) + '](' + href + ')';
                }
                if (tag === 'ul') {
                    return listToMd(node, false, listDepth);
                }
                if (tag === 'ol') {
                    return listToMd(node, true, listDepth);
                }
                if (tag === 'table') {
                    return tableToMd(node);
                }
                if (tag === 'p' || tag === 'div') {
                    var block = childrenToMd(node, listDepth).replace(/^\n+|\n+$/g, '');
                    return block ? '\n\n' + block + '\n\n' : '';
                }
                return childrenToMd(node, listDepth);
            }

            var md = childrenToMd(container, 0);
            md = md.replace(/\r\n|\r/g, '\n');
            md = md.replace(/[ \t]+\n/g, '\n');
            md = md.replace(/\n{3,}/g, '\n\n');
            return $.trim(md);
        }

        function draftToolbarForSpec(spec) {
            var f = (spec && spec.features) || {};
            var styleTags = ['p'];
            if (f.headings !== false) {
                styleTags.push('h2', 'h3', 'h4');
            }
            if (f.blockquote !== false) {
                styleTags.push('blockquote');
            }
            if (f.code_block !== false) {
                styleTags.push('pre');
            }
            var fontBtns = ['bold', 'italic'];
            if (f.strikethrough !== false) {
                fontBtns.push('strikethrough');
            }
            fontBtns.push('clear');

            var insertBtns = [];
            if (f.links !== false) {
                insertBtns.push('link');
            }
            if (f.tables !== false) {
                insertBtns.push('table');
            }
            if (f.hr !== false) {
                insertBtns.push('hr');
            }

            var toolbar = [
                ['style', ['style']],
                ['font', fontBtns],
                ['para', ['ul', 'ol']]
            ];
            if (insertBtns.length) {
                toolbar.push(['insert', insertBtns]);
            }
            toolbar.push(['misc', ['undo', 'redo']]);
            return { toolbar: toolbar, styleTags: styleTags };
        }

        function initDraftEditor(modal) {
            var $textarea = modal.find('.wiki-draft-text-input');
            if (!$textarea.length || typeof $.fn.summernote !== 'function') {
                return;
            }
            if ($textarea.data('wiki-summernote-ready')) {
                return;
            }
            var spec = modal.data('draft-editor-spec') || { flavor: 'gfm', content_format: 'markdown', features: {} };
            var cfg = draftToolbarForSpec(spec);
            $textarea.data('wiki-summernote-ready', true);
            $textarea.summernote({
                dialogsInBody: true,
                disableResizeEditor: true,
                followingToolbar: false,
                disableDragAndDrop: true,
                toolbar: cfg.toolbar,
                styleTags: cfg.styleTags,
                callbacks: {
                    onInit: function () {
                        $textarea.siblings('.note-editor').find('.note-statusbar').remove();
                    }
                }
            });
            var pendingHtml = modal.data('draft-prefill-html');
            if (typeof pendingHtml === 'string' && pendingHtml !== '') {
                $textarea.summernote('code', pendingHtml);
            }
        }

        function destroyDraftEditor(modal) {
            var $textarea = modal.find('.wiki-draft-text-input');
            if ($textarea.length && $textarea.data('wiki-summernote-ready') && typeof $.fn.summernote === 'function') {
                try {
                    $textarea.summernote('destroy');
                } catch (err) {
                    // ignore teardown errors if modal was already detached
                }
                $textarea.removeData('wiki-summernote-ready');
            }
        }

        function readDraftContent(modal) {
            var $textarea = modal.find('.wiki-draft-text-input');
            var spec = modal.data('draft-editor-spec') || { flavor: 'gfm', content_format: 'markdown' };
            if ($textarea.length && $textarea.data('wiki-summernote-ready') && typeof $.fn.summernote === 'function') {
                var html = String($textarea.summernote('code') || '');
                if (spec.content_format === 'html') {
                    return html;
                }
                return htmlToMarkdown(html, spec.flavor || 'gfm');
            }
            return String($textarea.val() || '');
        }

        function applyPublishPolicy(modal, policy) {
            var p = policy === 'publish' || policy === 'draft' ? policy : 'choice';
            modal.data('draft-publish-policy', p);
            var $draftBtn = modal.find('.wiki-draft-save[data-publish="0"]');
            var $pubBtn = modal.find('.wiki-draft-save[data-publish="1"]');
            var $hint = modal.find('.wiki-draft-publish-hint');
            if (p === 'publish') {
                $draftBtn.addClass('hide');
                $pubBtn.removeClass('hide btn-default').addClass('btn-primary');
                $hint.addClass('hide');
            } else if (p === 'draft') {
                $pubBtn.addClass('hide');
                $draftBtn.removeClass('hide btn-default').addClass('btn-primary');
                $hint.removeClass('hide');
            } else {
                $draftBtn.removeClass('hide btn-primary').addClass('btn-default');
                $pubBtn.removeClass('hide btn-default').addClass('btn-primary');
                $hint.removeClass('hide');
            }
        }

        function fillDraftModal(modal, team) {
            var isFixed = (team.mode || '') === 'fixed';
            var $wrap = modal.find('.wiki-draft-tree-wrap').empty();
            var $placeStatus = modal.find('.wiki-draft-place-status').text('…');
            var $editorStatus = modal.find('.wiki-draft-status').text(isFixed ? '…' : '');
            var $next = modal.find('.wiki-draft-next').prop('disabled', true);
            modal.find('.wiki-draft-selected').text('');
            modal.data('draft-selected', null);
            modal.data('draft-tree-by-id', {});
            modal.data('draft-prefill-loaded', false);
            modal.find('.wiki-draft-save').prop('disabled', isFixed);

            post(root().data('draft-tree-url'), {
                team_id: team.team_id || 0,
                mailbox_id: team.mailbox_id || 0
            }).done(function (data) {
                if (!data || data.status !== 'success') {
                    var errMsg = (data && data.msg) || 'Error';
                    $placeStatus.text(errMsg);
                    $editorStatus.text(errMsg);
                    return;
                }
                applyPublishPolicy(modal, data.publish_policy || 'choice');
                modal.data('draft-editor-spec', data.editor_spec || { flavor: 'gfm', content_format: 'markdown', features: {} });
                var prefill = data.prefill || {};
                if (!modal.data('draft-prefill-loaded')) {
                    modal.find('.wiki-draft-title-input').val(prefill.title || '');
                    modal.find('.wiki-draft-text-input').val(prefill.text || '');
                    modal.data('draft-prefill-html', prefill.html || '');
                    var $ta = modal.find('.wiki-draft-text-input');
                    if ($ta.data('wiki-summernote-ready') && typeof $.fn.summernote === 'function' && prefill.html) {
                        $ta.summernote('code', prefill.html);
                    }
                    modal.data('draft-prefill-loaded', true);
                }
                if (isFixed) {
                    $editorStatus.text('');
                    modal.find('.wiki-draft-save').prop('disabled', false);
                    initDraftEditor(modal);
                    modal.find('.wiki-draft-title-input').focus();
                    return;
                }
                var nodes = data.nodes || [];
                if (!nodes.length) {
                    $placeStatus.text(draftBlockLabel('no_write'));
                    return;
                }
                $placeStatus.text('');
                var built = buildDraftTree(nodes);
                modal.data('draft-tree-by-id', built.byId);
                var $tree = renderTreeList(built.roots, 0, team.team_id, {});
                $wrap.append($tree);
                var currentFilter = modal.find('.wiki-draft-filter').val();
                if (currentFilter) {
                    filterTree($tree, currentFilter, built.byId);
                }
                $next.prop('disabled', true);
            }).fail(function () {
                $placeStatus.text('Error');
                $editorStatus.text('Error');
            });
        }

        function showEditorStep(modal) {
            var selected = modal.data('draft-selected');
            var byId = modal.data('draft-tree-by-id') || {};
            if (selected && selected.placeId) {
                var label = byId[selected.placeId] ? nodePath(byId[selected.placeId]) : selected.placeId;
                modal.find('.wiki-draft-editor-place').text(label);
            }
            modal.find('.wiki-draft-step-place').addClass('hide');
            modal.find('.wiki-draft-step-editor').removeClass('hide');
            modal.find('.wiki-draft-status').text('');
            modal.find('.wiki-draft-save').prop('disabled', false);
            initDraftEditor(modal);
            modal.find('.wiki-draft-title-input').focus();
        }

        function startForTeam(team) {
            var isFixed = (team.mode || '') === 'fixed';
            showModal({
                title: root().data('draft-label') || 'Create draft',
                body: renderBody('flow', { mode: isFixed ? 'fixed' : 'free', teamId: team.team_id }),
                size: 'lg',
                no_footer: true,
                on_show: function (modal) {
                    modal.addClass('wiki-draft-fullscreen-modal');
                    modal.one('hidden.bs.modal', function () {
                        destroyDraftEditor(modal);
                        modal.removeClass('wiki-draft-fullscreen-modal');
                    });
                    fillDraftModal(modal, team);
                    modal.on('input', '.wiki-draft-filter', function () {
                        var $tree = modal.find('.wiki-draft-tree');
                        if ($tree.length) {
                            filterTree($tree, $(this).val(), modal.data('draft-tree-by-id') || {});
                        }
                    });
                    modal.on('click', '.wiki-tree-toggle', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        var $li = $(this).closest('.wiki-tree-item');
                        var next = !$li.hasClass('is-expanded');
                        $li.data('user-expanded', next);
                        setItemExpanded($li, next);
                    });
                    modal.on('click', '.wiki-draft-pick-place', function (e) {
                        e.preventDefault();
                        var $btn = $(this);
                        var id = String($btn.attr('data-place-id') || '');
                        var type = String($btn.attr('data-place-type') || 'collection');
                        modal.find('.wiki-tree-row.is-selected').removeClass('is-selected');
                        $btn.closest('.wiki-tree-row').addClass('is-selected');
                        modal.data('draft-selected', {
                            teamId: team.team_id,
                            placeType: type,
                            placeId: id
                        });
                        var byId = modal.data('draft-tree-by-id') || {};
                        modal.find('.wiki-draft-selected').text(byId[id] ? nodePath(byId[id]) : $btn.text());
                        modal.find('.wiki-draft-next').prop('disabled', false);
                    });
                    modal.on('dblclick', '.wiki-draft-pick-place', function (e) {
                        e.preventDefault();
                        $(this).trigger('click');
                        showEditorStep(modal);
                    });
                    modal.on('click', '.wiki-draft-next', function (e) {
                        e.preventDefault();
                        var selected = modal.data('draft-selected');
                        if (!selected || !selected.placeId) {
                            return;
                        }
                        showEditorStep(modal);
                    });
                    modal.on('click', '.wiki-draft-back', function (e) {
                        e.preventDefault();
                        modal.find('.wiki-draft-step-editor').addClass('hide');
                        modal.find('.wiki-draft-step-place').removeClass('hide');
                    });
                    modal.on('click', '.wiki-draft-save', function (e) {
                        e.preventDefault();
                        var $el = root();
                        var title = $.trim(modal.find('.wiki-draft-title-input').val() || '');
                        var text = readDraftContent(modal);
                        var $status = modal.find('.wiki-draft-status');
                        if (!title) {
                            $status.text($el.data('draft-title-required-label') || 'Title required.');
                            modal.find('.wiki-draft-title-input').focus();
                            return;
                        }
                        var selected = modal.data('draft-selected') || {};
                        if (!isFixed && !selected.placeId) {
                            $status.text(draftBlockLabel('place_required'));
                            return;
                        }
                        var publish = String($(this).attr('data-publish')) === '1';
                        var $btns = modal.find('.wiki-draft-save').prop('disabled', true);
                        $status.text('');
                        createDraft(
                            team.team_id,
                            isFixed ? '' : selected.placeType,
                            isFixed ? '' : selected.placeId,
                            $status,
                            {
                                title: title,
                                text: text,
                                publish: publish,
                                mailboxId: team.mailbox_id || 0
                            }
                        ).always(function () {
                            $btns.prop('disabled', false);
                        }).done(function (data) {
                            if (!data || data.status !== 'success' || !data.link) {
                                return;
                            }
                            modal.find('.wiki-draft-step-editor').addClass('hide');
                            modal.find('.wiki-draft-step-done').removeClass('hide');
                            var effectivePublish = typeof data.publish === 'boolean' ? data.publish : publish;
                            modal.find('.wiki-draft-done-msg').text(
                                effectivePublish
                                    ? ($el.data('draft-published-label') || 'Article published and linked to this ticket.')
                                    : ($el.data('draft-created-label') || 'Draft created and linked to this ticket.')
                            );
                            modal.find('.wiki-draft-done-title').text(data.link.title || title);
                            var openUrl = absoluteOutlineUrl(data.link.url, data.link.document_id, data.link.base_url || '');
                            var $openLink = modal.find('.wiki-draft-open-link');
                            if (openUrl) {
                                $openLink
                                    .attr('href', openUrl)
                                    .text(openInLabel(data.link.provider))
                                    .removeClass('hide');
                            } else {
                                $openLink.addClass('hide').attr('href', '#');
                            }
                        });
                    });
                }
            });
        }

        if (teams.length === 1) {
            startForTeam(teams[0]);
            return;
        }

        showModal({
            title: root().data('draft-label') || 'Create draft',
            body: renderBody('team'),
            size: 'md',
            no_footer: true,
            on_show: function (modal) {
                modal.on('click', '.wiki-draft-pick-team', function (e) {
                    e.preventDefault();
                    var teamId = parseInt($(this).data('team-id'), 10) || 0;
                    var mailboxId = parseInt($(this).data('mailbox-id'), 10) || 0;
                    var team = null;
                    teams.forEach(function (t) {
                        if ((t.team_id || 0) === teamId && (t.mailbox_id || 0) === mailboxId) {
                            team = t;
                        }
                    });
                    modal.modal('hide');
                    if (team) {
                        setTimeout(function () {
                            startForTeam(team);
                        }, 200);
                    }
                });
            }
        });
    }

    $(document).on('click', '.wiki-draft-open', function (e) {
        e.preventDefault();
        openDraftFlow();
    });

    $(document).on('change', '#wiki-draft-mode', function () {
        var fixed = $(this).val() === 'fixed';
        $('.wiki-draft-place-fields').toggleClass('hide', !fixed);
    });

    $(document).on('click', '#wiki-test-connection', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var $result = $('#wiki-test-result');
        var url = $btn.data('test-url');
        if (!url) {
            return;
        }
        var $form = $('#wiki-team-form');
        var apiKey = $.trim($form.find('input[name="api_key"]').val() || '');
        var providerConfigId = $form.find('select[name="provider_config_id"]').val() || '';
        $btn.prop('disabled', true).text($btn.data('testing-label') || '…');
        $result.removeClass('hide text-success text-danger').text('');
        $.ajax({
            url: url,
            method: 'POST',
            dataType: 'json',
            data: {
                _token: token(),
                team_id: $btn.data('team-id') || 0,
                mailbox_id: $btn.data('mailbox-id') || 0,
                api_key: apiKey,
                provider_config_id: providerConfigId
            }
        }).done(function (data) {
            var ok = data && data.status === 'success';
            $result
                .removeClass('hide text-success text-danger')
                .addClass(ok ? 'text-success' : 'text-danger')
                .text((data && data.msg) ? data.msg : (ok ? 'OK' : 'Error'));
        }).fail(function (xhr) {
            var msg = 'Error';
            if (xhr.responseJSON && xhr.responseJSON.msg) {
                msg = xhr.responseJSON.msg;
            }
            $result.removeClass('hide text-success').addClass('text-danger').text(msg);
        }).always(function () {
            $btn.prop('disabled', false).text($btn.data('test-label') || 'Test connection');
        });
    });

    $(function () {
        var $el = root();
        if (!$el.length) {
            return;
        }
        $el.attr('data-more-label', $el.data('more-label') || $('#wiki-load-more').text() || 'Load more');
        $el.attr('data-select-label', $el.data('select-label') || '');
        setAskHistory(initialAskHistory());
        if (askHistory.length) {
            applyAskEntry(askHistory[0], { fillInput: false });
        }
        var initial = $el.data('hits');
        if ($.isArray(initial)) {
            setHits(initial);
        } else {
            shownSidebar = $('#wiki-hits .wiki-hit').length;
            updateMoreButton($('#wiki-load-more'), shownSidebar);
        }
        injectEditorButtons();
        watchEditorComposeMode();
        if (window.MutationObserver) {
            var obs = new MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    var added = mutations[i].addedNodes;
                    for (var j = 0; j < added.length; j++) {
                        var node = added[j];
                        if (node.nodeType !== 1) {
                            continue;
                        }
                        if ((node.matches && (node.matches('.note-toolbar, .note-editor')))
                            || (node.querySelector && node.querySelector('.note-toolbar:not([data-wiki-injected])'))) {
                            injectEditorButtons();
                            watchEditorComposeMode();
                            return;
                        }
                    }
                }
            });
            obs.observe(document.body, { childList: true, subtree: true });
        } else {
            var tries = 0;
            var poll = setInterval(function () {
                injectEditorButtons();
                watchEditorComposeMode();
                if (++tries > 120) {
                    clearInterval(poll);
                }
            }, 500);
        }
        $(document).on('click', '.conv-reply, .conv-add-note, .conv-switch-button', function () {
            setTimeout(syncEditorWikiButtons, 50);
        });
        $(document).on('change', '.form-reply :input[name="is_note"]', syncEditorWikiButtons);
        setTimeout(backgroundRefresh, 400);
    });
})(jQuery);
