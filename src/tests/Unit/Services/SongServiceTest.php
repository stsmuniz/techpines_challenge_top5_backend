<?php

namespace Tests\Unit\Services;

use App\Enums\SongStatus;
use App\Models\Song;
use App\Services\SongService;
use App\Services\YouTubeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SongServiceTest extends TestCase
{
    use RefreshDatabase;

    protected SongService $songService;
    protected YouTubeService $youTubeService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->youTubeService = new YouTubeService();
        $this->songService = new SongService($this->youTubeService);
    }

    public function testCreateSongSuggestion()
    {
        $song = $this->songService->createSongSuggestion('https://www.youtube.com/watch?v=dQw4w9WgXcQ');

        $this->assertInstanceOf(Song::class, $song);
        $this->assertEquals('dQw4w9WgXcQ', $song->youtube_id);
        $this->assertEquals(SongStatus::PENDING->value(), $song->status);
        $this->assertEquals(0, $song->play_count);
    }

    public function testThrowsExceptionWhenInvalidUrlIsProvided()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid YouTube URL');

        $this->songService->createSongSuggestion('invalid-url');
    }

    public function testThrowsExceptionForDuplicatedSong()
    {
        Song::factory()->create(['youtube_id' => 'existing123', 'status' => SongStatus::APPROVED]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Song already exists');

        $this->songService->createSongSuggestion('https://www.youtube.com/watch?v=existing123');
    }

    public function testGetPublicSongs()
    {
        Song::factory()->count(8)->approved()->create(['play_count' => 1000]);
        Song::factory()->count(3)->pending()->create();
        Song::factory()->count(2)->rejected()->create();

        $result = $this->songService->getPublicSongs();

        $this->assertCount(5, $result['top_five']);
        $this->assertCount(3, $result['other_songs']->items());
    }

    public function testGetTopFiveSongs()
    {
        Song::factory()->count(10)->approved()->create(['play_count' => 1000]);

        $topFive = $this->songService->getTopFiveSongs();

        $this->assertCount(5, $topFive);
    }

    public function testGetOtherSongsPaginated()
    {
        Song::factory()->count(15)->approved()->create(['play_count' => 1000]);
        $topFive = $this->songService->getTopFiveSongs();
        $otherSongs = $this->songService->getOtherSongsPaginated($topFive);

        $this->assertCount(10, $otherSongs->items());
    }

    public function testGetSongById()
    {
        $song = Song::factory()->approved()->create();

        $result = $this->songService->getSongById($song->id);

        $this->assertEquals($song->id, $result->id);
    }

    public function testThrowsExceptionForNonExistentSong()
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->songService->getSongById(9999);
    }
}
