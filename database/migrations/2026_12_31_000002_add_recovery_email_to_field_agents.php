<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('field_agents')) {
            Schema::table('field_agents', function (Blueprint $table) {
                if (!Schema::hasColumn('field_agents', 'device_platform')) {
                    $table->string('device_platform', 16)->default('ANDROID')->after('role_title');
                }
                if (!Schema::hasColumn('field_agents', 'recovery_email')) {
                    $table->string('recovery_email', 160)->nullable()->after('device_platform');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('field_agents')) {
            Schema::table('field_agents', function (Blueprint $table) {
                foreach (['recovery_email', 'device_platform'] as $col) {
                    if (Schema::hasColumn('field_agents', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
