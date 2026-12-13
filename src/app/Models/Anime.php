<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Anime extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_WATCHING = 'watching';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_DROPPED = 'dropped';

    public const STATUS_PLAN_TO_WATCH = 'plan_to_watch';

    public const STATUSES = [
        self::STATUS_WATCHING,
        self::STATUS_PLAN_TO_WATCH,
        self::STATUS_COMPLETED,
        self::STATUS_DROPPED,
    ];

    protected $fillable = [
        'mal_id',
        'title',
        'title_english',
        'image_url',
        'total_episodes',
        'current_episode',
        'previous_episode',
        'status',
        'synopsis',
        'studio',
        'release_date',
        'score',
        'user_id',
    ];

    protected $casts = [
        'mal_id' => 'integer',
        'total_episodes' => 'integer',
        'current_episode' => 'integer',
        'previous_episode' => 'integer',
        'score' => 'decimal:2',
    ];

    public function focusSessions(): HasMany
    {
        return $this->hasMany(FocusSession::class);
    }
}
