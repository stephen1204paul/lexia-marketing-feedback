<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EyeTrackingEvent extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'session_id',
        'x',
        'y',
        'timestamp_ms',
        'fixation',
        'pupil_size',
        'confidence',
    ];

    protected $casts = [
        'x' => 'float',
        'y' => 'float',
        'fixation' => 'boolean',
        'pupil_size' => 'float',
        'confidence' => 'float',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(TestSession::class, 'session_id');
    }

    public function isFixation(): bool
    {
        return $this->fixation === true;
    }

    public function hasHighConfidence(): bool
    {
        return $this->confidence >= 0.7;
    }
}
