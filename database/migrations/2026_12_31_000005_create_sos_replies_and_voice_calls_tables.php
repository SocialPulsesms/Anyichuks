<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agent_sos_messages')) {
            Schema::create('agent_sos_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('field_agent_id')->constrained('field_agents')->cascadeOnDelete();
                $table->string('sender_role', 16); // ADMIN | AGENT
                $table->string('message_type', 16)->default('TEXT'); // TEXT | VOICE_CLIP
                $table->text('body')->nullable();
                $table->string('audio_path', 255)->nullable();
                $table->string('audio_mime', 64)->nullable();
                $table->unsignedSmallInteger('audio_duration_sec')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->timestamp('acknowledged_at')->nullable();
                $table->timestamps();

                $table->index(['field_agent_id', 'created_at']);
                $table->index(['field_agent_id', 'sender_role', 'acknowledged_at'], 'sos_msg_ack_idx');
            });
        }

        if (!Schema::hasTable('agent_voice_calls')) {
            Schema::create('agent_voice_calls', function (Blueprint $table) {
                $table->id();
                $table->string('call_code', 32)->unique();
                $table->foreignId('field_agent_id')->constrained('field_agents')->cascadeOnDelete();
                $table->string('initiated_by', 16); // AGENT | ADMIN
                $table->string('status', 16)->default('RINGING'); // RINGING | ACTIVE | ENDED | MISSED | DECLINED
                $table->longText('offer_sdp')->nullable();
                $table->longText('answer_sdp')->nullable();
                $table->longText('caller_ice_json')->nullable();
                $table->longText('callee_ice_json')->nullable();
                $table->decimal('last_lat', 10, 7)->nullable();
                $table->decimal('last_lng', 10, 7)->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('answered_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->unsignedInteger('duration_sec')->default(0);
                $table->timestamps();

                $table->index(['field_agent_id', 'status']);
                $table->index(['status', 'updated_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_voice_calls');
        Schema::dropIfExists('agent_sos_messages');
    }
};
