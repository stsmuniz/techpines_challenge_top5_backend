<?php

namespace App\Models;

use App\Enums\SongStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Song extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'youtube_id',
        'play_count',
        'status',
    ];

    protected $casts = [
        'play_count' => 'integer',
    ];

    public function scopeApproved($query)
    {
        return $query->where('status', SongStatus::APPROVED);
    }

    public function scopePending($query)
    {
        return $query->where('status', SongStatus::PENDING);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', SongStatus::REJECTED);
    }

    public function isApproved(): bool
    {
        return $this->status === SongStatus::APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === SongStatus::PENDING;
    }

    public function isRejected(): bool
    {
        return $this->status === SongStatus::REJECTED;
    }
}
