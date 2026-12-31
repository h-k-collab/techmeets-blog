<?php

// PHP ファイルの始まり

use Illuminate\Database\Migrations\Migration; // マイグレーションの基本クラスを読み込む
use Illuminate\Database\Schema\Blueprint; // テーブルの列を定義する部品を読み込む
use Illuminate\Support\Facades\Schema; // テーブルを作る・消す窓口を読み込む

return new class () extends Migration { // 無名クラス(名前のないクラス)で、マイグレーションを定義する
    // 実行したとき(php artisan migrate)の処理: テーブルを作る
    public function up(): void
    {
        Schema::create('post_likes', function (Blueprint $table) { // post_likes テーブルを作る
            $table->id(); // 主キー(自動で増える番号)
            $table->foreignId('post_id')->constrained()->cascadeOnDelete(); // どの投稿か(投稿が消えたら、いいねも消える)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // 誰がいいねしたか(ユーザーが消えたら、いいねも消える)
            $table->timestamps(); // 作成日時、更新日時
            $table->unique(['post_id', 'user_id']); // 同じ投稿に、同じ人は、1行まで(二重のいいねを、DB でも防ぐ)
        });
    }

    // 戻したとき(php artisan migrate:rollback)の処理: テーブルを消す
    public function down(): void
    {
        Schema::dropIfExists('post_likes'); // post_likes テーブルがあれば消す
    }
};
