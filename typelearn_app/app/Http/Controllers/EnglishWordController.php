<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EnglishWord;
use App\Models\LearningSession;
use Illuminate\Support\Facades\Auth;

class EnglishWordController extends Controller
{
    public function index()
    {
        $words = EnglishWord::orderBy('word')->get();
        return view('english-words.index', compact('words'));
    }

    public function startSession(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'ログインが必要です'
            ], 401);
        }

        $session = LearningSession::create([
            'user_id' => Auth::id(),
            'learning_type' => 'english_word',
            'started_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'session_id' => $session->id,
            'started_at' => $session->started_at->toIso8601String(),
        ]);
    }

    public function endSession(Request $request)
    {
        $request->validate([
            'session_id' => 'required|exists:learning_sessions,id',
        ]);

        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'ログインが必要です'
            ], 401);
        }

        $session = LearningSession::where('id', $request->session_id)
            ->where('user_id', Auth::id())
            ->where('learning_type', 'english_word')
            ->whereNull('ended_at')
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'セッションが見つかりません'
            ], 404);
        }

        $endedAt = now();
        $duration = $endedAt->diffInSeconds($session->started_at);

        $session->update([
            'ended_at' => $endedAt,
            'duration' => $duration,
        ]);

        return response()->json([
            'success' => true,
            'duration' => $duration,
            'message' => '学習セッションを終了しました',
        ]);
    }
}

