<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\Song;
use App\Enums\SongStatus;
use App\Services\AdminSongService;
use App\Services\YouTubeService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AdminSongServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AdminSongService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AdminSongService();
    }

    public function testGetSongsWithoutStatusFilter()
    {
        // Criar pelo menos uma música para garantir que a query retorne algo
        $song = Song::factory()->create();

        $result = $this->service->getSongsByStatus();

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertTrue($result->count() > 0);
    }

    public function testGetSongsWithInvalidStatusFilter()
    {
        Song::factory()->count(3)->create();

        // Status inválido que não está no Enum
        $result = $this->service->getSongsByStatus('INVALID_STATUS');

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(3, $result->items()); // Deve retornar todas as músicas
    }

    public function testGetSongsWithValidStatusFilter()
    {
        // Criar músicas com status diferentes
        $approvedSongs = Song::factory()->count(2)->approved()->create();
        Song::factory()->count(1)->pending()->create();
        Song::factory()->count(1)->rejected()->create();

        // Filtrar apenas por APPROVED
        $result = $this->service->getSongsByStatus(SongStatus::APPROVED->value());

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(2, $result->items()); // Apenas as aprovadas
        $this->assertEquals(SongStatus::APPROVED->value(), $result->items()[0]->status);
    }

    public function testThrowsExceptionForInvalidYouTubeUrl()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid YouTube URL');

        $this->service->createSong('invalid-url');
    }

    public function testCanApproveSong()
    {
        $song = Song::factory()->create([
            'status' => SongStatus::PENDING->value()
        ]);

        $updatedSong = $this->service->approveSong($song);

        $this->assertEquals(SongStatus::APPROVED->value(), $updatedSong->status);
    }

    public function testCanRejectSong()
    {
        $song = Song::factory()->create([
            'status' => SongStatus::PENDING->value()
        ]);

        $updatedSong = $this->service->rejectSong($song);

        $this->assertEquals(SongStatus::REJECTED->value(), $updatedSong->status);
    }

    public function testThrowsExceptionForDuplicateYouTubeId()
    {
        $this->mock(YouTubeService::class, function ($mock) {
            $mock->shouldReceive('extractYouTubeId')
                ->andReturn('ewndA-tF_Ao');
            $mock->shouldReceive('getVideoInfo')
                ->andReturn(['title' => 'Test Song', 'view_count' => 100]);
        });

        // Criar primeira música
        Song::factory()->create(['youtube_id' => 'ewndA-tF_Ao']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Song with this YouTube ID already exists');

        $this->service->createSong('https://youtube.com/watch?v=ewndA-tF_Ao');
    }
}
