@extends('layouts.guest') @section('title', 'TypeLearnゲストダッシュボード')
@section('content')

<div class="flex flex-col items-center justify-center min-h-screen mb-10">
    @auth
    <x-section-header
        subtitle="{{ Auth::user()->name }} さん"
        description="ようこそ！"
    />
@else
    <x-section-header
        subtitle="ゲストモード"
        description="ログインせずにタイピング練習を楽しめます"
    />
@endauth

    @auth
    @if($stats)
    <div class="w-full max-w-4xl mt-8 mb-8">
        <div class="rounded-lg border border-white/10 bg-slate-900/70 text-gray-200 px-8 py-6">
            <div class="text-xl font-bold mb-6">学習時間統計</div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="text-center">
                    <div class="text-3xl font-bold mb-2">{{ sprintf('%02d:%02d', floor($stats['today']['total'] / 3600), floor(($stats['today']['total'] % 3600) / 60)) }}</div>
                    <div class="text-sm text-gray-400">今日</div>
                    <div class="text-xs text-gray-500 mt-2">
                        プログラミング: {{ sprintf('%02d:%02d', floor($stats['today']['programming'] / 3600), floor(($stats['today']['programming'] % 3600) / 60)) }}<br>
                        英単語: {{ sprintf('%02d:%02d', floor($stats['today']['english'] / 3600), floor(($stats['today']['english'] % 3600) / 60)) }}
                    </div>
                </div>
                <div class="text-center">
                    <div class="text-3xl font-bold mb-2">{{ sprintf('%02d:%02d', floor($stats['week']['total'] / 3600), floor(($stats['week']['total'] % 3600) / 60)) }}</div>
                    <div class="text-sm text-gray-400">今週</div>
                    <div class="text-xs text-gray-500 mt-2">
                        プログラミング: {{ sprintf('%02d:%02d', floor($stats['week']['programming'] / 3600), floor(($stats['week']['programming'] % 3600) / 60)) }}<br>
                        英単語: {{ sprintf('%02d:%02d', floor($stats['week']['english'] / 3600), floor(($stats['week']['english'] % 3600) / 60)) }}
                    </div>
                </div>
                <div class="text-center">
                    <div class="text-3xl font-bold mb-2">{{ sprintf('%02d:%02d', floor($stats['total']['total'] / 3600), floor(($stats['total']['total'] % 3600) / 60)) }}</div>
                    <div class="text-sm text-gray-400">累計</div>
                    <div class="text-xs text-gray-500 mt-2">
                        プログラミング: {{ sprintf('%02d:%02d', floor($stats['total']['programming'] / 3600), floor(($stats['total']['programming'] % 3600) / 60)) }}<br>
                        英単語: {{ sprintf('%02d:%02d', floor($stats['total']['english'] / 3600), floor(($stats['total']['english'] % 3600) / 60)) }}
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
    @endauth

    <div class="flex gap-4 flex-col">
        <x-button href="{{ route('typing.index') }}" text="タイピング練習" />
        @auth
        <x-button href="{{ route('english-words.index') }}" text="英単語学習" />
        <x-button href="{{ route('ranking.index') }}" text="ランキング" />
        <x-button href="{{ route('questions.list') }}" text="問題を管理" />
        <x-button href="{{ route('typing.history') }}" text="学習履歴" />
        @endauth
    </div>

    <!-- 注意事項 -->
    <div class="mt-8 text-center">
        @guest
        <p class="text-gray-600 dark:text-gray-500 text-xs mb-4">
            ※ ゲストモードでは練習データは保存されません
        </p>
        <p class="text-gray-600 dark:text-gray-500 text-xs mb-6">
            ※ より多くの機能を利用するにはログインしてください
        </p>
        @endguest
    </div>

    <x-back-button
        href="{{ route('home.index') }}"
        text="←トップページへ戻る"
    />
</div>
@endsection
