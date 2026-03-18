<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property array|null $improvement_suggestions */
class Analysis extends Model
{
    use HasFactory;

    protected $table = 'analyses';

    protected $fillable = [
        'asset_id',
        'test_id',
        'type',
        'model',
        'status',
        'results',
        'processing_time_ms',
        'overall_score',
        'goal_score',
        'rating',
        'rating_notes',
        'improvement_suggestions',
    ];

    protected function casts(): array
    {
        return [
            'results' => 'array',
            'rating' => 'integer',
            'improvement_suggestions' => 'array',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    public function feedbackItems(): HasMany
    {
        return $this->hasMany(FeedbackItem::class)->orderBy('order');
    }

    public function generatedImages(): HasMany
    {
        return $this->hasMany(GeneratedImage::class);
    }

    public function criticalItems(): HasMany
    {
        return $this->hasMany(FeedbackItem::class)
            ->where('severity', 'critical')
            ->orderBy('order');
    }

    public function isComplete(): bool
    {
        return $this->status === 'complete';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function hasFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isAiPrediction(): bool
    {
        return $this->type === 'ai_prediction';
    }

    public function isRealData(): bool
    {
        return $this->type === 'real_data';
    }

    public function isCombined(): bool
    {
        return $this->type === 'combined';
    }
}
