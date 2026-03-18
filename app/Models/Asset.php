<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Asset extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'user_id',
        'parent_asset_id',
        'name',
        'type',
        'original_url',
        'file_path',
        'thumbnail_path',
        'metadata',
        'status',
        'goal_type',
        'goal_regions',
    ];

    protected $appends = ['url', 'thumbnail_url'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'goal_regions' => 'array',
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

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'parent_asset_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Asset::class, 'parent_asset_id');
    }

    public function tests(): HasMany
    {
        return $this->hasMany(Test::class);
    }

    public function analyses(): HasMany
    {
        return $this->hasMany(Analysis::class);
    }

    public function generatedImages(): HasMany
    {
        return $this->hasMany(GeneratedImage::class);
    }

    public function latestAnalysis()
    {
        return $this->hasOne(Analysis::class)->latestOfMany();
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function isAnalyzed(): bool
    {
        return $this->status === 'analyzed';
    }

    public function hasFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function hasGoal(): bool
    {
        return $this->goal_type !== null;
    }

    /**
     * Returns flat grid indices covered by goal regions.
     *
     * @return array<int>
     */
    public function goalGridCells(int $gridSize = 50): array
    {
        if (! $this->goal_regions || ! is_array($this->goal_regions)) {
            return [];
        }

        $cells = [];

        foreach ($this->goal_regions as $region) {
            $startCol = (int) floor(($region['x'] ?? 0) * $gridSize);
            $startRow = (int) floor(($region['y'] ?? 0) * $gridSize);
            $endCol = (int) ceil((($region['x'] ?? 0) + ($region['width'] ?? 0)) * $gridSize);
            $endRow = (int) ceil((($region['y'] ?? 0) + ($region['height'] ?? 0)) * $gridSize);

            $startCol = max(0, min($startCol, $gridSize - 1));
            $startRow = max(0, min($startRow, $gridSize - 1));
            $endCol = max(0, min($endCol, $gridSize));
            $endRow = max(0, min($endRow, $gridSize));

            for ($row = $startRow; $row < $endRow; $row++) {
                for ($col = $startCol; $col < $endCol; $col++) {
                    $cells[] = $row * $gridSize + $col;
                }
            }
        }

        return array_values(array_unique($cells));
    }
}
