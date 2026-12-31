<?php

// PHP ファイルの始まり

use App\Http\Controllers\CommentController; // プロフィール画面の担当コントローラーを使えるようにする
use App\Http\Controllers\EventController; // ルート(URL の定義)の窓口を使えるようにする
use App\Http\Controllers\PostController; // 投稿の担当コントローラーを使えるようにする
use App\Http\Controllers\ProductController; // 商品の担当コントローラーを使えるようにする
use App\Http\Controllers\ProfileController; // イベントの担当コントローラーを使えるようにする
use App\Http\Controllers\ReservationController; // 予約の担当コントローラーを使えるようにする
use App\Http\Controllers\SupportController; // コメントの担当コントローラーを使えるようにする
use App\Http\Controllers\TaskController; // タスクの担当コントローラーを使えるようにする
// 応援(投げ銭)の処理を担当するコントローラーを使えるようにする
use Illuminate\Support\Facades\Route;

Route::get('/', function () { // トップページ(/)を開いたとき
    return view('welcome'); // welcome の画面を表示する
});

// ログインが必要なルートをまとめてグループ化
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () { // ダッシュボード(/dashboard)を開いたとき
        return view('dashboard'); // dashboard の画面を表示する
    })->name('dashboard'); // ルートに dashboard という名前を付ける

    Route::resource('posts', PostController::class)->except(['index', 'show']); // 投稿の作成・編集・更新・削除(一覧と詳細は、ログイン不要なので、下に分ける)

    Route::post('posts/{post}/like', [PostController::class, 'like'])->name('posts.like'); // 投稿に「いいね」を送る(Week 14 の TDD で追加)

    Route::post('posts/{post}/comments', [CommentController::class, 'store'])->name('comments.store'); // コメントを投稿する
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy'); // コメントを削除する

    // 「応援する」ボタンの送信先。Stripe の決済ページを作って、そこに移動させる({post} は、どの記事か)
    Route::post('posts/{post}/support', [SupportController::class, 'create'])->name('supports.create');
    // 決済のあとに、Stripe から戻ってくるページ。決済の確認と、応援履歴の保存をする
    Route::get('supports/success', [SupportController::class, 'success'])->name('supports.success');

    Route::resource('products', ProductController::class); // 商品の一覧・作成・詳細・編集・更新・削除
    Route::resource('reservations', ReservationController::class)->only(['index', 'destroy']); // 予約の一覧とキャンセル
});
Route::resource('posts', PostController::class)->only(['index', 'show']); // 投稿の一覧と詳細(ログイン不要)

Route::middleware('auth')->group(function () { // ログインが必要なルートのグループ(2つ目)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit'); // プロフィールの編集画面
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update'); // プロフィールの更新
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy'); // アカウントの削除
    Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index'); // タスクの一覧
    Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store'); // タスクの追加
    Route::patch('tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle'); // タスクの完了・未完了の切り替え
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy'); // タスクの削除
});

Route::resource('events', EventController::class)->only(['index', 'show']); // イベントの一覧と詳細(ログイン不要)
Route::post('events/{event}/reservations', [ReservationController::class, 'store'])->name('reservations.store'); // 予約を送る(ログイン不要)

require __DIR__.'/auth.php'; // ログイン・登録などの、認証のルートを読み込む
