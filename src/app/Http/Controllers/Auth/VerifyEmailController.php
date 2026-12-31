<?php

// PHP ファイルの始まり

namespace App\Http\Controllers\Auth; // このファイルの住所(認証用のコントローラーの置き場)

use App\Http\Controllers\Controller; // コントローラーの基本クラスを読み込む
use Illuminate\Auth\Events\Verified; // 「メール認証が済んだ」という出来事(イベント)を読み込む
use Illuminate\Foundation\Auth\EmailVerificationRequest; // メール認証用のリクエストを読み込む
use Illuminate\Http\RedirectResponse; // 「別のページへ移動する」という返事の型を読み込む

class VerifyEmailController extends Controller // メール認証のリンクが押されたときの担当
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user(); // ログイン中のユーザーを取り出す(ログインしていなければ null)

        if ($user === null) { // ログインしていないなら
            abort(401); // 「認証が必要」で終わる(これ以降の処理には、進ませない)
        }

        if ($user->hasVerifiedEmail()) { // すでにメール認証が済んでいるなら
            return redirect()->intended(route('dashboard', absolute: false) . '?verified=1'); // そのままダッシュボードへ移動する
        }

        if ($user->markEmailAsVerified()) { // 「認証済み」に更新できたら
            // このアプリの User は、メール認証を使う宣言(MustVerifyEmail)をしていないので、PHPStan が指摘する。
            // 宣言を足すと、登録時に確認メールが送られるなど、動きが変わるため、この1行だけ検査から外している
            event(new Verified($user)); // @phpstan-ignore argument.type
        }

        return redirect()->intended(route('dashboard', absolute: false) . '?verified=1'); // ダッシュボードへ移動する
    }
}
