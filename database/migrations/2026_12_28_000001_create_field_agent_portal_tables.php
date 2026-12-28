<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('field_agents')) {
            Schema::create('field_agents', function (Blueprint $table) {
                $table->id();
                $table->string('agent_code', 40)->unique();
                $table->string('name', 120);
                $table->string('phone', 40);
                $table->string('phone_normalized', 32)->unique();
                $table->string('pin_hash', 255);
                $table->string('allowed_races', 32)->default('BOTH'); // BOTH | OHANIVO_REPS | EBONYI_GOV
                $table->string('assigned_lga', 80)->nullable();
                $table->string('assigned_ward', 120)->nullable();
                $table->string('assigned_polling_unit', 160)->nullable();
                $table->string('role_title', 80)->default('Polling Unit Agent');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamp('last_login_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('agent_field_reports')) {
            Schema::create('agent_field_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('field_agent_id')->index();
                $table->string('election_race', 32)->default('EBONYI_GOV')->index(); // EBONYI_GOV | OHANIVO_REPS
                $table->string('report_type', 24)->default('MEDIA')->index(); // MEDIA | REPORT | SOS
                $table->string('category', 40)->default('GENERAL'); // ACCREDITATION | VOTING | COUNTING | INCIDENT | VICTORY | GENERAL
                $table->string('severity', 20)->default('NORMAL'); // NORMAL | HIGH | CRITICAL
                $table->string('lga', 80)->index();
                $table->string('ward', 120)->nullable();
                $table->string('polling_unit', 160)->nullable();
                $table->string('title', 160);
                $table->text('notes')->nullable();
                $table->string('media_type', 16)->default('none'); // none | image | video
                $table->string('media_path', 255)->nullable();
                $table->string('media_mime', 80)->nullable();
                $table->unsignedBigInteger('media_size')->default(0);
                $table->string('status', 24)->default('RECEIVED')->index(); // RECEIVED | REVIEWED | DISPATCHED
                $table->boolean('is_published_to_feed')->default(false);
                $table->unsignedBigInteger('published_post_id')->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamps();

                $table->index(['election_race', 'created_at']);
            });
        }

        if (Schema::hasTable('election_results') && !Schema::hasColumn('election_results', 'field_agent_id')) {
            Schema::table('election_results', function (Blueprint $table) {
                $table->unsignedBigInteger('field_agent_id')->nullable()->after('movement_member_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('election_results') && Schema::hasColumn('election_results', 'field_agent_id')) {
            Schema::table('election_results', function (Blueprint $table) {
                $table->dropColumn('field_agent_id');
            });
        }
        Schema::dropIfExists('agent_field_reports');
        Schema::dropIfExists('field_agents');
    }
};
