<?php

namespace Tests\Feature\API\Admin;

use App\Enums\SongStatus;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSongControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->token = $this->admin->createToken('test-token')->plainTextToken;
    }

    public function testListSongsForAdmin()
    {
        Song::factory()->count(15)->create(['status' => SongStatus::APPROVED]);

        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->getJson('/api/admin/songs');

        $response->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'youtube_id', 'play_count']
                ],
                'links',
            ]);
    }

    public function testAllowAdminCreateSong()
    {
        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->postJson('/api/admin/songs', [
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Song created successfully'
            ])
            ->assertJsonStructure([
                'data' => ['id', 'title', 'youtube_id', 'play_count']
            ]);

        $this->assertDatabaseHas('songs', [
            'youtube_id' => 'dQw4w9WgXcQ',
        ]);
    }

    public function testAllowAdminShowSong()
    {
        $song = Song::factory()->create(['status' => SongStatus::APPROVED]);

        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->getJson("/api/admin/songs/{$song->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $song->id,
                'title' => $song->title,
                'youtube_id' => $song->youtube_id
            ]);
    }

    public function testAllowAdminUpdateSong()
    {
        $song = Song::factory()->create(['status' => SongStatus::APPROVED]);

        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->putJson("/api/admin/songs/{$song->id}", [
                'title' => 'Updated Title',
                'play_count' => 2000
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Song updated successfully',
                'data' => [
                    'title' => 'Updated Title',
                    'play_count' => 2000
                ]
            ]);

        $this->assertDatabaseHas('songs', [
            'id' => $song->id,
            'title' => 'Updated Title',
            'play_count' => 2000
        ]);
    }

    public function testAllowAdminDeleteSong()
    {
        $song = Song::factory()->create(['status' => SongStatus::APPROVED]);

        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->deleteJson("/api/admin/songs/{$song->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Song deleted successfully'
            ]);

        $this->assertDatabaseMissing('songs', ['id' => $song->id]);
    }

    public function testValidateUrlOnCreate()
    {
        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->postJson('/api/admin/songs', [
                'youtube_url' => 'invalid-url',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['youtube_url']);
    }

    public function testValidateSongDataUpdate()
    {
        $song = Song::factory()->create(['status' => SongStatus::APPROVED]);

        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->putJson("/api/admin/songs/{$song->id}", [
                'play_count' => 'not-a-number'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['play_count']);
    }

    public function testPreventDuplicatedSongs()
    {
        Song::factory()->create(['youtube_id' => 'dQw4w9WgXcQ']);

        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->postJson('/api/admin/songs', [
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Song with this YouTube ID already exists'
            ]);
    }

    public function testPreventGuestsAccessingEndpoints()
    {
        $song = Song::factory()->create(['status' => SongStatus::APPROVED]);

        $response = $this->getJson("/api/admin/songs/{$song->id}");

        $response->assertStatus(401);
    }
}
