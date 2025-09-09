<?php

namespace App\Services;

use App\Models\Song;
use App\Enums\SongStatus;
use Illuminate\Pagination\LengthAwarePaginator;

class AdminSongService
{
    public function getSongsByStatus(?string $status = null): LengthAwarePaginator
    {
        $query = Song::query();

        if ($status && in_array($status, SongStatus::values())) {
            $query->where('status', $status);
        }

        return $query->orderBy('created_at', 'desc')
            ->paginate(10);
    }

    public function createSong(string $youtubeUrl): Song
    {
        $youtubeService = new YouTubeService();
        $youtubeId = $youtubeService->extractYouTubeId($youtubeUrl);

        if (!$youtubeId) {
            throw new \InvalidArgumentException('Invalid YouTube URL');
        }

        if (Song::where('youtube_id', $youtubeId)->exists()) {
            throw new \InvalidArgumentException('Song with this YouTube ID already exists');
        }

        $youtubeVideo = $youtubeService->getVideoInfo($youtubeId);

        return Song::create([
            'title' => $youtubeVideo['title'],
            'youtube_id' => $youtubeId,
            'play_count' => $youtubeVideo['view_count'] ?? 0,
            'status' => SongStatus::APPROVED->value()
        ]);
    }

    public function updateSong(Song $song, array $data): Song
    {
        $song->update($data);
        return $song->fresh();
    }

    public function deleteSong(Song $song): void
    {
        $song->delete();
    }

    public function approveSong(Song $song): Song
    {
        return $this->updateSong($song, ['status' => SongStatus::APPROVED]);
    }

    public function rejectSong(Song $song): Song
    {
        return $this->updateSong($song, ['status' => SongStatus::REJECTED]);
    }
}
