// ========================================
// タイピング練習アプリ - メインJavaScript
// ========================================

// ========================================
// グローバル変数
// ========================================

/**
 * 練習の進行状況を管理するデータ
 * - currentQuestion: 現在の問題番号（1から開始）
 * - totalQuestions: 総問題数（5問で固定）
 * - correctCount: 正解数
 * - startTime: 練習開始時刻
 */
let progressData = {
    currentQuestion: 1,
    totalQuestions: 5,
    correctCount: 0,
    startTime: Date.now(),
};

// 解いた問題の一時保存用（結果画面で表示する）
let solvedList = [];

// ========================================
// 初期化処理
// ========================================

/**
 * ページ読み込み完了時の処理
 * - ボタンのイベントリスナー設定
 * - 進行状況の初期化
 * - 時間更新の開始
 * - エンターキーの設定
 */
document.addEventListener("DOMContentLoaded", function () {
    // ========================================
    // ボタンのイベントリスナー設定
    // ========================================

    // チェックボタン：回答を送信して採点
    const checkButton = document.getElementById("check-button");
    if (checkButton) {
        checkButton.addEventListener("click", function (e) {
            e.preventDefault();
            submitAnswer();
        });
    }

    // スキップボタン：現在の問題をスキップ
    const skipButton = document.getElementById("skip-button");
    if (skipButton) {
        skipButton.addEventListener("click", function (e) {
            e.preventDefault();
            skipQuestion();
        });
    }

    // ヒントボタン：ヒントの表示/非表示切り替え
    const hintButton = document.getElementById("hint-button");
    if (hintButton) {
        hintButton.addEventListener("click", function (e) {
            e.preventDefault();
            showHint();
        });
    }

    // ========================================
    // 初期化処理
    // ========================================

    // 進行状況の初期化
    initializeProgress();

    // 1秒ごとに経過時間を更新
    setInterval(updateElapsedTime, 1000);

    // ========================================
    // エンターキーの設定
    // ========================================

    // エンターキーでチェックボタンを実行
    const answerInput = document.getElementById("answer-input");
    if (answerInput) {
        answerInput.addEventListener("keypress", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                // チェックボタンが無効化されている場合は処理をスキップ
                const checkButton = document.getElementById("check-button");
                if (checkButton && !checkButton.disabled) {
                    submitAnswer();
                }
            }
        });
    }
});

// ========================================
// 進行状況管理
// ========================================

/**
 * 進行状況の初期化
 * - 開始時刻を現在時刻に設定
 * - 画面表示を更新
 */
function initializeProgress() {
    progressData.startTime = Date.now();
    updateProgressDisplay();
}

/**
 * 進行状況の表示を更新
 * - 問題番号、総問題数、正解数を画面に反映
 * - 経過時間も同時に更新
 */
function updateProgressDisplay() {
    document.getElementById("current-question").textContent =
        progressData.currentQuestion;
    document.getElementById("total-questions").textContent =
        progressData.totalQuestions;
    document.getElementById("correct-count").textContent =
        progressData.correctCount;
    updateElapsedTime();
}

/**
 * 経過時間を更新
 * - 開始時刻からの経過時間を計算
 * - 分:秒形式で画面に表示
 */
function updateElapsedTime() {
    const elapsed = Math.floor((Date.now() - progressData.startTime) / 1000);
    const minutes = Math.floor(elapsed / 60);
    const seconds = elapsed % 60;
    const timeString = `${minutes.toString().padStart(2, "0")}:${seconds
        .toString()
        .padStart(2, "0")}`;
    document.getElementById("elapsed-time").textContent = timeString;
}

// ========================================
// 回答処理
// ========================================

/**
 * 回答送信処理
 * - ユーザーの回答をサーバーに送信
 * - 正解/不正解の判定結果を表示
 * - 正解の場合は次の問題へ、不正解の場合は同じ問題で継続
 */
