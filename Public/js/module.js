/* global jQuery, showModal */
(function ($) {
    var PAGE_SIZE = 3;
    var MODAL_PAGE_SIZE = 10;
    var allHits = [];
    var shownSidebar = 0;
    var shownModal = 0;
    var $openModal = null;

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

    function isUuid(value) {
        return /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(String(value || ''));
    }

    function collectionLabel(value) {
        if (!value || isUuid(value)) {
            return '';
        }
        return String(value);
    }

    function hitElement(hit) {
        var $li = $('<li class="wiki-hit"/>')
            .attr('data-provider', hit.provider || '')
            .attr('data-document-id', hit.id || '')
            .attr('data-team-id', hit.team_id || 0)
            .attr('data-title', hit.title || '')
            .attr('data-collection', hit.collection || '')
            .attr('data-url', hit.url || '');
        $li.append($('<a href="#" class="wiki-read"/>').text(hit.title || hit.id));
        var collection = collectionLabel(hit.collection);
        if (collection) {
            $li.append($('<div class="text-help small"/>').text(collection));
        }
        if (hit.snippet) {
            $li.append($('<div class="small"/>').text(String(hit.snippet).replace(/<[^>]+>/g, '').slice(0, 140)));
        }
        var $actions = $('<div class="wiki-hit-actions"/>');
        $actions.append($('<button type="button" class="btn btn-default btn-xs wiki-link"/>').text(root().data('link-label')));
        $actions.append($('<button type="button" class="btn btn-default btn-xs wiki-note"/>').text(root().data('note-label')));
        $li.append($actions);
        return $li;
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

    function renderList($list, $moreBtn, start, pageSize) {
        var next = allHits.slice(start, start + pageSize);
        next.forEach(function (hit) {
            $list.append(hitElement(hit));
        });
        return start + next.length;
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
            $openModal.find('.wiki-status').text('');
            shownModal = renderList($modalList, $openModal.find('.wiki-load-more'), 0, MODAL_PAGE_SIZE);
            updateMoreButton($openModal.find('.wiki-load-more'), shownModal);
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
            MODAL_PAGE_SIZE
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

    function openModal() {
        if (typeof showModal !== 'function') {
            return;
        }
        var placeholder = root().data('select-label') || 'Select a result to read.';
        var body = [
            '<div class="wiki-modal">',
            '  <div class="form-group">',
            '    <input type="search" class="form-control wiki-search-input" placeholder="' + $('<div/>').text($('#wiki-search-input').attr('placeholder') || '').html() + '" autocomplete="off">',
            '  </div>',
            '  <div class="wiki-modal-grid">',
            '    <div class="wiki-modal-list">',
            '      <div class="wiki-status text-help small margin-bottom"></div>',
            '      <ul class="list-unstyled wiki-hit-list"></ul>',
            '      <button type="button" class="btn btn-link btn-sm wiki-load-more hide">' + $('<div/>').text(root().data('more-label') || 'Load more').html() + '</button>',
            '    </div>',
            '    <div class="wiki-modal-reader">',
            '      <div class="wiki-reader">',
            '        <div class="wiki-reader-head">',
            '          <strong class="wiki-reader-title"></strong>',
            '        </div>',
            '        <div class="wiki-reader-body"><span class="wiki-reader-placeholder">' + $('<div/>').text(placeholder).html() + '</span></div>',
            '        <div class="wiki-reader-error text-danger small hide"></div>',
            '      </div>',
            '    </div>',
            '  </div>',
            '</div>'
        ].join('');

        showModal({
            title: root().find('.panel-heading strong').first().text() || 'Wiki',
            body: body,
            size: 'lg',
            class: 'wiki-modal-dialog',
            no_footer: true,
            on_show: function (modal) {
                $openModal = modal;
                modal.on('hidden.bs.modal', function () {
                    $openModal = null;
                    shownModal = 0;
                });
                var q = $.trim($('#wiki-search-input').val() || '');
                modal.find('.wiki-search-input').val(q);
                shownModal = 0;
                if (allHits.length) {
                    modal.find('.wiki-status').text('');
                    shownModal = renderList(modal.find('.wiki-hit-list'), modal.find('.wiki-load-more'), 0, MODAL_PAGE_SIZE);
                    updateMoreButton(modal.find('.wiki-load-more'), shownModal);
                } else {
                    modal.find('.wiki-status').text(root().data('empty-label') || '');
                    updateMoreButton(modal.find('.wiki-load-more'), 0);
                }
            }
        });
    }

    function readerContext($from) {
        var $modal = $from.closest('.modal');
        if ($modal.length && $modal.find('.wiki-modal').length) {
            return {
                box: $modal.find('.wiki-reader'),
                title: $modal.find('.wiki-reader-title'),
                body: $modal.find('.wiki-reader-body'),
                error: $modal.find('.wiki-reader-error')
            };
        }
        return {
            box: $('#wiki-reader'),
            title: $('#wiki-reader-title'),
            body: $('#wiki-reader-body'),
            error: $('#wiki-reader-error')
        };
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
        openModal();
    });

    $(document).on('click', '.wiki-read', function (e) {
        e.preventDefault();
        var $hit = $(this).closest('li');
        var $el = root();
        var reader = readerContext($(this));
        reader.box.removeClass('hide');
        reader.title.text($hit.data('title') || $hit.data('document-id'));
        reader.body.text('');
        reader.error.addClass('hide').text('');
        post($el.data('read-url'), {
            provider: $hit.data('provider'),
            document_id: $hit.data('document-id'),
            team_id: $hit.data('team-id')
        }).done(function (data) {
            if (!data || data.status !== 'success') {
                reader.error.removeClass('hide').text((data && data.msg) || 'Error');
                return;
            }
            reader.title.text(data.title || '');
            reader.body.text(data.text || '');
        }).fail(function () {
            reader.error.removeClass('hide').text('Error');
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
        setTimeout(backgroundRefresh, 400);
    });
})(jQuery);
