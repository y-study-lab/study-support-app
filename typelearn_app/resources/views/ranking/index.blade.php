@extends('layouts.guest')
@section('title', 'ランキング')
@section('content')

<div class="flex flex-col items-center justify-center min-h-screen mb-10">
    <x-section-header
        subtitle="ランキング"
        description="テンプレート問題のランキング（ユーザーの総合成績順）"
    />

    <div class="w-full max-w-4xl flex flex-col gap-6">
        <!-- フィルター -->
        <div class="rounded-lg border border-white/10 bg-slate-900/70 text-gray-200 p-4">
            <form method="GET" action="{{ route('ranking.index') }}" class="flex flex-col md:flex-row gap-4 items-end">
                <div class="flex-1">
                    <label class="block text-sm text-gray-400 mb-2">カテゴリ</label>
                    <select name="category_id" class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded text-white">
                        <option value="">全て</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ $selectedCategoryId == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1">
                    <label class="block text-sm text-gray-400 mb-2">難易度</label>
                    <select name="difficulty" class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded text-white">
                        <option value="">全て</option>
                        <option value="easy" {{ $selectedDifficulty == 'easy' ? 'selected' : '' }}>初級</option>
                        <option value="medium" {{ $selectedDifficulty == 'medium' ? 'selected' : '' }}>中級</option>
                        <option value="hard" {{ $selectedDifficulty == 'hard' ? 'selected' : '' }}>上級</option>
                    </select>
                </div>
                <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 rounded text-white font-semibold">
                    絞り込み
                </button>
                <a href="{{ route('ranking.index') }}" class="px-6 py-2 bg-gray-600 hover:bg-gray-700 rounded text-white font-semibold">
                    リセット
                </a>
            </form>
        </div>

        <!-- 現在のユーザーのランキング -->
        @auth
            @if($currentUserRanking)
                <div class="rounded-lg border-2 border-yellow-500 bg-gradient-to-r from-yellow-900/40 to-yellow-800/30 text-gray-200 p-5 shadow-lg">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="text-2xl"></span>
                        <div class="font-bold text-lg text-yellow-400">あなたのランキング</div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                        <div class="bg-slate-800/50 rounded-lg p-3">
                            <div class="text-gray-400 text-xs mb-1">順位</div>
                            <div class="text-3xl font-bold text-yellow-400">{{ $currentUserRanking['rank'] }}<span class="text-lg">位</span></div>
                        </div>
                        <div class="bg-slate-800/50 rounded-lg p-3">
                            <div class="text-gray-400 text-xs mb-1">正解数</div>
                            <div class="text-2xl font-bold text-green-400">{{ $currentUserRanking['correct_answers'] }}<span class="text-sm text-gray-400 ml-1">問</span></div>
                        </div>
                        <div class="bg-slate-800/50 rounded-lg p-3">
                            <div class="text-gray-400 text-xs mb-1">正解率</div>
                            <div class="text-2xl font-bold {{ $currentUserRanking['accuracy'] >= 80 ? 'text-green-400' : ($currentUserRanking['accuracy'] >= 60 ? 'text-yellow-400' : 'text-gray-400') }}">
                                {{ $currentUserRanking['accuracy'] }}<span class="text-sm text-gray-400 ml-1">%</span>
                            </div>
                        </div>
                        <div class="bg-slate-800/50 rounded-lg p-3">
                            <div class="text-gray-400 text-xs mb-1">平均時間</div>
                            <div class="text-2xl font-bold text-blue-400">{{ $currentUserRanking['avg_time'] }}<span class="text-sm text-gray-400 ml-1">秒</span></div>
                        </div>
                        <div class="bg-slate-800/50 rounded-lg p-3">
                            <div class="text-gray-400 text-xs mb-1">解答数</div>
                            <div class="text-2xl font-bold text-gray-300">{{ $currentUserRanking['total_answers'] }}<span class="text-sm text-gray-400 ml-1">問</span></div>
                        </div>
                    </div>
                </div>
            @else
                <div class="rounded-lg border border-white/10 bg-slate-900/70 text-gray-200 p-6 text-center">
                    <p class="text-gray-300 mb-2">まだテンプレート問題に解答していません。</p>
                    <p class="text-sm text-gray-400">練習を始めてランキングに参加しましょう！</p>
                    <p class="text-xs text-gray-500 mt-2">※ 一回の練習セッションでの最高スコアがランキングに反映されます</p>
                </div>
            @endif
        @endauth

        <!-- ランキングテーブル -->
        <div class="rounded-lg border border-white/10 bg-slate-900/70 text-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-white/10 font-bold text-lg bg-slate-800/50">
                <span class="text-yellow-400">🏆</span> ランキング TOP 100
            </div>
            <div class="overflow-x-auto">
                <!-- ヘッダー -->
                <div class="flex items-center gap-4 px-6 py-4 text-sm font-bold text-gray-300 bg-slate-800/30 border-b border-white/10 min-w-[800px]">
                    <div class="w-20 flex-shrink-0">順位</div>
                    <div class="flex-1 min-w-[150px]">ユーザー名</div>
                    <div class="w-24 text-center flex-shrink-0">正解数</div>
                    <div class="w-24 text-center flex-shrink-0">正解率</div>
                    <div class="w-28 text-center flex-shrink-0">平均時間</div>
                    <div class="w-24 text-center flex-shrink-0">解答数</div>
                </div>
                
                <!-- ランキング行 -->
                <div class="divide-y divide-white/5">
                    @forelse($rankings as $ranking)
                        @php
                            $isTop3 = $ranking['rank'] <= 3;
                            $isCurrentUser = auth()->check() && $ranking['user_id'] == auth()->id();
                            $bgClass = '';
                            if ($isCurrentUser) {
                                $bgClass = 'bg-yellow-900/30 border-l-4 border-yellow-500';
                            } elseif ($isTop3) {
                                $bgClass = 'bg-slate-800/40';
                            } elseif ($loop->index % 2 == 0) {
                                $bgClass = 'bg-slate-800/20';
                            }
                        @endphp
                        <div class="flex items-center gap-4 px-6 py-3 text-sm hover:bg-slate-800/50 transition-colors {{ $bgClass }} min-w-[800px]">
                            <!-- 順位 -->
                            <div class="w-20 flex-shrink-0 flex items-center gap-2">
                                @if($isTop3)
                                    <span class="text-3xl">
                                        @if($ranking['rank'] == 1) 🥇
                                        @elseif($ranking['rank'] == 2) 🥈
                                        @elseif($ranking['rank'] == 3) 🥉
                                        @endif
                                    </span>
                                    <span class="text-xl font-bold text-yellow-400">{{ $ranking['rank'] }}</span>
                                @else
                                    <span class="w-8 h-8 flex items-center justify-center rounded-full bg-slate-700/50 font-bold text-gray-300">
                                        {{ $ranking['rank'] }}
                                    </span>
                                @endif
                            </div>
                            
                            <!-- ユーザー名 -->
                            <div class="flex-1 min-w-[150px] flex items-center">
                                <span class="font-semibold text-base {{ $isCurrentUser ? 'text-yellow-400' : ($isTop3 ? 'text-yellow-300' : 'text-gray-200') }}">
                                    {{ $ranking['user_name'] }}
                                </span>
                                @if($isCurrentUser)
                                    <span class="ml-2 text-xs bg-yellow-500/20 text-yellow-400 px-2 py-0.5 rounded">あなた</span>
                                @endif
                            </div>
                            
                            <!-- 正解数 -->
                            <div class="w-24 text-center flex-shrink-0">
                                <span class="font-bold text-lg text-green-400">{{ $ranking['correct_answers'] }}</span>
                                <span class="text-gray-400 text-xs ml-1">問</span>
                            </div>
                            
                            <!-- 正解率 -->
                            <div class="w-24 text-center flex-shrink-0">
                                <span class="font-bold text-base {{ $ranking['accuracy'] >= 80 ? 'text-green-400' : ($ranking['accuracy'] >= 60 ? 'text-yellow-400' : 'text-gray-400') }}">
                                    {{ $ranking['accuracy'] }}%
                                </span>
                            </div>
                            
                            <!-- 平均時間 -->
                            <div class="w-28 text-center flex-shrink-0">
                                <span class="font-semibold text-base text-blue-400">{{ $ranking['avg_time'] }}</span>
                                <span class="text-gray-400 text-xs ml-1">秒</span>
                            </div>
                            
                            <!-- 解答数 -->
                            <div class="w-24 text-center flex-shrink-0">
                                <span class="font-medium text-gray-300">{{ $ranking['total_answers'] }}</span>
                                <span class="text-gray-500 text-xs ml-1">問</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-gray-400 py-12 px-6">
                            <p class="text-lg mb-2">まだランキングデータがありません。</p>
                            <p class="text-sm">タイピング練習を始めてランキングに参加しましょう！</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- 注意事項 -->
        <div class="rounded-lg border border-blue-500/50 bg-blue-900/20 text-gray-200 p-4">
            <p class="text-sm text-gray-300">
                ※ このランキングはテンプレート問題のみを対象としています。<br>
                ※ ユーザーの総合成績（累積スコア）でランキングしています。<br>
                ※ 順位は正解数の多い順、同じ場合は平均時間の短い順で決定されます。
            </p>
        </div>

        <!-- ボタン -->
        <div class="flex justify-center gap-4">
            <x-button
                href="{{ route('typing.index') }}"
                text="タイピング練習"
            />
            <x-button href="{{ route('dashboard') }}" text="ダッシュボードへ" />
        </div>
    </div>
</div>

@endsection

