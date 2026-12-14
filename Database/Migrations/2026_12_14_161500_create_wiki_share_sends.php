<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWikiShareSends extends Migration
{
    public function up()
    {
        Schema::create('wiki_share_sends', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('conversation_id')->index();
            $table->string('provider', 32);
            $table->string('document_id', 64);
            $table->string('url', 512);
            $table->string('title', 255)->default('');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'provider', 'document_id'], 'wiki_share_sends_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('wiki_share_sends');
    }
}
