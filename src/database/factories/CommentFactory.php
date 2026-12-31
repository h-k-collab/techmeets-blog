<?php

// PHP ファイルの始まり

namespace Database\Factories; // このファイルの住所(database/factories フォルダ)

use App\Models\Post; // コメント先の投稿を作るために読み込む
use App\Models\User; // コメントの書き手を作るために読み込む
use Illuminate\Database\Eloquent\Factories\Factory; // Factory の基本クラスを読み込む

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Comment>
 */
class CommentFactory extends Factory // テスト用の、ダミーのコメントを作る工場
{
    // ダミーコメントの中身の、ひな形を決める
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(), // コメント先: ダミーの投稿を、1件、自動で作る
            'user_id' => User::factory(), // 書き手: ダミーのユーザーを、1人、自動で作る
            'content' => fake()->sentence(), // 本文: ランダムな1文
        ];
    }
}
