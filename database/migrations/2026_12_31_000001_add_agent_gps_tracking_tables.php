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
                if (!Schema::hasColumn('field_agents', 'api_token_hash')) {
                    $table->string('api_token_hash', 64)->nullable()->index()->after('pin_hash');
                }
                if (!Schema::hasColumn('field_agents', 'is_on_shift')) {
                    $table->boolean('is_on_shift')->default(false)->index()->after('is_active');
                }
                if (!Schema::hasColumn('field_agents', 'shift_consent_at')) {
                    $table->timestamp('shift_consent_at')->nullable()->after('is_on_shift');
                }
                if (!Schema::hasColumn('field_agents', 'shift_started_at')) {
                    $table->timestamp('shift_started_at')->nullable()->after('shift_consent_at');
                }
                if (!Schema::hasColumn('field_agents', 'last_lat')) {
                    $table->decimal('last_lat', 10, 7)->nullable()->after('shift_started_at');
                }
                if (!Schema::hasColumn('field_agents', 'last_lng')) {
                    $table->decimal('last_lng', 10, 7)->nullable()->after('last_lat');
                }
                if (!Schema::hasColumn('field_agents', 'last_accuracy')) {
                    $table->integer('last_accuracy')->nullable()->after('last_lng');
                }
                if (!Schema::hasColumn('field_agents', 'last_battery')) {
                    $table->unsignedTinyInteger('last_battery')->nullable()->after('last_accuracy');
                }
                if (!Schema::hasColumn('field_agents', 'is_charging')) {
                    $table->boolean('is_charging')->default(false)->after('last_battery');
                }
                if (!Schema::hasColumn('field_agents', 'gps_status')) {
                    $table->string('gps_status', 24)->default('UNKNOWN')->after('is_charging');
                }
                if (!Schema::hasColumn('field_agents', 'last_seen_at')) {
                    $table->timestamp('last_seen_at')->nullable()->index()->after('gps_status');
                }
                if (!Schema::hasColumn('field_agents', 'last_checkin_at')) {
                    $table->timestamp('last_checkin_at')->nullable()->after('last_seen_at');
                }
                if (!Schema::hasColumn('field_agents', 'sos_active')) {
                    $table->boolean('sos_active')->default(false)->index()->after('last_checkin_at');
                }
                if (!Schema::hasColumn('field_agents', 'sos_triggered_at')) {
                    $table->timestamp('sos_triggered_at')->nullable()->after('sos_active');
                }
                if (!Schema::hasColumn('field_agents', 'sos_note')) {
                    $table->string('sos_note', 300)->nullable()->after('sos_triggered_at');
                }
            });
        }

        if (!Schema::hasTable('agent_location_pings')) {
            Schema::create('agent_location_pings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('field_agent_id')->constrained('field_agents')->cascadeOnDelete();
                $table->string('election_race', 32)->nullable()->index();
                $table->string('client_ping_id', 64)->nullable();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->integer('accuracy')->nullable();
                $table->unsignedTinyInteger('battery_pct')->nullable();
                $table->boolean('is_charging')->default(false);
                $table->boolean('is_sos')->default(false)->index();
                $table->string('source', 24)->default('WEB');
                $table->timestamp('recorded_at')->index();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['field_agent_id', 'client_ping_id'], 'agent_ping_unique_client_id');
                $table->index(['field_agent_id', 'recorded_at'], 'agent_ping_trail_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_location_pings');

        if (Schema::hasTable('field_agents')) {
            Schema::table('field_agents', function (Blueprint $table) {
                $cols = [
                    'api_token_hash', 'is_on_shift', 'shift_consent_at', 'shift_started_at',
                    'last_lat', 'last_lng', 'last_accuracy', 'last_battery', 'is_charging',
                    'gps_status', 'last_seen_at', 'last_checkin_at', 'sos_active',
                    'sos_triggered_at', 'sos_note',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('field_agents', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
