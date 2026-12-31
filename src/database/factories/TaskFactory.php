<?php

// PHP ファイルの始まり

namespace Database\Factories; // このファイルの住所(database/factories フォルダ)

use App\Models\User; // タスクの持ち主(User)を作るために読み込む
use Illuminate\Database\Eloquent\Factories\Factory; // Factory の基本クラスを読み込む

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Task>
 */
class TaskFactory extends Factory // テスト用の、ダミーのタスクを作る工場
{
    // ダミータスクの中身の、ひな形を決める
    public function definition(): array
    {
        return [
            'user_id'      => User::factory(), // 持ち主: ダミーのユーザーを、1人、自動で作る
            'title'        => fake()->words(3, true), // タイトル: ランダムな3単語(100文字を超えない)
            'due_date'     => null, // 期限: 空(期限なしのタスク)
            'is_completed' => false, // 完了したか: 未完了から始める
        ];
    }
}
