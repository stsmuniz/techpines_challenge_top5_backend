<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YouTubeService
{
    protected string $apiKey;
    protected string $baseUrl;

    public function __construct(
    ) {
        $this->apiKey = config('services.youtube.apiKey');
        $this->baseUrl = config('services.youtube.baseUrl');
    }

    public function extractYouTubeId(string $url): ?string
    {
        $patterns = [
            '/youtube\.com\/watch\?v=([a-zA-Z0-9_-]{11})/',
            '/youtu\.be\/([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/v\/([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/live\/([a-zA-Z0-9_-]{11})/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    public function getVideoInfo(string $videoId): ?array
    {
        $apiData = $this->getFromApi($videoId);

        if ($apiData) {
            return $apiData;
        }

        Log::warning('YouTube API failed, using fallback for video: ' . $videoId);
        return $this->getFallbackInfo($videoId);
    }

    protected function getFromApi(string $videoId): ?array
    {
        if (empty($this->apiKey)) {
            return null;
        }

        try {
            $response = Http::timeout(5)
            ->retry(2, 100)
            ->get("{$this->baseUrl}/videos", [
                'part' => 'snippet,statistics,contentDetails',
                'id' => $videoId,
                'key' => $this->apiKey
            ]);

            if ($response->failed()) {
                Log::error('YouTube API error', [
                    'status' => $response->status(),
                    'response' => $response->json()
                ]);
                return null;
            }

            $data = $response->json();

            if (empty($data['items'])) {
                return null;
            }

            $video = $data['items'][0];

            return [
                'title' => $video['snippet']['title'],
                'description' => $video['snippet']['description'],
                'thumbnail' => $video['snippet']['thumbnails']['high']['url'] ?? null,
                'duration' => $this->parseDuration($video['contentDetails']['duration']),
                'view_count' => $video['statistics']['viewCount'] ?? 0,
                'like_count' => $video['statistics']['likeCount'] ?? 0,
                'published_at' => $video['snippet']['publishedAt'],
                'source' => 'api'
            ];

        } catch (\Exception $e) {
            Log::error('YouTube API exception', [
                'video_id' => $videoId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    protected function getFallbackInfo(string $videoId): ?array
    {
        try {
            $oEmbedData = $this->getFromOEmbed($videoId);

            if ($oEmbedData) {
                return $oEmbedData;
            }

            return [
                'title' => 'Video - ' . $videoId,
                'description' => null,
                'thumbnail' => "https://img.youtube.com/vi/{$videoId}/hqdefault.jpg",
                'duration' => 0,
                'view_count' => 0,
                'like_count' => 0,
                'published_at' => now()->toISOString(),
                'source' => 'fallback'
            ];

        } catch (\Exception $e) {
            Log::error('YouTube fallback failed', [
                'video_id' => $videoId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    protected function getFromOEmbed(string $videoId): ?array
    {
        try {
            $response = Http::timeout(3)
                ->get('https://www.youtube.com/oembed', [
                    'format' => 'json',
                    'url' => "https://www.youtube.com/watch?v={$videoId}"
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'title' => $data['title'],
                    'description' => null,
                    'thumbnail' => $data['thumbnail_url'],
                    'duration' => 0,
                    'view_count' => 0,
                    'like_count' => 0,
                    'published_at' => now()->toISOString(),
                    'source' => 'oembed'
                ];
            }

        } catch (\Exception $e) {

        }

        return null;
    }

    protected function parseDuration(string $duration): int
    {
        try {
            $interval = new \DateInterval($duration);
            return ($interval->h * 3600) + $interval->i * 60 + $interval->s;
        } catch (\Throwable $exception) {
            return 0;
        }
    }

    public function validateVideoId(string $videoId): bool
    {
        $info = $this->getVideoInfo($videoId);
        return !is_null($info);
    }
}
