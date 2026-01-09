<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LearningSession;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function index()
    {
        return view('home.index');
    }

    public function dashboard()
    {
        $stats = null;

        if (Auth::check()) {
            $userId = Auth::id();
            $now = Carbon::now();
            $todayStart = $now->copy()->startOfDay();
            $weekStart = $now->copy()->startOfWeek();

            $todayTotal = LearningSession::where('user_id', $userId)
                ->whereNotNull('ended_at')
                ->where('started_at', '>=', $todayStart)
                ->sum('duration') ?? 0;

            $weekTotal = LearningSession::where('user_id', $userId)
                ->whereNotNull('ended_at')
                ->where('started_at', '>=', $weekStart)
                ->sum('duration') ?? 0;

            $totalTotal = LearningSession::where('user_id', $userId)
                ->whereNotNull('ended_at')
                ->sum('duration') ?? 0;

            $todayProgramming = LearningSession::where('user_id', $userId)
                ->where('learning_type', 'programming')
                ->whereNotNull('ended_at')
                ->where('started_at', '>=', $todayStart)
                ->sum('duration') ?? 0;

            $todayEnglish = LearningSession::where('user_id', $userId)
                ->where('learning_type', 'english_word')
                ->whereNotNull('ended_at')
                ->where('started_at', '>=', $todayStart)
                ->sum('duration') ?? 0;

            $weekProgramming = LearningSession::where('user_id', $userId)
                ->where('learning_type', 'programming')
                ->whereNotNull('ended_at')
                ->where('started_at', '>=', $weekStart)
                ->sum('duration') ?? 0;

            $weekEnglish = LearningSession::where('user_id', $userId)
                ->where('learning_type', 'english_word')
                ->whereNotNull('ended_at')
                ->where('started_at', '>=', $weekStart)
                ->sum('duration') ?? 0;

            $totalProgramming = LearningSession::where('user_id', $userId)
                ->where('learning_type', 'programming')
                ->whereNotNull('ended_at')
                ->sum('duration') ?? 0;

            $totalEnglish = LearningSession::where('user_id', $userId)
                ->where('learning_type', 'english_word')
                ->whereNotNull('ended_at')
                ->sum('duration') ?? 0;

            $stats = [
                'today' => [
                    'total' => $todayTotal,
                    'programming' => $todayProgramming,
                    'english' => $todayEnglish,
                ],
                'week' => [
                    'total' => $weekTotal,
                    'programming' => $weekProgramming,
                    'english' => $weekEnglish,
                ],
                'total' => [
                    'total' => $totalTotal,
                    'programming' => $totalProgramming,
                    'english' => $totalEnglish,
                ],
            ];
        }

        return view('home.dashboard', compact('stats'));
    }
}
