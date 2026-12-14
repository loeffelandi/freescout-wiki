<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWikiAskCache extends Migration
{
    public function up()
    {
        Schema::create('wiki_ask_cache', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('conversation_id')->index();
            $table->string('scope_hash', 64);
            $table->string('request_hash', 64);
            $table->boolean('from_ticket')->default(false);
            $table->unsignedInteger('thread_id')->default(0);
            $table->text('question');
            $table->string('search_query', 512)->default('');
            $table->mediumText('answer');
            $table->mediumText('answer_html');
            $table->mediumText('sources_json');
            $table->timestamps();
            $table->unique(['conversation_id', 'scope_hash', 'request_hash'], 'wiki_ask_cache_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('wiki_ask_cache');
    }
}