function submitAnswer() {
    // ========================================
    // 入力値の取得と検証
    // ========================================

    const answerText = document.getElementById("answer-input").value;
    const questionId = document.getElementById("question-id").value;
    const startTime = parseInt(document.getElementById("start-time").value);

    // 回答が空の場合は処理を中断
    if (!answerText.trim()) {
        alert("回答を入力してください");
        return;
    }

    // 回答にかかった時間を計算
    const timeTaken = Math.floor((Date.now() - startTime) / 1000);

    // ========================================
    // サーバーへの回答送信
    // ========================================

    fetch("/typing/check-answer", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
                .content,
        },
        body: JSON.stringify({
            question_id: questionId,
            answer_text: answerText,
            time_taken: timeTaken,
        }),
    })
        .then((response) => response.json())
        .then((data) => {
            // 結果を画面に表示
            showResult(data);

            // ボタン連打防止
            const checkButton = document.getElementById("check-button");
            if (checkButton) {
                checkButton.disabled = true;
                checkButton.textContent = data.is_correct ? "正解！" : "不正解";
            }

            // 正解数カウント
            const qEl = document.querySelector(".text-lg");
            const questionText = qEl ? qEl.textContent : "";
            addSolvedQuestion(questionText, data.correct_answer, data.is_correct, answerText);
            if (data.is_correct) progressData.correctCount++;

            // 次の問題へ自動で進む（正解/不正解どちらでも）
            const proceed = () => {
                if (progressData.currentQuestion >= progressData.totalQuestions) {
                    saveTypingResult();
                    updateProgressDisplay();
                    window.location.href = "/typing/result";
                } else {
                    progressData.currentQuestion++;
                    updateProgressDisplay();
                    resetHintButton();
                    loadNextQuestion();
                }
            };

            setTimeout(proceed, 1000);
        })
        .catch((error) => {
            console.error("Error:", error);
            alert("通信エラーが発生しました");
        });
}
function resetHintButton() {
    const hintCard = document.getElementById("hint-card");
    const hintButton = document.getElementById("hint-button");

    if (hintCard && hintButton) {
        hintCard.classList.add("hidden");
        hintButton.textContent = "ヒントを見る";
    }
}


// ========================================
// 次の問題の読み込み
// ========================================

/**
 * 次の問題を読み込む
 * - 現在の問題ID、カテゴリー、難易度をサーバーに送信
 * - 次の問題の情報を取得して画面を更新
 */
function loadNextQuestion() {
    // ========================================
    // 問題数の上限チェック
    // ========================================

    // 5問目を解き終わった後に結果画面へ移動
    if (progressData.currentQuestion > progressData.totalQuestions) {
        window.location.href = "/typing/result";
        return;
    }

    // ========================================
    // 次の問題の要求データ準備
    // ========================================

    const currentQuestionId = document.getElementById("question-id").value;

    // 現在のカテゴリーと難易度を取得（隠しフィールドから）
    const categoryName = document.getElementById("current-category")?.value;
    const difficulty = document.getElementById("current-difficulty")?.value;

    // ========================================
    // サーバーから次の問題を取得
    // ========================================

    fetch("/typing/get-next-question", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
                .content,
        },
        body: JSON.stringify({
            current_question_id: currentQuestionId,
            category_name: categoryName,
            difficulty: difficulty,
            is_my: document.getElementById('is-my')?.value === '1' ? 1 : 0,
        }),
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                // 次の問題取得成功：画面を更新
                updateQuestionDisplay(data.question);
            } else {
                // 次の問題取得失敗：エラーメッセージを表示
                alert(data.message);
            }
        })
        .catch((error) => {
            console.error("Error:", error);
            alert("次の問題の読み込みに失敗しました");
        });
}

// ========================================
// 問題表示の更新
// ========================================

/**
 * 問題表示を更新
 * - 新しい問題の内容を画面に反映
 * - 入力フィールドやボタンの状態をリセット
 * - 進行状況を更新
 */
