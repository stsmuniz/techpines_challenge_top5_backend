<?php

namespace App\Rules;

use App\Services\YouTubeService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class YoutubeUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $service = new YouTubeService();
        $videoId = $service->extractYouTubeId($value);

        if (!$videoId) {
            $fail('The :attribute must be a valid YouTube URL.');
        }
    }
}
