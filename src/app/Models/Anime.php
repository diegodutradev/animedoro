<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Anime extends Model
{
    use HasFactory;

    public const STATUS_WATCHING = 'watching';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_DROPPED = 'dropped';
    public const STATUS_PLAN_TO_WATCH = 'plan_to_watch';

    protected $fillable = [
        'mal_id',
        'title',
        'title_english',
        'image_url',
        'total_episodes',
        'current_episode',
        'status',
        'synopsis',
        'score',
        'user_id',
    ];

    protected $casts = [
        'mal_id' => 'integer',
        'total_episodes' => 'integer',
        'current_episode' => 'integer',
        'score' => 'decimal:2',
    ];

    public function focusSessions(): HasMany
    {
        return $this->hasMany(FocusSession::class);
    }

    /**
     * Marca um episódio como assistido e ajusta o status para "completed"
     * automaticamente quando o total de episódios é atingido.
     */
    public function markEpisodeWatched(int $episodeNumber): void
    {
        $this->current_episode = max($this->current_episode, $episodeNumber);

        if ($this->total_episodes && $this->current_episode >= $this->total_episodes) {
            $this->status = self::STATUS_COMPLETED;
        }

        $this->save();
    }
}