function updateQuestionDisplay(question) {
    // ========================================
    // 問題内容の更新
    // ========================================

    // 問題テキストを更新
    const questionTextElement = document.querySelector(".text-lg");
    if (questionTextElement) {
        questionTextElement.textContent = question.content;
    }

    // カテゴリー名を更新
    const categoryElements = document.querySelectorAll(
        ".text-xs.tracking-widest.text-gray-400"
    );
    if (categoryElements.length > 0) {
        categoryElements[0].textContent = `カテゴリ: ${question.category_name}`;
    }

    // 難易度を更新
    if (categoryElements.length > 1) {
        categoryElements[1].innerHTML = `難易度: ${question.difficulty_name}`;
    }

    // ========================================
    // フォーム要素のリセット
    // ========================================

    // 問題IDを更新
    document.getElementById("question-id").value = question.id;

    // 開始時間をリセット
    document.getElementById("start-time").value = Date.now();

    // 入力フィールドをクリア
    document.getElementById("answer-input").value = "";

    // ========================================
    // UI要素のリセット
    // ========================================

    // 結果メッセージを非表示
    const resultDiv = document.getElementById("result-message");
    if (resultDiv) {
        resultDiv.classList.add("hidden");
    }

    // ヒントカードを非表示
    const hintCard = document.getElementById("hint-card");
    if (hintCard) {
        hintCard.classList.add("hidden");
    }

    // チェックボタンを再度有効化
    const checkButton = document.getElementById("check-button");
    if (checkButton) {
        checkButton.disabled = false;
        checkButton.textContent = "チェック";
    }

    // ========================================
    // 進行状況の更新
    // ========================================

    // 進行状況を更新
    updateProgressDisplay();
}

// ========================================
// スキップ処理
// ========================================

/**
 * 問題をスキップ
 * - 現在の問題をスキップして次の問題へ
 */
function skipQuestion() {
    const questionId = document.getElementById("question-id").value;
    const startTime = parseInt(document.getElementById("start-time").value);
    const timeTaken = Math.floor((Date.now() - startTime) / 1000);

    fetch("/typing/check-answer", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({
            question_id: questionId,
            answer_text: "__SKIPPED__",
            time_taken: timeTaken,
        }),
    })
        .then((response) => response.json())
        .then((data) => {
            const qEl = document.querySelector(".text-lg");
            const questionText = qEl ? qEl.textContent : "";
            addSolvedQuestion(questionText, data.correct_answer, false, "__SKIPPED__");

            const proceed = () => {
                if (progressData.currentQuestion >= progressData.totalQuestions) {
                    saveTypingResult();
                    updateProgressDisplay();
                    window.location.href = "/typing/result";
                } else {
                    progressData.currentQuestion++;
                    updateProgressDisplay();
                    resetHintButton();
                    loadNextQuestion();
                }
            };

            proceed();
        })
        .catch(() => {
            // 通信に失敗した場合でも先に進める
            const qEl = document.querySelector(".text-lg");
            const questionText = qEl ? qEl.textContent : "";
            addSolvedQuestion(questionText, "", false, "__ERROR__");
            if (progressData.currentQuestion >= progressData.totalQuestions) {
                saveTypingResult();
                window.location.href = "/typing/result";
            } else {
                progressData.currentQuestion++;
                updateProgressDisplay();
                loadNextQuestion();
            }
        });
}

// ========================================
// UI表示・操作
// ========================================

/**
 * 結果表示
 * - 正解/不正解の結果を画面に表示
 * - 正解時は青い枠線、不正解時は赤い枠線
 */
function showResult(data) {
    const resultDiv = document.getElementById("result-message");
    if (resultDiv) {
        resultDiv.textContent = data.message;
        resultDiv.className = data.is_correct
            ? "w-full max-w-4xl mt-4 mb-6 text-center text-lg font-semibold p-4 rounded-lg border-2 border-blue-500 bg-blue-900/20 text-blue-200"
            : "w-full max-w-4xl mt-4 mb-6 text-center text-lg font-semibold p-4 rounded-lg border-2 border-red-500 bg-red-900/20 text-red-200";
        resultDiv.classList.remove("hidden");
    }
}

/**
 * ヒントの表示/非表示切り替え
 * - ヒントカードの表示状態を切り替え
 * - ボタンのテキストも同時に更新
 */
function showHint() {
    const hintCard = document.getElementById("hint-card");
    const hintButton = document.getElementById("hint-button");

    if (hintCard && hintButton) {
        if (hintCard.classList.contains("hidden")) {
            // ヒントが非表示の場合 → 表示する
            hintCard.classList.remove("hidden");
            hintButton.textContent = "ヒントを隠す";
        } else {
            // ヒントが表示されている場合 → 非表示にする
            hintCard.classList.add("hidden");
            hintButton.textContent = "ヒントを見る";
        }
    }
}

// ========================================
// エラー処理・データ保存
// ========================================

/**
 * エラー表示
 * - エラーメッセージを赤い枠線で表示
 */
