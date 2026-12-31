<?php

// PHP ファイルの始まり

namespace Database\Factories; // このファイルの住所(database/factories フォルダ)

use App\Models\User; // 投稿の持ち主(User)を作るために読み込む
use Illuminate\Database\Eloquent\Factories\Factory; // Factory の基本クラスを読み込む

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class PostFactory extends Factory // テスト用の、ダミーの投稿を作る工場
{
    // ダミー投稿の中身の、ひな形を決める
    public function definition(): array
    {
        return [
            'title'    => fake()->sentence(), // タイトル: ランダムな1文(200文字を超えない)
            'content'  => fake()->paragraph(), // 本文: ランダムな段落
            'category' => fake()->word(), // カテゴリ: ランダムな単語(50文字を超えない)
            'user_id'  => User::factory(), // 持ち主: ダミーのユーザーを、1人、自動で作る
        ];
    }
}
