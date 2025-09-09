<?php

namespace Tests\Unit\Models;

use App\Enums\SongStatus;
use App\Models\Song;
use Tests\TestCase;

class SongTest extends TestCase
{
    public function testIfSongGetsApproves()
    {
        $song = Song::factory()->create(['status' => SongStatus::APPROVED]);
        $this->assertTrue($song->isApproved());
    }

    public function testIfSongGetsPending()
    {
        $song = Song::factory()->create(['status' => SongStatus::PENDING]);
        $this->assertTrue($song->isPending());
    }

    public function testIfSongGetsRejected()
    {
        $song = Song::factory()->create(['status' => SongStatus::REJECTED]);
        $this->assertTrue($song->isRejected());
    }

    public function testScopeApprovedSongs()
    {
        Song::factory()->count(3)->approved()->create();
        Song::factory()->count(2)->pending()->create();

        $approved = Song::approved()->get();
        $this->assertCount(3, $approved);
    }

    public function testScopePendingSongs()
    {
        Song::factory()->count(2)->pending()->create();
        Song::factory()->count(3)->approved()->create();

        $pending = Song::pending()->get();
        $this->assertCount(2, $pending);
    }

    public function testScopeRejectedSongs()
    {
        Song::factory()->count(1)->rejected()->create();
        Song::factory()->count(4)->approved()->create();

        $rejected = Song::rejected()->get();
        $this->assertCount(1, $rejected);
    }
}
