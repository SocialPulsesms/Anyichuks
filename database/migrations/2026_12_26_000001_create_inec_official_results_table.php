<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inec_official_results')) {
            return;
        }

        Schema::create('inec_official_results', function (Blueprint $table) {
            $table->id();
            $table->string('level', 16)->default('LGA'); // PU, WARD, LGA
            $table->string('lga', 80);
            $table->string('ward', 120)->nullable();
            $table->string('polling_unit', 160)->nullable();
            $table->unsignedInteger('pdp_votes')->default(0);
            $table->unsignedInteger('apc_votes')->default(0);
            $table->unsignedInteger('lp_votes')->default(0);
            $table->unsignedInteger('other_votes')->default(0);
            $table->unsignedInteger('total_accredited')->nullable();
            $table->string('source_url', 255)->nullable();
            $table->string('sheet_image_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['level', 'lga']);
            $table->index(['lga', 'ward']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inec_official_results');
    }
};
