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
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['ai_prediction', 'real_data', 'combined'])->default('ai_prediction');
            $table->enum('status', ['queued', 'processing', 'complete', 'failed'])->default('queued');
            $table->json('results')->nullable();
            $table->unsignedInteger('processing_time_ms')->nullable();
            $table->unsignedSmallInteger('overall_score')->nullable(); // 0-100
            $table->timestamps();

            $table->index(['asset_id', 'type']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analyses');
    }
};
