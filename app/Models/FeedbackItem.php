<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'analysis_id',
        'category',
        'severity',
        'title',
        'description',
        'source',
        'element_selector',
        'coordinates',
        'supporting_data',
        'recommendation',
        'score_impact',
        'order',
    ];

    protected $casts = [
        'coordinates' => 'array',
        'supporting_data' => 'array',
    ];

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }

    public function isCritical(): bool
    {
        return $this->severity === 'critical';
    }

    public function isWarning(): bool
    {
        return $this->severity === 'warning';
    }

    public function isSuggestion(): bool
    {
        return $this->severity === 'suggestion';
    }

    public function isTechnical(): bool
    {
        return $this->category === 'technical';
    }

    public function isBehavioral(): bool
    {
        return $this->category === 'behavioral';
    }

    public function isPsychology(): bool
    {
        return $this->category === 'psychology';
    }

    public function isCultural(): bool
    {
        return $this->category === 'cultural';
    }
}
