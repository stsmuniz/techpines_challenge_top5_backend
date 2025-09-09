<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminSongFilterRequest;
use App\Http\Requests\AdminStoreSongRequest;
use App\Http\Requests\UpdateSongRequest;
use App\Models\Song;
use App\Services\AdminSongService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SongController extends Controller
{
    public function __construct(protected AdminSongService $adminSongService)
    {
    }

    public function index(AdminSongFilterRequest $request): JsonResponse
    {
        $songs = $this->adminSongService->getSongsByStatus($request->validated('status'));
        return response()->json($songs);
    }

    public function show(Song $song): JsonResponse
    {
        return response()->json($song);
    }

    public function store(AdminStoreSongRequest $request)
    {
        try {
            $song = $this->adminSongService->createSong($request->validated('youtube_url'));

            return response()->json([
                'message' => 'Song created successfully',
                'data' => $song
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 422);
        }
    }

    public function update(UpdateSongRequest $request, Song $song)
    {
        $updatedSong = $this->adminSongService->updateSong($song, $request->validated());
        return response()->json([
            'message' => 'Song updated successfully',
            'data' => $updatedSong
        ]);
    }

    public function destroy(Song $song): JsonResponse
    {
        $this->adminSongService->deleteSong($song);
        return response()->json(['message' => 'Song deleted successfully']);
    }
}
