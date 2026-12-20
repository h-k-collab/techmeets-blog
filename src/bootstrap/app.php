<?php

// アプリケーション本体のクラス(既存)
use Illuminate\Foundation\Application;
// 例外処理の設定を、扱うクラス(既存)
use Illuminate\Foundation\Configuration\Exceptions;
// ミドルウェアの設定を、扱うクラス(既存)
use Illuminate\Foundation\Configuration\Middleware;

// アプリケーションを、設定して、作る(既存)。basePath は、プロジェクトの、ルートのフォルダ
return Application::configure(basePath: dirname(__DIR__))
    // ルーティング(URL と、処理の、対応)の、読み込み先(既存)
    ->withRouting(
        // ブラウザ用のルート(既存)
        web: __DIR__.'/../routes/web.php',
        // API 用のルート(既存)
        api: __DIR__.'/../routes/api.php',
        // コマンド用のルート(既存)
        commands: __DIR__.'/../routes/console.php',
        // 動作確認用の URL(既存)。/up で、アプリが、生きているか、確認できる
        health: '/up',
    )
    // ミドルウェア(リクエストの、関所)の、設定(既存の、枠)
    ->withMiddleware(function (Middleware $middleware): void {
        // EC2 の Nginx(リバースプロキシ)から転送されたリクエストを信頼する(今回、追加した行)
        $middleware->trustProxies(at: '*');
    })
    // 例外(エラー)の、処理の設定(既存)
    ->withExceptions(function (Exceptions $exceptions): void {
        // 今は、特別な設定を、していない(既存)
    })->create();
