<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('community_posts') && !Schema::hasColumn('community_posts', 'owner_token_hash')) {
            Schema::table('community_posts', function (Blueprint $table) {
                $table->string('owner_token_hash', 64)->nullable()->index()->after('ip_hash');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('community_posts') && Schema::hasColumn('community_posts', 'owner_token_hash')) {
            Schema::table('community_posts', function (Blueprint $table) {
                $table->dropColumn('owner_token_hash');
            });
        }
    }
};