function showError(message) {
    const resultDiv = document.getElementById("result-message");
    if (resultDiv) {
        resultDiv.textContent = message;
        resultDiv.className =
            "w-full max-w-4xl mt-4 mb-6 text-center text-lg font-semibold p-4 rounded-lg border border-red-500 bg-red-900/20 text-red-200";
        resultDiv.classList.remove("hidden");
    }
}

/**
 * 練習結果をセッションストレージに保存
 * - 正解数、総問題数、経過時間を保存
 * - 結果画面で表示するために使用
 */
function saveTypingResult() {
    const elapsed = Math.floor((Date.now() - progressData.startTime) / 1000);
    const minutes = Math.floor(elapsed / 60);
    const seconds = elapsed % 60;
    const timeString = `${minutes.toString().padStart(2, "0")}:${seconds
        .toString()
        .padStart(2, "0")}`;

    // セッションストレージに保存（ページ遷移後も保持）
    sessionStorage.setItem("typing_correct_count", progressData.correctCount);
    sessionStorage.setItem(
        "typing_total_questions",
        progressData.totalQuestions
    );
    sessionStorage.setItem("typing_elapsed_time", timeString);
    sessionStorage.setItem("typing_start_time", progressData.startTime.toString());
    // 解いた問題一覧も保存（JSON形式）
    try {
        sessionStorage.setItem("typing_solved_list", JSON.stringify(solvedList));
    } catch (_) {}
}

// ========================================
// 結果画面用の処理
// ========================================

/**
 * 結果画面で練習結果を表示
 * - セッションストレージから結果を取得
 * - 画面に表示してクリア
 */
function initializeResultDisplay() {
    // セッションストレージから練習結果を取得
    const correctCount = sessionStorage.getItem("typing_correct_count") || 0;
    const totalQuestions =
        sessionStorage.getItem("typing_total_questions") || 5;
    const elapsedTime =
        sessionStorage.getItem("typing_elapsed_time") || "00:00";
    const startTime = sessionStorage.getItem("typing_start_time");

    // 正解率を計算
    const correctRate =
        totalQuestions > 0
            ? Math.round((correctCount / totalQuestions) * 100)
            : 0;

    // 画面に表示
    document.getElementById("correct-count").textContent = correctCount;
    document.getElementById("total-questions").textContent = totalQuestions;
    document.getElementById("elapsed-time").textContent = elapsedTime;
    document.getElementById("correct-rate").textContent = correctRate + "%";

    // 学習セッションを記録
    if (startTime) {
        const startTimeMs = parseInt(startTime);
        const elapsed = Math.floor((Date.now() - startTimeMs) / 1000);
        recordLearningSession(startTimeMs, elapsed);
    }

    // セッションストレージはランキング登録まで保持（登録後にクリア）
}

/**
 * 学習セッションをサーバーに記録
 */
function recordLearningSession(startTimeMs, duration) {
    fetch("/typing/record-session", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({
            started_at: startTimeMs,
            duration: duration,
        }),
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                console.log("学習セッションを記録しました");
            }
        })
        .catch((error) => {
            console.error("学習セッションの記録に失敗しました:", error);
        });
}

// ========================================
// 画面別の初期化処理
// ========================================

/**
 * 結果画面でのみ実行される初期化処理
 * - 練習結果の表示
 * - ランキング登録ボタンの設定
 */
if (window.location.pathname.includes("/typing/result")) {
    document.addEventListener("DOMContentLoaded", () => {
        initializeResultDisplay();
        const container = document.getElementById('incorrect-container');
        const saved = sessionStorage.getItem('typing_solved_list');
        if (container && saved) {
            try {
                const items = JSON.parse(saved) || [];
                renderSolvedList(items);
            } catch (_) {}
        }
    });
}

