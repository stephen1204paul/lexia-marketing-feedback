<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('generated_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('analysis_id')->nullable()->constrained('analyses')->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mode'); // full_redesign, edit_region
            $table->string('status')->default('queued'); // queued, processing, complete, failed
            $table->text('prompt');
            $table->string('model');
            $table->string('file_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('promoted_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->unsignedInteger('processing_time_ms')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('generated_images');
    }
};
