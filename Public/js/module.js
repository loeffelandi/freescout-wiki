/* global jQuery */
(function ($) {
    function root() {
        return $('#wiki-sidebar');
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

    function renderHits(hits) {
        var $list = $('#wiki-hits').empty();
        if (!hits || !hits.length) {
            $('#wiki-status').text(root().data('empty-label') || '');
            return;
        }
        $('#wiki-status').text('');
        hits.forEach(function (hit) {
            var $li = $('<li class="wiki-hit"/>')
                .attr('data-provider', hit.provider || '')
                .attr('data-document-id', hit.id || '')
                .attr('data-team-id', hit.team_id || 0)
                .attr('data-title', hit.title || '')
                .attr('data-collection', hit.collection || '')
                .attr('data-url', hit.url || '');
            $li.append($('<a href="#" class="wiki-read"/>').text(hit.title || hit.id));
            if (hit.collection) {
                $li.append($('<div class="text-help small"/>').text(hit.collection));
            }
            if (hit.snippet) {
                $li.append($('<div class="small"/>').text(String(hit.snippet).replace(/<[^>]+>/g, '').slice(0, 140)));
            }
            var $actions = $('<div class="wiki-hit-actions"/>');
            $actions.append($('<button type="button" class="btn btn-default btn-xs wiki-link"/>').text(root().data('link-label')));
            $actions.append($('<button type="button" class="btn btn-default btn-xs wiki-note"/>').text(root().data('note-label')));
            $li.append($actions);
            $list.append($li);
        });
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
            renderHits(data.hits || []);
        });
    }

    $(document).on('input', '#wiki-search-input', function () {
        var q = $.trim($(this).val());
        var $el = root();
        if (q === '') {
            $el.data('manual', 0);
            post($el.data('panel-url')).done(function (data) {
                if (!data || !data.allowed) {
                    return;
                }
                $el.data('fingerprint', data.fingerprint || '');
                renderHits(data.hits || []);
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
            renderHits(data.hits || []);
            if (!(data.hits || []).length) {
                $('#wiki-status').text($el.data('empty-label') || '');
            }
        });
    });

    $(document).on('click', '.wiki-read', function (e) {
        e.preventDefault();
        var $hit = $(this).closest('li');
        var $el = root();
        $('#wiki-reader').removeClass('hide');
        $('#wiki-reader-title').text($hit.data('title') || $hit.data('document-id'));
        $('#wiki-reader-body').text('');
        $('#wiki-reader-error').addClass('hide').text('');
        post($el.data('read-url'), {
            provider: $hit.data('provider'),
            document_id: $hit.data('document-id'),
            team_id: $hit.data('team-id')
        }).done(function (data) {
            if (!data || data.status !== 'success') {
                $('#wiki-reader-error').removeClass('hide').text((data && data.msg) || 'Error');
                return;
            }
            $('#wiki-reader-title').text(data.title || '');
            $('#wiki-reader-body').text(data.text || '');
        }).fail(function () {
            $('#wiki-reader-error').removeClass('hide').text('Error');
        });
    });

    $(document).on('click', '#wiki-reader-close', function (e) {
        e.preventDefault();
        $('#wiki-reader').addClass('hide');
    });

    $(document).on('click', '.wiki-link', function (e) {
        e.preventDefault();
        var $hit = $(this).closest('.wiki-hit');
        var $el = root();
        post($el.data('link-url'), {
            provider: $hit.data('provider'),
            document_id: $hit.data('document-id'),
            title: $hit.data('title'),
            collection: $hit.data('collection'),
            url: $hit.data('url')
        }).done(function (data) {
            if (!data || data.status !== 'success' || !data.link) {
                return;
            }
            var $list = $('#wiki-links .wiki-link-list');
            if (!$list.length) {
                $('#wiki-links').append($('<p class="text-help text-uppercase small"/>').text($el.data('linked-label')));
                $list = $('<ul class="list-unstyled wiki-link-list"/>').appendTo('#wiki-links');
            }
            if ($list.find('[data-link-id="' + data.link.id + '"]').length) {
                return;
            }
            var $li = $('<li/>').attr('data-link-id', data.link.id);
            $li.append(
                $('<a href="#" class="wiki-read"/>')
                    .attr('data-provider', data.link.provider)
                    .attr('data-document-id', data.link.document_id)
                    .attr('data-team-id', 0)
                    .text(data.link.title || data.link.document_id)
            );
            $li.append($('<button type="button" class="btn btn-link btn-xs wiki-unlink" title="Unlink">&times;</button>'));
            $list.append($li);
        });
    });

    $(document).on('click', '.wiki-unlink', function (e) {
        e.preventDefault();
        var $li = $(this).closest('li');
        var $el = root();
        post($el.data('unlink-url'), { link_id: $li.data('link-id') }).done(function () {
            $li.remove();
        });
    });

    $(document).on('click', '.wiki-note', function (e) {
        e.preventDefault();
        var $hit = $(this).closest('.wiki-hit');
        var $el = root();
        post($el.data('note-url'), { title: $hit.data('title') }).done(function (data) {
            if (data && data.status === 'success') {
                window.location.reload();
            }
        });
    });

    $(function () {
        var $el = root();
        if (!$el.length) {
            return;
        }
        setTimeout(backgroundRefresh, 400);
    });
})(jQuery);
