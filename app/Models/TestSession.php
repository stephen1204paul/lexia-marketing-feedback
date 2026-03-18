<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class TestSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'test_id',
        'tester_id',
        'tester_token',
        'status',
        'device_info',
        'calibration_accuracy',
        'started_at',
        'completed_at',
        'duration_ms',
        'metadata',
    ];

    protected $casts = [
        'device_info' => 'array',
        'calibration_accuracy' => 'float',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (TestSession $session) {
            if (empty($session->tester_token)) {
                $session->tester_token = Str::random(64);
            }
            if (empty($session->started_at)) {
                $session->started_at = now();
            }
        });
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    public function tester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tester_id');
    }

    public function eyeTrackingEvents(): HasMany
    {
        return $this->hasMany(EyeTrackingEvent::class, 'session_id');
    }

    public function mouseEvents(): HasMany
    {
        return $this->hasMany(MouseEvent::class, 'session_id');
    }

    public function fixations(): HasMany
    {
        return $this->hasMany(EyeFixation::class, 'session_id');
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isRecording(): bool
    {
        return $this->status === 'recording';
    }

    public function hasGoodCalibration(): bool
    {
        return $this->calibration_accuracy !== null && $this->calibration_accuracy >= 0.7;
    }

    public function complete(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
            'duration_ms' => $this->started_at->diffInMilliseconds(now()),
        ]);
    }
}