// 解いた問題を記録し、必要ならDOMへ追加
function addSolvedQuestion(questionText, correctAnswer, isCorrect, userAnswer = '') {
    solvedList.push({ questionText, correctAnswer, isCorrect, userAnswer });
    try { sessionStorage.setItem('typing_solved_list', JSON.stringify(solvedList)); } catch (_) {}
    let container = document.getElementById('incorrect-container');
    if (!container) {
        // 結果画面に遷移してから描画するので、ここでは一時的にsessionStorageへ積む
    }
    // 画面内に一覧がある場合（同ページでのプレビュー用途）
    const list = document.getElementById('incorrect-list');
    if (list) {
        const li = document.createElement('li');
        li.className = 'py-2 border-b border-white/10';
        const badge = isCorrect ? '<span class="text-emerald-400 text-xs ml-2">(正解)</span>' : '<span class="text-rose-400 text-xs ml-2">(不正解)</span>';
        
        let userAnswerDisplay = '';
        if (userAnswer && userAnswer !== '__SKIPPED__' && userAnswer !== '__ERROR__') {
            // 不正解の場合のみ「あなたの回答」を表示
            if (!isCorrect) {
                const answerColor = 'text-red-500';
                userAnswerDisplay = `<div class="text-xs ${answerColor}">あなたの回答: ${escapeHtml(userAnswer)}</div>`;
            }
        } else if (userAnswer === '__SKIPPED__') {
            userAnswerDisplay = '<div class="text-xs text-yellow-400">スキップ</div>';
        } else if (userAnswer === '__ERROR__') {
            userAnswerDisplay = '<div class="text-xs text-gray-400">エラー</div>';
        }
        
        // 正解の表示も色分け（インラインスタイルを使用）
        const correctAnswerStyle = isCorrect ? 'color: #4ade80;' : 'color: #9ca3af;';
        
        li.innerHTML = `<div class="text-sm text-gray-300">${escapeHtml(questionText)} ${badge}</div>
                        <div class="text-xs" style="${correctAnswerStyle}">正解: ${escapeHtml(correctAnswer)}</div>
                        ${userAnswerDisplay}`;
        list.appendChild(li);
    }
}

// 結果画面で配列から描画
function renderSolvedList(items) {
    const list = document.getElementById('incorrect-list');
    if (!list) return;
    list.innerHTML = '';
    items.forEach(({ questionText, correctAnswer, isCorrect, userAnswer = '' }) => {
        const li = document.createElement('li');
        li.className = 'py-2 border-b border-white/10';
        
        const badge = isCorrect ? '<span class="text-emerald-400 text-xs ml-2">(正解)</span>' : '<span class="text-rose-400 text-xs ml-2">(不正解)</span>';
        
        let userAnswerDisplay = '';
        if (userAnswer && userAnswer !== '__SKIPPED__' && userAnswer !== '__ERROR__') {
            // 不正解の場合のみ「あなたの回答」を表示
            if (!isCorrect) {
                const answerColor = 'text-red-500';
                userAnswerDisplay = `<div class="text-xs ${answerColor}">あなたの回答: ${escapeHtml(userAnswer)}</div>`;
            }
        } else if (userAnswer === '__SKIPPED__') {
            userAnswerDisplay = '<div class="text-xs text-yellow-400">スキップ</div>';
        } else if (userAnswer === '__ERROR__') {
            userAnswerDisplay = '<div class="text-xs text-gray-400">エラー</div>';
        }
        
        // 正解の表示も色分け（インラインスタイルを使用）
        const correctAnswerStyle = isCorrect ? 'color: #4ade80;' : 'color: #9ca3af;';
        
        li.innerHTML = `<div class="text-sm text-gray-300">${escapeHtml(questionText)} ${badge}</div>
                        <div class="text-xs" style="${correctAnswerStyle}">正解: ${escapeHtml(correctAnswer || '')}</div>
                        ${userAnswerDisplay}`;
        list.appendChild(li);
    });
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function filterUsers(role) {
    // テーブル行をフィルタリング
    const rows = document.querySelectorAll('#user-table tr');
    rows.forEach(row => {
        if (role === 'all' || row.dataset.role === role) {
            row.style.display = '';   // 表示
        } else {
            row.style.display = 'none'; // 非表示
        }
    });
    
    // ボタンのアクティブ状態を更新
    const buttons = ['btn-all', 'btn-user', 'btn-admin'];
    buttons.forEach(btnId => {
        const btn = document.getElementById(btnId);
        if (btn) {
            btn.className = btn.className.replace(/bg-blue-600|bg-gray-200|bg-gray-700/g, '');
            btn.className = btn.className.replace(/text-white|text-gray-700|text-gray-300/g, '');
            
            if (btnId === `btn-${role}`) {
                btn.className += ' bg-blue-600 text-white hover:bg-blue-700';
            } else {
                btn.className += ' bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600';
            }
        }
    });
}
