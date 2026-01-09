@extends('layouts.guest')
@section('title', '英単語学習')
@section('content')

<div class="flex flex-col items-center justify-center min-h-screen">
    <x-section-header subtitle="英単語学習" />

    <div
        class="w-full max-w-4xl rounded-lg border border-white/10 bg-slate-900/70 text-gray-200 px-8 py-6 mb-6"
    >
        <div class="flex justify-between items-center mb-4">
            <div class="text-sm text-gray-400">
                学習時間: <span id="elapsed-time">00:00</span>
            </div>
            <div id="session-status" class="text-sm text-gray-400">
                未開始
            </div>
        </div>

        <div id="word-list" class="space-y-4 max-h-96 overflow-y-auto">
            @forelse($words as $word)
            <div
                class="border border-white/10 rounded-lg p-4 hover:bg-slate-800/50 transition"
            >
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="text-xl font-bold mb-2">{{ $word->word }}</div>
                        <div class="text-gray-300 mb-2">{{ $word->meaning }}</div>
                        @if($word->example_sentence)
                        <div class="text-sm text-gray-400 italic">
                            {{ $word->example_sentence }}
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="text-center text-gray-400 py-8">
                英単語が登録されていません
            </div>
            @endforelse
        </div>
    </div>

    <div class="flex flex-col sm:flex-row justify-center gap-4">
        <button
            id="start-button"
            class="flex items-center justify-center w-48 h-12 px-6 py-2 border border-gray-500 rounded bg-blue-600 hover:bg-blue-700 text-white font-medium"
        >
            学習開始
        </button>
        <button
            id="end-button"
            class="flex items-center justify-center w-48 h-12 px-6 py-2 border border-gray-500 rounded bg-red-600 hover:bg-red-700 text-white font-medium hidden"
            disabled
        >
            学習終了
        </button>
    </div>

    <div class="mt-8 text-center">
        <x-back-button
            href="{{ route('dashboard') }}"
            text="←ダッシュボードへ戻る"
        />
    </div>
</div>

<script>
    let sessionId = null;
    let startTime = null;
    let timerInterval = null;

    const startButton = document.getElementById('start-button');
    const endButton = document.getElementById('end-button');
    const sessionStatus = document.getElementById('session-status');
    const elapsedTimeElement = document.getElementById('elapsed-time');

    startButton.addEventListener('click', async function() {
        if (!@json(auth()->check())) {
            alert('ログインが必要です');
            window.location.href = '{{ route("login") }}';
            return;
        }

        try {
            const response = await fetch('{{ route("english-words.start-session") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.success) {
                sessionId = data.session_id;
                startTime = new Date(data.started_at);
                sessionStatus.textContent = '学習中';
                sessionStatus.className = 'text-sm text-green-400';

                startButton.classList.add('hidden');
                endButton.classList.remove('hidden');
                endButton.disabled = false;

                updateElapsedTime();
                timerInterval = setInterval(updateElapsedTime, 1000);
            } else {
                alert(data.message || 'セッションの開始に失敗しました');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('エラーが発生しました');
        }
    });

    endButton.addEventListener('click', async function() {
        if (!sessionId) {
            alert('セッションが見つかりません');
            return;
        }

        try {
            const response = await fetch('{{ route("english-words.end-session") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    session_id: sessionId
                })
            });

            const data = await response.json();

            if (data.success) {
                if (timerInterval) {
                    clearInterval(timerInterval);
                }

                const minutes = Math.floor(data.duration / 60);
                const seconds = data.duration % 60;
                const timeString = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

                alert(`学習を終了しました\n学習時間: ${timeString}`);

                sessionId = null;
                startTime = null;
                sessionStatus.textContent = '未開始';
                sessionStatus.className = 'text-sm text-gray-400';
                elapsedTimeElement.textContent = '00:00';

                startButton.classList.remove('hidden');
                endButton.classList.add('hidden');
                endButton.disabled = true;
            } else {
                alert(data.message || 'セッションの終了に失敗しました');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('エラーが発生しました');
        }
    });

    function updateElapsedTime() {
        if (!startTime) return;

        const now = new Date();
        const elapsed = Math.floor((now - startTime) / 1000);
        const minutes = Math.floor(elapsed / 60);
        const seconds = elapsed % 60;
        const timeString = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        elapsedTimeElement.textContent = timeString;
    }
</script>

@endsection

