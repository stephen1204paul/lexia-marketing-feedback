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
        Schema::create('feedback_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_id')->constrained()->cascadeOnDelete();
            $table->enum('category', ['technical', 'behavioral', 'psychology', 'cultural']);
            $table->enum('severity', ['critical', 'warning', 'suggestion']);
            $table->string('title');
            $table->text('description');
            $table->enum('source', ['ai', 'real_data', 'combined'])->default('ai');
            $table->string('element_selector')->nullable(); // CSS selector if applicable
            $table->json('coordinates')->nullable(); // {x, y, width, height}
            $table->json('supporting_data')->nullable(); // Metrics from real data
            $table->text('recommendation')->nullable();
            $table->unsignedSmallInteger('score_impact')->nullable(); // Impact on score
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();

            $table->index('analysis_id');
            $table->index(['category', 'severity']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feedback_items');
    }
};
