<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Answer;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RankingController extends Controller
{
    /**
     * ランキング一覧を表示
     * テンプレート問題のみを対象とする
     * ユーザーの総合成績（累積スコア）でランキング
     */
    public function index(Request $request)
    {
        // カテゴリと難易度のフィルター
        $categoryId = $request->query('category_id') ?? $request->query('category');
        $difficulty = $request->query('difficulty');

        // テンプレート問題のみを対象とした回答データを取得
        $query = Answer::query()
            ->join('questions', 'answers.question_id', '=', 'questions.id')
            ->where('questions.is_template', true)
            ->select(
                'answers.user_id',
                DB::raw('COUNT(*) as total_answers'),
                DB::raw('SUM(CASE WHEN answers.is_correct = 1 THEN 1 ELSE 0 END) as correct_answers'),
                DB::raw('AVG(answers.time_taken) as avg_time'),
                DB::raw('SUM(answers.time_taken) as total_time')
            )
            ->groupBy('answers.user_id');

        // カテゴリでフィルター
        if ($categoryId) {
            $query->where('questions.category_id', $categoryId);
        }

        // 難易度でフィルター
        if ($difficulty && in_array($difficulty, ['easy', 'medium', 'hard'])) {
            $query->where('questions.difficulty', $difficulty);
        }

        // ランキングデータを取得（正解数でソート）
        $rankings = $query
            ->orderByDesc('correct_answers')
            ->orderBy('avg_time')
            ->limit(100)
            ->get()
            ->map(function ($item) {
                $user = User::find($item->user_id);
                return [
                    'user_id' => $item->user_id,
                    'user_name' => $user ? $user->name : '削除されたユーザー',
                    'total_answers' => (int) $item->total_answers,
                    'correct_answers' => (int) $item->correct_answers,
                    'accuracy' => $item->total_answers > 0 
                        ? round(($item->correct_answers / $item->total_answers) * 100, 1) 
                        : 0,
                    'avg_time' => round((float) $item->avg_time, 1),
                    'total_time' => (int) $item->total_time,
                ];
            })
            ->values();

        // ランキング順位を追加
        $rankings = $rankings->map(function ($item, $index) {
            $item['rank'] = $index + 1;
            return $item;
        });

        // カテゴリ一覧を取得（フィルター用）
        $categories = Category::all();

        // 現在のユーザーのランキング位置を取得（フィルター条件と同じ条件で）
        $currentUserRank = null;
        if (auth()->check()) {
            $currentUserId = auth()->id();
            $userRanking = $rankings->firstWhere('user_id', $currentUserId);
            if ($userRanking) {
                $currentUserRank = $userRanking;
            } else {
                // ランキング外の場合、同じフィルター条件で自分の位置を探す
                $userRankingQuery = Answer::query()
                    ->join('questions', 'answers.question_id', '=', 'questions.id')
                    ->where('questions.is_template', true)
                    ->where('answers.user_id', $currentUserId);

                // フィルター条件を適用
                if ($categoryId) {
                    $userRankingQuery->where('questions.category_id', $categoryId);
                }
                if ($difficulty && in_array($difficulty, ['easy', 'medium', 'hard'])) {
                    $userRankingQuery->where('questions.difficulty', $difficulty);
                }

                $userStats = $userRankingQuery
                    ->select(
                        DB::raw('COUNT(*) as total_answers'),
                        DB::raw('SUM(CASE WHEN answers.is_correct = 1 THEN 1 ELSE 0 END) as correct_answers'),
                        DB::raw('AVG(answers.time_taken) as avg_time')
                    )
                    ->first();

                if ($userStats && $userStats->total_answers > 0) {
                    // 同じ条件で全ユーザーのランキングを取得して順位を計算
                    $allRankingsForRank = Answer::query()
                        ->join('questions', 'answers.question_id', '=', 'questions.id')
                        ->where('questions.is_template', true)
                        ->select(
                            'answers.user_id',
                            DB::raw('COUNT(*) as total_answers'),
                            DB::raw('SUM(CASE WHEN answers.is_correct = 1 THEN 1 ELSE 0 END) as correct_answers'),
                            DB::raw('AVG(answers.time_taken) as avg_time')
                        )
                        ->groupBy('answers.user_id');

                    // フィルター条件を適用
                    if ($categoryId) {
                        $allRankingsForRank->where('questions.category_id', $categoryId);
                    }
                    if ($difficulty && in_array($difficulty, ['easy', 'medium', 'hard'])) {
                        $allRankingsForRank->where('questions.difficulty', $difficulty);
                    }

                    $allRankings = $allRankingsForRank
                        ->orderByDesc('correct_answers')
                        ->orderBy('avg_time')
                        ->get();

                    $userIndex = $allRankings->search(function ($item) use ($currentUserId) {
                        return $item->user_id == $currentUserId;
                    });

                    if ($userIndex !== false) {
                        $user = User::find($currentUserId);
                        $currentUserRank = [
                            'user_id' => $currentUserId,
                            'user_name' => $user ? $user->name : '削除されたユーザー',
                            'total_answers' => (int) $userStats->total_answers,
                            'correct_answers' => (int) $userStats->correct_answers,
                            'accuracy' => round(($userStats->correct_answers / $userStats->total_answers) * 100, 1),
                            'avg_time' => round((float) $userStats->avg_time, 1),
                            'rank' => $userIndex + 1,
                        ];
                    }
                }
            }
        }

        return view('ranking.index', [
            'rankings' => $rankings,
            'categories' => $categories,
            'currentUserRanking' => $currentUserRank,
            'selectedCategoryId' => $categoryId,
            'selectedDifficulty' => $difficulty,
        ]);
    }
}
