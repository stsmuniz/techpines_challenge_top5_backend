<?php

namespace Database\Seeders;

use App\Enums\SongStatus;
use App\Models\Song;
use App\Models\Suggestion;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
        ]);

        // Criar músicas de exemplo
        Song::factory()->create([
            'title' => 'Pagode em Brasília',
            'youtube_id' => 'dQw4w9WgXcQ',
            'play_count' => 15000,
            'status' => SongStatus::APPROVED
        ]);

        Song::factory()->create([
            'title' => 'Boi Soberano',
            'youtube_id' => 'abc123def45',
            'play_count' => 12000,
            'status' => SongStatus::APPROVED
        ]);

        Song::factory()->create([
            'title' => 'Rei do Gado',
            'youtube_id' => 'ghi789jkl01',
            'play_count' => 10000,
            'status' => SongStatus::APPROVED
        ]);

        Song::factory()->create([
            'title' => 'Fleur de Lys',
            'youtube_id' => 'mno234pqr67',
            'play_count' => 8000,
            'status' => SongStatus::APPROVED
        ]);

        Song::factory()->create([
            'title' => 'Romaria',
            'youtube_id' => 'stu890vwx23',
            'play_count' => 6000,
            'status' => SongStatus::APPROVED
        ]);

        // Criar algumas músicas para testes
        Song::factory()->count(20)->create();

        // criar algumas músicas pendentes
        Song::factory()->count(5)->create(['status' => SongStatus::PENDING]);
    }
}
