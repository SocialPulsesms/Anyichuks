<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('election_results') && !Schema::hasColumn('election_results', 'election_race')) {
            Schema::table('election_results', function (Blueprint $table) {
                $table->string('election_race', 32)->default('EBONYI_GOV')->after('id');
                $table->index(['election_race', 'is_verified', 'lga'], 'idx_er_race_ver_lga');
            });
        }

        if (Schema::hasTable('inec_official_results') && !Schema::hasColumn('inec_official_results', 'election_race')) {
            Schema::table('inec_official_results', function (Blueprint $table) {
                $table->string('election_race', 32)->default('EBONYI_GOV')->after('id');
                $table->index(['election_race', 'level', 'lga'], 'idx_inec_race_lvl_lga');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('election_results') && Schema::hasColumn('election_results', 'election_race')) {
            Schema::table('election_results', function (Blueprint $table) {
                $table->dropIndex('idx_er_race_ver_lga');
                $table->dropColumn('election_race');
            });
        }

        if (Schema::hasTable('inec_official_results') && Schema::hasColumn('inec_official_results', 'election_race')) {
            Schema::table('inec_official_results', function (Blueprint $table) {
                $table->dropIndex('idx_inec_race_lvl_lga');
                $table->dropColumn('election_race');
            });
        }
    }
};
