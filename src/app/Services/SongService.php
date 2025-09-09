<?php

namespace App\Services;

use App\Models\Song;
use App\Enums\SongStatus;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class SongService
{

    public function __construct(
        protected YouTubeService $youTubeService
    ) {}

    public function createSongSuggestion($youtubeUrl): Song
    {
        $youtubeId = $this->youTubeService->extractYouTubeId($youtubeUrl);

        $this->validateYouTubeId($youtubeId);
        $this->ensureSongDoesNotExist($youtubeId);

        $title = $this->getTitleFromYouTube($youtubeId);

        return Song::create([
            'title' => $title,
            'youtube_id' => $youtubeId,
            'play_count' => 0,
            'status' => SongStatus::PENDING->value()
        ]);
    }

    public function getPublicSongs(): array
    {
        $topFive = $this->getTopFiveSongs();
        $otherSongs = $this->getOtherSongsPaginated($topFive);
        return [
            'top_five' => $topFive,
            'other_songs' => $otherSongs
        ];
    }

    public function getTopFiveSongs(): Collection
    {
        return Song::approved()
            ->orderByDesc('play_count')
            ->take(5)
            ->get();
    }

    public function getOtherSongsPaginated($topFive): LengthAwarePaginator
    {
        return Song::approved()
            ->whereNotIn('id', $topFive->pluck('id'))
            ->orderByDesc('play_count')
            ->paginate(10);
    }

    public function getSongById(int $id): Song
    {
        return Song::findOrFail($id);
    }

    protected function validateYouTubeId(?string $youtubeId): void
    {
        if (!$youtubeId) {
            throw new \Exception('Invalid YouTube URL');
        }
    }

    protected function ensureSongDoesNotExist(string $youtubeId): void
    {
        if (Song::where('youtube_id', $youtubeId)->exists()) {
            throw new \Exception('Song already exists');
        }
    }

    protected function getTitleFromYouTube(string $youtubeId): string
    {
        $videoInfo = $this->youTubeService->getVideoInfo($youtubeId);
        return $videoInfo['title'] ?? 'Video - ' . $youtubeId;
    }
}
