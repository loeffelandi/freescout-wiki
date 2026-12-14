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
            .attr('data-title', hit.title || '')
            .attr('data-collection', hit.collection || '')
            .attr('data-url', hit.url || '');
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
            var outlineHref = absoluteOutlineUrl(hit.url || '', hit.id || '');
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
            title: $ctx.attr('data-title') || $ctx.data('title') || '',
            collection: $ctx.attr('data-collection') || $ctx.data('collection') || '',
            url: $ctx.attr('data-url') || $ctx.data('url') || ''
        };
    }

    function sameWikiOrigin(url) {
        var base = String(root().data('base-url') || '').replace(/\/+$/, '');
        try {
            var target = new URL(url);
            var origin = new URL(base);
            return target.protocol === 'https:' && origin.protocol === 'https:' && target.host === origin.host;
        } catch (err) {
            return false;
        }
    }

    function absoluteOutlineUrl(pathOrUrl, documentId) {
        pathOrUrl = String(pathOrUrl || '').trim();
        if (/^[a-z][a-z0-9+.-]*:/i.test(pathOrUrl)) {
            if (/^https:\/\//i.test(pathOrUrl) && sameWikiOrigin(pathOrUrl)) {
                return pathOrUrl;
            }
            pathOrUrl = '';
        }
        var base = String(root().data('base-url') || '').replace(/\/+$/, '');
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
        modal.find('.wiki-reader-actions-normal').toggleClass('hide', insert);
        modal.find('.wiki-reader-actions-insert').toggleClass('hide', !insert);
        if (insert) {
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
            if (data.fingerprint && data.fingerprint === String($el.data('fingerprint'))) {
                return;
            }
            $el.data('fingerprint', data.fingerprint || '');
            setHits(data.hits || []);
        });
    }

    function runSearch(q) {
        var $el = root();
        if (q === '') {
            $el.data('manual', 0);
            post($el.data('panel-url')).done(function (data) {
                if (!data || !data.allowed) {
                    return;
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
        post($el.data('search-url'), { q: q, persist: 0 }).done(function (data) {
            if (!data || !data.allowed) {
                return;
            }
            setHits(data.hits || []);
            if (!(data.hits || []).length) {
                $('#wiki-status').text($el.data('empty-label') || '');
            }
        });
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
        // Outer wrapper must stay: FreeScout showModal uses $(body).html() and drops the root node.
        var body = [
            '<div><div class="wiki-modal">',
            '  <div class="form-group">',
            '    <input type="search" class="form-control wiki-search-input" placeholder="' + escapeAttr($('#wiki-search-input').attr('placeholder') || '') + '" autocomplete="off">',
            '  </div>',
            '  <div class="wiki-modal-grid">',
            '    <div class="wiki-modal-list">',
            '      <div class="wiki-modal-links wiki-links hide"></div>',
            '      <div class="wiki-status text-help small margin-bottom"></div>',
            '      <ul class="list-unstyled wiki-hit-list"></ul>',
            '      <button type="button" class="btn btn-link btn-sm wiki-load-more hide">' +
            '<i class="glyphicon glyphicon-chevron-down" aria-hidden="true"></i> ' +
            escapeAttr(root().data('more-label') || 'Load more') + '</button>',
            '    </div>',
            '    <div class="wiki-modal-reader">',
            '      <div class="wiki-reader">',
            '        <div class="wiki-reader-head">',
            '          <strong class="wiki-reader-title"></strong>',
            '          <div class="wiki-reader-actions wiki-reader-actions-normal">',
            '            <button type="button" class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-link hide" data-tip="' +
            escapeAttr(actionLabel('link')) + '" aria-label="' +
            escapeAttr(actionLabel('link')) + '"><i class="glyphicon glyphicon-link" aria-hidden="true"></i></button>',
            '            <button type="button" class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-note hide" data-tip="' +
            escapeAttr(actionLabel('note')) + '" aria-label="' +
            escapeAttr(actionLabel('note')) + '"><i class="glyphicon glyphicon-comment" aria-hidden="true"></i></button>',
            '            <button type="button" class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-share hide" data-tip="' +
            escapeAttr(shareLabel()) + '" aria-label="' +
            escapeAttr(shareLabel()) + '"><i class="glyphicon glyphicon-share-alt" aria-hidden="true"></i></button>',
            '            <a class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-open-outline hide" href="#" target="_blank" rel="noopener noreferrer" data-tip="' +
            escapeAttr(actionLabel('outline')) + '" aria-label="' +
            escapeAttr(actionLabel('outline')) + '"><i class="glyphicon glyphicon-new-window" aria-hidden="true"></i></a>',
            '          </div>',
            '          <div class="wiki-reader-actions wiki-reader-actions-insert hide">',
            '            <button type="button" class="btn btn-default btn-sm wiki-icon-btn wiki-tip wiki-insert hide" data-tip="' +
            escapeAttr(insertLabel()) + '" aria-label="' +
            escapeAttr(insertLabel()) + '"><i class="glyphicon glyphicon-import" aria-hidden="true"></i></button>',
            '          </div>',
            '        </div>',
            '        <div class="wiki-reader-body"><span class="wiki-reader-placeholder">' + escapeAttr(placeholder) + '</span></div>',
            '        <div class="wiki-reader-error text-danger small hide"></div>',
            '      </div>',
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

    function injectEditorButtons() {
        if (!root().length) {
            return;
        }
        var label = root().data('editor-label') || 'Link wiki page';
        var toolbars = document.querySelectorAll('.note-toolbar');
        Array.prototype.forEach.call(toolbars, function (toolbar) {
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
                openShareWarning(doc, opts);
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
        var warn = $el.data('share-warning') ||
            'This article will be readable on the internet without login for the chosen number of days.';
        var daysLabel = $el.data('share-days-label') || 'Days';
        var confirmLabel = $el.data('share-confirm-label') || 'Create share';
        var body = [
            '<div class="wiki-share-warn">',
            '  <p>' + $('<div/>').text(warn).html() + '</p>',
            '  <div class="form-group">',
            '    <label>' + $('<div/>').text(daysLabel).html() + '</label>',
            '    <select class="form-control wiki-share-days">'
        ];
        for (var d = 1; d <= 7; d++) {
            body.push('<option value="' + d + '"' + (d === 7 ? ' selected' : '') + '>' + d + '</option>');
        }
        body.push(
            '</select></div>',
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
                    var days = parseInt(modal.find('.wiki-share-days').val(), 10) || 0;
                    var $status = modal.find('.wiki-share-warn-status').addClass('hide').text('');
                    if (days < 1 || days > 7) {
                        $status.removeClass('hide').text($el.data('share-days-error') || 'Choose 1 to 7 days.');
                        return;
                    }
                    var $btn = $(this).prop('disabled', true);
                    post($el.data('share-url'), {
                        provider: doc.provider || 'outline',
                        document_id: doc.document_id || '',
                        team_id: doc.team_id || 0,
                        title: doc.title || '',
                        collection: doc.collection || '',
                        place_type: 'document',
                        create: 1,
                        days: days
                    }).done(function (data) {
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
            var reader = modalReader(modal);
            var $el = root();
            var provider = $hit.attr('data-provider') || $hit.data('provider') || 'outline';
            var teamId = $hit.attr('data-team-id') || $hit.data('team-id') || 0;
            var documentId = $hit.attr('data-document-id') || $hit.data('document-id') || '';
            var title = $hit.attr('data-title') || $hit.data('title') || documentId;
            var collection = $hit.attr('data-collection') || $hit.data('collection') || '';
            var url = $hit.attr('data-url') || $hit.data('url') || '';
            reader.box.removeClass('hide');
            reader.box
                .attr('data-provider', provider)
                .attr('data-document-id', documentId)
                .attr('data-team-id', teamId)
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
            post($el.data('read-url'), {
                provider: provider,
                document_id: documentId,
                team_id: teamId
            }).done(function (data) {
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
            }).fail(function () {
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
        runSearch(q);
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
        ensureModal();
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
            url: doc.url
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
            url: doc.url || '',
            collection: doc.collection || ''
        }).done(function (data) {
            if (data && data.status === 'success') {
                window.location.reload();
            }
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

    function createDraft(teamId, placeType, placeId, $status) {
        var $el = root();
        return post($el.data('draft-url'), {
            team_id: teamId,
            place_type: placeType || '',
            place_id: placeId || ''
        }).done(function (data) {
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
            var html = ['<div class="wiki-draft-modal">'];
            if (step === 'team') {
                html.push('<p class="text-help">' + $('<div/>').text(root().data('draft-team-label') || 'Choose team').html() + '</p>');
                html.push('<ul class="list-unstyled wiki-draft-team-list">');
                teams.forEach(function (t) {
                    html.push(
                        '<li><button type="button" class="btn btn-default btn-block wiki-draft-pick-team" data-team-id="' +
                        escapeAttr(t.team_id) + '" data-mode="' + escapeAttr(t.mode || '') + '">' +
                        escapeAttr(t.team_name || ('#' + t.team_id)) +
                        ' <span class="text-help">(' + escapeAttr(t.mode || '') + ')</span></button></li>'
                    );
                });
                html.push('</ul>');
            } else if (step === 'place') {
                html.push('<p class="text-help">' + $('<div/>').text(root().data('draft-place-label') || 'Choose place').html() + '</p>');
                html.push('<div class="wiki-draft-status text-help small margin-bottom"></div>');
                html.push('<ul class="list-unstyled wiki-draft-place-list"></ul>');
            } else if (step === 'confirm') {
                html.push('<p>' + $('<div/>').text(root().data('draft-confirm-label') || 'Create draft here').html() + '</p>');
                html.push('<div class="wiki-draft-status text-help small margin-bottom"></div>');
                html.push(
                    '<button type="button" class="btn btn-primary wiki-draft-confirm" data-team-id="' +
                    state.teamId + '">' +
                    $('<div/>').text(root().data('draft-label') || 'Create draft').html() +
                    '</button>'
                );
            }
            html.push('</div>');
            return '<div>' + html.join('') + '</div>';
        }

        function fillPlaces(modal, teamId) {
            var $list = modal.find('.wiki-draft-place-list').empty();
            var $status = modal.find('.wiki-draft-status').text('…');
            post(root().data('draft-tree-url'), { team_id: teamId }).done(function (data) {
                if (!data || data.status !== 'success') {
                    $status.text((data && data.msg) || 'Error');
                    return;
                }
                var nodes = data.nodes || [];
                if (!nodes.length) {
                    $status.text(draftBlockLabel('no_write'));
                    return;
                }
                $status.text('');
                nodes.forEach(function (node) {
                    $list.append(
                        $('<li/>').append(
                            $('<button type="button"/>')
                                .addClass('btn btn-link btn-block text-left wiki-draft-pick-place')
                                .attr('data-team-id', teamId)
                                .attr('data-place-type', node.type || 'collection')
                                .attr('data-place-id', node.id || '')
                                .text((node.title || node.id) + (node.type === 'document' ? ' (doc)' : ''))
                        )
                    );
                });
            }).fail(function () {
                $status.text('Error');
            });
        }

        function startForTeam(team) {
            if ((team.mode || '') === 'fixed') {
                showModal({
                    title: root().data('draft-label') || 'Create draft',
                    body: renderBody('confirm', { teamId: team.team_id }),
                    size: 'md',
                    no_footer: true,
                    on_show: function (modal) {
                        modal.on('click', '.wiki-draft-confirm', function (e) {
                            e.preventDefault();
                            var $btn = $(this).prop('disabled', true);
                            createDraft(team.team_id, '', '', modal.find('.wiki-draft-status')).always(function () {
                                $btn.prop('disabled', false);
                            }).done(function (data) {
                                if (data && data.status === 'success') {
                                    modal.modal('hide');
                                }
                            });
                        });
                    }
                });
                return;
            }
            showModal({
                title: root().data('draft-label') || 'Create draft',
                body: renderBody('place'),
                size: 'md',
                no_footer: true,
                on_show: function (modal) {
                    fillPlaces(modal, team.team_id);
                    modal.on('click', '.wiki-draft-pick-place', function (e) {
                        e.preventDefault();
                        var $btn = $(this).prop('disabled', true);
                        createDraft(
                            $(this).data('team-id'),
                            $(this).data('place-type'),
                            $(this).data('place-id'),
                            modal.find('.wiki-draft-status')
                        ).always(function () {
                            $btn.prop('disabled', false);
                        }).done(function (data) {
                            if (data && data.status === 'success') {
                                modal.modal('hide');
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
                    var team = null;
                    teams.forEach(function (t) {
                        if (t.team_id === teamId) {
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
        var provider = $form.find('select[name="provider"]').val() || 'outline';
        $btn.prop('disabled', true).text($btn.data('testing-label') || '…');
        $result.removeClass('hide text-success text-danger').text('');
        $.ajax({
            url: url,
            method: 'POST',
            dataType: 'json',
            data: {
                _token: token(),
                team_id: $btn.data('team-id') || 0,
                api_key: apiKey,
                provider: provider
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
        var initial = $el.data('hits');
        if ($.isArray(initial)) {
            setHits(initial);
        } else {
            shownSidebar = $('#wiki-hits .wiki-hit').length;
            updateMoreButton($('#wiki-load-more'), shownSidebar);
        }
        injectEditorButtons();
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
                if (++tries > 120) {
                    clearInterval(poll);
                }
            }, 500);
        }
        $(document).on('click', '.conv-reply, .conv-add-note, .conv-switch-button', function () {
            setTimeout(syncEditorWikiButtons, 0);
        });
        $(document).on('change', '.form-reply :input[name="is_note"]', syncEditorWikiButtons);
        setTimeout(backgroundRefresh, 400);
    });
})(jQuery);
