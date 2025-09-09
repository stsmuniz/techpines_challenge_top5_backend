<?php

namespace Feature\API;

use App\Enums\SongStatus;
use Tests\TestCase;
use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SongControllerTest extends TestCase
{
    use RefreshDatabase;


    public function testShowTop5SongsAndOthersPaginated()
    {
        Song::factory()->count(10)->create(['play_count' => 100, 'status' => 'APPROVED']);
        Song::factory()->count(5)->create(['play_count' => 200, 'status' => 'APPROVED']);

        $response = $this->getJson('/api/songs');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'top_five' => [
                    '*' => ['id', 'title', 'youtube_id', 'play_count', 'created_at']
                ],
                'other_songs' => [
                    'data' => [
                        '*' => ['id', 'title', 'youtube_id', 'play_count', 'created_at']
                    ],
                    'links' => [
                        '*' => ['url', 'label', 'active']
                    ],
                    'current_page',
                    'from',
                    'last_page',
                    'path',
                    'per_page',
                    'to',
                    'total'
                ],
            ]);

        $topFive = $response->json('top_five');
        $otherSongs = $response->json('other_songs.data');

        $this->assertCount(5, $topFive);

        $topFiveIds = collect($topFive)->pluck('id');
        $otherSongsIds = collect($otherSongs)->pluck('id');
        $overlappingIds = $topFiveIds->intersect($otherSongsIds);
        $this->assertEmpty($overlappingIds, 'There should be no overlapping songs between top_five and other_songs');

        $topFivePlays = collect($topFive)->pluck('play_count');
        $otherSongsPlays = collect($otherSongs)->pluck('play_count');
        if ($otherSongsPlays->isNotEmpty()) {
            $minTopFivePlay = $topFivePlays->min();
            $maxOtherPlay = $otherSongsPlays->max();
            $this->assertTrue($minTopFivePlay >= $maxOtherPlay,
                "Top 5 should have higher play counts than other songs. Min top: $minTopFivePlay, Max other: $maxOtherPlay");
        }
    }

    public function testShowSingleSong()
    {
        $song = Song::factory()->create(['status' => 'APPROVED']);

        $response = $this->getJson("/api/songs/{$song->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $song->id,
                'title' => $song->title,
                'youtube_id' => $song->youtube_id
            ]);
    }

    public function testReturn404ForInexistentSong()
    {
        $response = $this->getJson('/api/songs/999');

        $response->assertStatus(404);
    }

    public function testAllowsGuestToSubmitSongSuggestion()
    {
        $response = $this->postJson('/api/songs', [
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Song suggestion submitted successfully'
            ]);

        $this->assertDatabaseHas('songs', [
            'youtube_id' => 'dQw4w9WgXcQ',
            'status' => SongStatus::PENDING->value()
        ]);
    }

    public function testValidatesYouTubeUrlOnSuggestion()
    {
        $response = $this->postJson('/api/songs', [
            'youtube_url' => 'invalid-url'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['youtube_url']);
    }

    public function testRejectsDuplicateSongSuggestions()
    {
        Song::factory()->create(['youtube_id' => 'existing123']);

        $response = $this->postJson('/api/songs', [
            'youtube_url' => 'https://www.youtube.com/watch?v=existing123'
        ]);

        $response->assertStatus(422)
            ->assertJson(['message' => 'Song already exists']);
    }
}
