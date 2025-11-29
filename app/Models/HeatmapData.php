<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeatmapData extends Model
{
    use HasFactory;

    protected $table = 'heatmap_data';

    protected $fillable = [
        'test_id',
        'type',
        'data_points',
        'session_count',
        'generated_at',
        'metadata',
    ];

    protected $casts = [
        'data_points' => 'array',
        'generated_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    public function isEyeGaze(): bool
    {
        return $this->type === 'eye_gaze';
    }

    public function isFixation(): bool
    {
        return $this->type === 'fixation';
    }

    public function isClick(): bool
    {
        return $this->type === 'click';
    }

    public function isScroll(): bool
    {
        return $this->type === 'scroll';
    }

    public function isMouseMove(): bool
    {
        return $this->type === 'mouse_move';
    }
}
