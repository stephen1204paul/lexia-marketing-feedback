<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouseEvent extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'session_id',
        'event_type',
        'x',
        'y',
        'timestamp_ms',
        'element_selector',
        'scroll_depth',
        'metadata',
    ];

    protected $casts = [
        'x' => 'float',
        'y' => 'float',
        'scroll_depth' => 'float',
        'metadata' => 'array',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(TestSession::class, 'session_id');
    }

    public function isClick(): bool
    {
        return $this->event_type === 'click';
    }

    public function isScroll(): bool
    {
        return $this->event_type === 'scroll';
    }

    public function isMove(): bool
    {
        return $this->event_type === 'move';
    }

    public function isHover(): bool
    {
        return $this->event_type === 'hover';
    }
}
