<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\GameChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GameChatController extends Controller
{
    public function __construct(private GameChat $chat) {}

    /** Salons de l'utilisateur et messages arrivés depuis `after` (interrogé régulièrement par le navigateur). */
    public function index(Request $request, Game $game): JsonResponse
    {
        return response()->json($this->chat->state($game, $request->user(), max(0, $request->integer('after'))));
    }

    public function store(Request $request, Game $game): JsonResponse
    {
        $data = $request->validate(['channel' => ['required', 'string', 'max:16'], 'body' => ['required', 'string']], [
            'body.required' => 'Écris un message.',
        ]);

        $error = $this->chat->post($game, $request->user(), $data['channel'], $data['body']);

        return $error
            ? response()->json(['message' => $error], 422)
            : response()->json(['message' => 'ok']);
    }
}
