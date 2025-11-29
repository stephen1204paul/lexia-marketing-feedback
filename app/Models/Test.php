<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Test extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_id',
        'team_id',
        'name',
        'description',
        'status',
        'settings',
        'target_testers',
        'share_token',
        'expires_at',
    ];

    protected $casts = [
        'settings' => 'array',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Test $test) {
            if (empty($test->share_token)) {
                $test->share_token = Str::random(64);
            }
        });
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TestSession::class);
    }

    public function completedSessions(): HasMany
    {
        return $this->hasMany(TestSession::class)->where('status', 'completed');
    }

    public function heatmapData(): HasMany
    {
        return $this->hasMany(HeatmapData::class);
    }

    public function analyses(): HasMany
    {
        return $this->hasMany(Analysis::class);
    }

    public function getShareUrlAttribute(): string
    {
        return route('tester.landing', $this->share_token);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function hasReachedTargetTesters(): bool
    {
        return $this->completedSessions()->count() >= $this->target_testers;
    }
}
