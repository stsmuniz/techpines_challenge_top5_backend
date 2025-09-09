<?php

use App\Enums\SongStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('songs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('youtube_id')->unique();
            $table->integer('play_count')->default(0);
            $table->enum('status', SongStatus::cases())->default(SongStatus::PENDING->value());
            $table->timestamps();

            $table->index('play_count');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('songs');
    }
};
