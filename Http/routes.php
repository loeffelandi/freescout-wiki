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

    Route::post('/wiki/groups', [
        'uses' => 'WikiTeamController@groups',
        'laroute' => true,
    ])->name('wiki.groups');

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
});
