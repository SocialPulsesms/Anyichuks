<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('movement_members')) {
            Schema::create('movement_members', function (Blueprint $table) {
                $table->id();
                $table->string('registration_id', 40)->unique();
                $table->string('name', 120);
                $table->string('phone', 40);
                $table->string('phone_normalized', 32)->unique();
                $table->string('email', 160)->nullable()->index();
                $table->string('lga', 80)->index();
                $table->string('ward', 100)->nullable();
                $table->string('role', 100)->default('Grassroots Mobilizer');
                $table->boolean('is_accredited')->default(false)->index();
                $table->boolean('is_banned')->default(false)->index();
                $table->string('broadcaster_token_hash', 64)->nullable()->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('live_streams')) {
            if (!Schema::hasColumn('live_streams', 'movement_member_id')) {
                Schema::table('live_streams', function (Blueprint $table) {
                    $table->foreignId('movement_member_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('movement_members')
                        ->nullOnDelete();
                });
            }
            if (!Schema::hasColumn('live_streams', 'is_accredited')) {
                Schema::table('live_streams', function (Blueprint $table) {
                    $table->boolean('is_accredited')->default(false)->after('status');
                });
            }
        }

        if (!Schema::hasTable('election_results')) {
            Schema::create('election_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('movement_member_id')
                    ->nullable()
                    ->constrained('movement_members')
                    ->nullOnDelete();
                $table->string('submitter_name', 120);
                $table->string('submitter_phone', 40)->nullable();
                $table->string('lga', 80)->index();
                $table->string('ward', 100);
                $table->string('polling_unit', 140);
                $table->string('sheet_image_path', 255);
                $table->unsignedInteger('pdp_votes')->default(0);
                $table->unsignedInteger('apc_votes')->default(0);
                $table->unsignedInteger('lp_votes')->default(0);
                $table->unsignedInteger('other_votes')->default(0);
                $table->unsignedInteger('total_accredited')->default(0);
                $table->text('notes')->nullable();
                $table->boolean('is_verified')->default(false)->index();
                $table->timestamp('verified_at')->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('election_incidents')) {
            Schema::create('election_incidents', function (Blueprint $table) {
                $table->id();
                $table->string('reporter_name', 120);
                $table->string('reporter_phone', 40)->nullable();
                $table->string('lga', 80)->index();
                $table->string('ward', 100)->nullable();
                $table->string('polling_unit', 140)->nullable();
                $table->string('incident_type', 40)->index();
                $table->string('severity', 20)->default('HIGH')->index();
                $table->text('description');
                $table->string('evidence_path', 255)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('status', 20)->default('OPEN')->index();
                $table->text('admin_notes')->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('election_incidents');
        Schema::dropIfExists('election_results');

        if (Schema::hasTable('live_streams')) {
            Schema::table('live_streams', function (Blueprint $table) {
                if (Schema::hasColumn('live_streams', 'movement_member_id')) {
                    $table->dropConstrainedForeignId('movement_member_id');
                }
                if (Schema::hasColumn('live_streams', 'is_accredited')) {
                    $table->dropColumn('is_accredited');
                }
            });
        }

        Schema::dropIfExists('movement_members');
    }
};
