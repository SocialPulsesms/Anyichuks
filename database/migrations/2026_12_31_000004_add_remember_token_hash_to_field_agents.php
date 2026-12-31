<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('field_agents') && !Schema::hasColumn('field_agents', 'remember_token_hash')) {
            Schema::table('field_agents', function (Blueprint $table) {
                $table->string('remember_token_hash', 64)->nullable()->index()->after('api_token_hash');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('field_agents') && Schema::hasColumn('field_agents', 'remember_token_hash')) {
            Schema::table('field_agents', function (Blueprint $table) {
                $table->dropColumn('remember_token_hash');
            });
        }
    }
};
