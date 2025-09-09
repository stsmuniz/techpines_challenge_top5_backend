<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSongRequest;
use App\Services\SongService;
use Illuminate\Http\JsonResponse;

class SongController extends Controller
{
    public function __construct(
        protected SongService $songService
    ) {}

    public function index(): JsonResponse
    {
        $songs = $this->songService->getPublicSongs();
        return response()->json([
            'top_five' => $songs['top_five'],
            'other_songs' => $songs['other_songs']
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $song = $this->songService->getSongById($id);
        return response()->json($song);
    }

    public function store(StoreSongRequest $request): JsonResponse
    {
        try {
            $song = $this->songService->createSongSuggestion($request->input('youtube_url'));
            return response()->json([
                'message' => 'Song suggestion submitted successfully',
                'data' => $song
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 422);
        }
    }
}
