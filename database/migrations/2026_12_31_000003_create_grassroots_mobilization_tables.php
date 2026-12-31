<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('grassroots_members')) {
            Schema::create('grassroots_members', function (Blueprint $table) {
                $table->id();
                $table->string('member_code', 32)->unique();
                $table->string('full_name', 140);
                $table->string('phone', 40);
                $table->string('phone_normalized', 32)->unique();
                $table->string('email', 160)->nullable();
                $table->string('lga', 90)->index();
                $table->string('ward', 120)->index();
                $table->string('polling_unit', 180)->index();
                $table->string('community_name', 140)->index();
                $table->string('location_text', 220)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('role', 80)->default('Grassroots Mobilizer');
                $table->boolean('has_pvc')->default(true);
                $table->foreignId('recruited_by_id')
                    ->nullable()
                    ->constrained('grassroots_members')
                    ->nullOnDelete();
                $table->string('recruited_by_code', 32)->nullable()->index();
                $table->string('registration_channel', 32)->default('SELF_WEB');
                $table->unsignedInteger('recruits_count')->default(0)->index();
                $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('grassroots_recruitment_logs')) {
            Schema::create('grassroots_recruitment_logs', function (Blueprint $table) {
                $table->id();
                $table->string('event_type', 40)->index();
                $table->foreignId('member_id')
                    ->nullable()
                    ->constrained('grassroots_members')
                    ->nullOnDelete();
                $table->string('member_code', 32)->index();
                $table->string('member_name', 140);
                $table->string('member_phone', 40)->nullable();
                $table->foreignId('recruiter_id')
                    ->nullable()
                    ->constrained('grassroots_members')
                    ->nullOnDelete();
                $table->string('recruiter_code', 32)->nullable()->index();
                $table->string('recruiter_name', 140)->nullable();
                $table->string('lga', 90)->index();
                $table->string('ward', 120)->nullable();
                $table->string('polling_unit', 180)->nullable();
                $table->string('community_name', 140)->nullable();
                $table->string('location_text', 220)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->text('notes')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('grassroots_recruitment_logs');
        Schema::dropIfExists('grassroots_members');
    }
};
