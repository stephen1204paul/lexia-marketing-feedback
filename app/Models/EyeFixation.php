<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EyeFixation extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'seq_index',
        'x',
        'y',
        'start_ms',
        'end_ms',
        'duration_ms',
        'dispersion',
        'avg_confidence',
    ];

    protected $casts = [
        'x' => 'float',
        'y' => 'float',
        'start_ms' => 'integer',
        'end_ms' => 'integer',
        'duration_ms' => 'integer',
        'dispersion' => 'float',
        'avg_confidence' => 'float',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(TestSession::class, 'session_id');
    }
}
