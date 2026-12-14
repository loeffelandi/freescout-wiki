<?php

Route::group([
    'middleware' => ['web', 'auth', 'roles'],
    'prefix' => \Helper::getSubdirectory(),
    'namespace' => 'Modules\Wiki\Http\Controllers',
], function () {
    Route::get('/wiki/teams', [
        'uses' => 'WikiTeamController@index',
        'laroute' => false,
    ])->name('wiki.teams');

    Route::get('/wiki/teams/{id}', [
        'uses' => 'WikiTeamController@edit',
        'laroute' => false,
    ])->name('wiki.teams.edit')->where('id', '[0-9]+');

    Route::post('/wiki/teams/{id}', [
        'uses' => 'WikiTeamController@save',
        'laroute' => false,
    ])->name('wiki.teams.save')->where('id', '[0-9]+');

    Route::post('/wiki/test', [
        'uses' => 'WikiTeamController@test',
        'laroute' => true,
    ])->name('wiki.test');

    Route::post('/wiki/ai/models', [
        'uses' => 'WikiAiController@models',
        'laroute' => true,
    ])->name('wiki.ai.models');

    Route::post('/wiki/settings/provider-delete', [
        'uses' => 'WikiSettingsAjaxController@deleteProvider',
        'laroute' => true,
    ])->name('wiki.settings.provider_delete');

    Route::post('/wiki/settings/team-save', [
        'uses' => 'WikiSettingsAjaxController@saveTeam',
        'laroute' => true,
    ])->name('wiki.settings.team_save');

    Route::post('/wiki/settings/team-detach', [
        'uses' => 'WikiSettingsAjaxController@detachTeam',
        'laroute' => true,
    ])->name('wiki.settings.team_detach');

    Route::post('/wiki/settings/attachable-teams', [
        'uses' => 'WikiSettingsAjaxController@attachableTeams',
        'laroute' => true,
    ])->name('wiki.settings.attachable_teams');

    Route::post('/wiki/settings/mailbox-save', [
        'uses' => 'WikiSettingsAjaxController@saveMailbox',
        'laroute' => true,
    ])->name('wiki.settings.mailbox_save');

    Route::post('/wiki/settings/mailbox-detach', [
        'uses' => 'WikiSettingsAjaxController@detachMailbox',
        'laroute' => true,
    ])->name('wiki.settings.mailbox_detach');

    Route::post('/wiki/settings/attachable-mailboxes', [
        'uses' => 'WikiSettingsAjaxController@attachableMailboxes',
        'laroute' => true,
    ])->name('wiki.settings.attachable_mailboxes');

    Route::post('/wiki/ticket/panel', [
        'uses' => 'WikiTicketController@panel',
        'laroute' => true,
    ])->name('wiki.ticket.panel');

    Route::post('/wiki/ticket/search', [
        'uses' => 'WikiTicketController@search',
        'laroute' => true,
    ])->name('wiki.ticket.search');

    Route::post('/wiki/ticket/read', [
        'uses' => 'WikiTicketController@read',
        'laroute' => true,
    ])->name('wiki.ticket.read');

    Route::post('/wiki/ticket/link', [
        'uses' => 'WikiTicketController@link',
        'laroute' => true,
    ])->name('wiki.ticket.link');

    Route::post('/wiki/ticket/unlink', [
        'uses' => 'WikiTicketController@unlink',
        'laroute' => true,
    ])->name('wiki.ticket.unlink');

    Route::post('/wiki/ticket/note', [
        'uses' => 'WikiTicketController@note',
        'laroute' => true,
    ])->name('wiki.ticket.note');

    Route::post('/wiki/ticket/draft-tree', [
        'uses' => 'WikiTicketController@draftTree',
        'laroute' => true,
    ])->name('wiki.ticket.draft_tree');

    Route::post('/wiki/ticket/draft', [
        'uses' => 'WikiTicketController@draftCreate',
        'laroute' => true,
    ])->name('wiki.ticket.draft');

    Route::post('/wiki/ticket/share', [
        'uses' => 'WikiTicketController@share',
        'laroute' => true,
    ])->name('wiki.ticket.share');

    Route::post('/wiki/ticket/ask', [
        'uses' => 'WikiTicketController@ask',
        'laroute' => true,
    ])->name('wiki.ticket.ask');

    Route::post('/wiki/ticket/ask-history/delete', [
        'uses' => 'WikiTicketController@askHistoryDelete',
        'laroute' => true,
    ])->name('wiki.ticket.ask_history_delete');

    Route::post('/wiki/ticket/ask-note', [
        'uses' => 'WikiTicketController@askNote',
        'laroute' => true,
    ])->name('wiki.ticket.ask_note');
});
