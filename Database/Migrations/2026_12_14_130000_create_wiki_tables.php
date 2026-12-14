<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWikiTables extends Migration
{
    public function up()
    {
        Schema::create('wiki_links', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('conversation_id')->index();
            $table->string('provider', 32);
            $table->string('document_id', 64);
            $table->string('url', 512)->default('');
            $table->string('title', 255)->default('');
            $table->string('collection', 255)->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'provider', 'document_id'], 'wiki_links_unique');
        });

        Schema::create('wiki_search_cache', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('conversation_id')->index();
            $table->unsignedInteger('team_id')->index();
            $table->unsignedInteger('thread_id')->index();
            $table->string('query', 512)->default('');
            $table->mediumText('hits_json');
            $table->string('fingerprint', 64)->default('');
            $table->string('error', 255)->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'team_id', 'thread_id'], 'wiki_search_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('wiki_search_cache');
        Schema::dropIfExists('wiki_links');
    }
}
