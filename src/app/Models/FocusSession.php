<?php

namespace App\Models;

use App\Domain\FocusMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FocusSession extends Model
{
    use HasFactory;

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'started_at',
        'ended_at',
        'planned_minutes',
        'mode',
        'status',
        'anime_id',
        'episode_watched',
        'reward_claimed_at',
        'reward_skipped_at',
        'paused_at',
        'total_paused_seconds',
        'user_id',
    ];

    protected $attributes = [
        'mode' => 'hard',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'planned_minutes' => 'integer',
        'mode' => FocusMode::class,
        'episode_watched' => 'integer',
        'reward_claimed_at' => 'datetime',
        'reward_skipped_at' => 'datetime',
        'paused_at' => 'datetime',
        'total_paused_seconds' => 'integer',
    ];

    public function anime(): BelongsTo
    {
        return $this->belongsTo(Anime::class)->withTrashed();
    }

    public function durationInMinutes(): ?int
    {
        if (! $this->ended_at) {
            return null;
        }

        $activeSeconds = $this->started_at->diffInSeconds($this->ended_at) - $this->total_paused_seconds;

        return (int) round(max(0, $activeSeconds) / 60);
    }
}
