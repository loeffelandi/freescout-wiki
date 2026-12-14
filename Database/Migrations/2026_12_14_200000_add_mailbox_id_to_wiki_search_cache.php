<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMailboxIdToWikiSearchCache extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('wiki_search_cache', 'mailbox_id')) {
            Schema::table('wiki_search_cache', function (Blueprint $table) {
                $table->unsignedInteger('mailbox_id')->default(0)->after('team_id');
                $table->index('mailbox_id');
            });
        }

        Schema::table('wiki_search_cache', function (Blueprint $table) {
            $table->dropUnique('wiki_search_unique');
        });

        Schema::table('wiki_search_cache', function (Blueprint $table) {
            $table->unique(
                ['conversation_id', 'team_id', 'mailbox_id', 'thread_id'],
                'wiki_search_unique'
            );
        });
    }

    public function down()
    {
        Schema::table('wiki_search_cache', function (Blueprint $table) {
            $table->dropUnique('wiki_search_unique');
        });

        if (Schema::hasColumn('wiki_search_cache', 'mailbox_id')) {
            Schema::table('wiki_search_cache', function (Blueprint $table) {
                $table->dropIndex(['mailbox_id']);
                $table->dropColumn('mailbox_id');
            });
        }

        Schema::table('wiki_search_cache', function (Blueprint $table) {
            $table->unique(
                ['conversation_id', 'team_id', 'thread_id'],
                'wiki_search_unique'
            );
        });
    }
}
