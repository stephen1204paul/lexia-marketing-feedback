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
        Schema::create('mouse_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('test_sessions')->cascadeOnDelete();
            $table->enum('event_type', ['move', 'click', 'scroll', 'hover']);
            $table->decimal('x', 5, 4); // Normalized 0-1
            $table->decimal('y', 5, 4); // Normalized 0-1
            $table->unsignedInteger('timestamp_ms'); // Relative to session start
            $table->string('element_selector')->nullable(); // CSS selector if applicable
            $table->decimal('scroll_depth', 5, 4)->nullable(); // For scroll events (0-1)
            $table->json('metadata')->nullable(); // Additional event-specific data
            // No timestamps() - too expensive for high-volume writes

            $table->index('session_id');
            $table->index(['session_id', 'event_type']);
            $table->index(['session_id', 'timestamp_ms']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mouse_events');
    }
};
