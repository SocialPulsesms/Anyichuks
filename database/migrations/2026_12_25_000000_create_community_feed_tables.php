<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_posts', function (Blueprint $table) {
            $table->id();
            $table->string('author_name', 100);
            $table->string('author_phone', 40)->nullable();
            $table->string('lga', 80)->default('Ebonyi State');
            $table->string('ward', 100)->nullable();
            $table->string('polling_unit', 120)->nullable();
            $table->string('category', 40)->default('ELECTION_UPDATE');
            $table->text('body');
            $table->string('media_type', 20)->default('none'); // none, image, video, live_link
            $table->string('media_path', 255)->nullable();
            $table->string('live_embed_url', 500)->nullable();
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('shares_count')->default(0);
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_hidden')->default(false);
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['is_hidden', 'is_pinned', 'created_at']);
            $table->index(['lga', 'category']);
        });

        Schema::create('community_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->string('author_name', 100);
            $table->text('body');
            $table->boolean('is_hidden')->default(false);
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['community_post_id', 'is_hidden', 'created_at']);
        });

        Schema::create('community_post_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->string('visitor_token', 64);
            $table->timestamps();

            $table->unique(['community_post_id', 'visitor_token']);
        });

        Schema::create('live_streams', function (Blueprint $table) {
            $table->id();
            $table->string('stream_key', 64)->unique();
            $table->string('broadcaster_name', 100);
            $table->string('lga', 80)->default('Ebonyi State');
            $table->string('ward', 100)->nullable();
            $table->string('polling_unit', 120)->nullable();
            $table->string('title', 160);
            $table->string('stream_mode', 30)->default('CAMERA_LIVE'); // CAMERA_LIVE, EXTERNAL_LIVE
            $table->string('embed_url', 500)->nullable();
            $table->string('latest_frame_path', 255)->nullable();
            $table->string('status', 20)->default('LIVE'); // LIVE, ENDED
            $table->unsignedInteger('viewers_count')->default(1);
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['status', 'last_heartbeat_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_streams');
        Schema::dropIfExists('community_post_likes');
        Schema::dropIfExists('community_comments');
        Schema::dropIfExists('community_posts');
    }
};
