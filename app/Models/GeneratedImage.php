<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class GeneratedImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_id',
        'analysis_id',
        'user_id',
        'mode',
        'status',
        'prompt',
        'model',
        'file_path',
        'thumbnail_path',
        'metadata',
        'promoted_asset_id',
        'processing_time_ms',
    ];

    protected $appends = ['url', 'thumbnail_url'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function getUrlAttribute(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        return Storage::disk('assets')->url($this->file_path);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if (! $this->thumbnail_path) {
            return null;
        }

        return Storage::disk('assets')->url($this->thumbnail_path);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function promotedAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'promoted_asset_id');
    }

    public function isComplete(): bool
    {
        return $this->status === 'complete';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing' || $this->status === 'queued';
    }

    public function hasFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isPromoted(): bool
    {
        return $this->promoted_asset_id !== null;
    }
}
