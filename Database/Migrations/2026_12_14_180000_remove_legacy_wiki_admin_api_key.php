<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RemoveLegacyWikiAdminApiKey extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('options')) {
            return;
        }

        DB::table('options')->where('name', 'wiki.admin_api_key')->delete();
    }

    public function down()
    {
        // The legacy admin key is not restored.
    }
}
