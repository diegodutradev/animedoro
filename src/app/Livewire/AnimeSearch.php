<?php

namespace App\Livewire;

use App\Models\Anime;
use App\Services\JikanApiService;
use Livewire\Component;

class AnimeSearch extends Component
{
    public string $query = '';
    public array $results = [];

    public function updatedQuery(): void
    {
        $query = trim($this->query);

        if (mb_strlen($query) < 3) {
            $this->results = [];
            return;
        }

        $this->results = app(JikanApiService::class)->searchAnime($query);
    }

    public function save(int $malId): void
    {
        $data = collect($this->results)->firstWhere('mal_id', $malId);

        if (! $data) {
            return;
        }

        Anime::firstOrCreate(
            ['mal_id' => $data['mal_id']],
            [
                'title' => $data['title'],
                'title_english' => $data['title_english'],
                'image_url' => $data['image_url'],
                'total_episodes' => $data['total_episodes'],
                'synopsis' => $data['synopsis'],
                'score' => $data['score'],
                'status' => Anime::STATUS_WATCHING,
            ]
        );

        $this->dispatch('anime-saved');
    }

    public function render()
    {
        return view('livewire.anime-search');
    }
}