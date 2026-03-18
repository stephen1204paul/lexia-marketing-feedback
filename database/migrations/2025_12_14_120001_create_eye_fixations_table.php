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
        Schema::create('eye_fixations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('test_sessions')->cascadeOnDelete();
            $table->unsignedInteger('seq_index'); // 1-based ordinal within session
            $table->decimal('x', 5, 4); // normalized [0,1]
            $table->decimal('y', 5, 4);
            $table->unsignedInteger('start_ms');
            $table->unsignedInteger('end_ms');
            $table->unsignedInteger('duration_ms');
            $table->decimal('dispersion', 6, 4)->nullable();
            $table->decimal('avg_confidence', 3, 2)->nullable();
            $table->timestamps();

            $table->index('session_id');
            $table->index(['session_id', 'seq_index']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eye_fixations');
    }
};
