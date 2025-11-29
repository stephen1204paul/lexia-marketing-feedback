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
        // High-volume table - optimized for write performance
        // Consider using TimescaleDB or ClickHouse for production
        Schema::create('eye_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('test_sessions')->cascadeOnDelete();
            $table->decimal('x', 5, 4); // Normalized 0-1, 4 decimal places
            $table->decimal('y', 5, 4); // Normalized 0-1, 4 decimal places
            $table->unsignedInteger('timestamp_ms'); // Relative to session start
            $table->boolean('fixation')->default(false);
            $table->decimal('pupil_size', 4, 2)->nullable();
            $table->decimal('confidence', 3, 2)->default(0); // 0.00 to 1.00
            // No timestamps() - too expensive for high-volume writes

            $table->index('session_id');
            $table->index(['session_id', 'timestamp_ms']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eye_tracking_events');
    }
};
