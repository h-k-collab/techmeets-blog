<?php

// PHP ファイルの始まり

namespace Database\Factories; // このファイルの住所(database/factories フォルダ)

use App\Models\Event; // 予約先のイベントを作るために読み込む
use Illuminate\Database\Eloquent\Factories\Factory; // Factory の基本クラスを読み込む

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Reservation>
 */
class ReservationFactory extends Factory // テスト用の、ダミーの予約を作る工場
{
    // ダミー予約の中身の、ひな形を決める
    public function definition(): array
    {
        return [
            'event_id'    => Event::factory(), // 予約先: ダミーのイベントを、1つ、自動で作る
            'name'        => fake()->name(), // 予約者名: ランダムな名前
            'email'       => fake()->safeEmail(), // メール: ランダムなダミーのアドレス
            'people'      => fake()->numberBetween(1, 20), // 人数: 1〜20 の整数
            'reserved_at' => fake()->dateTimeBetween('+1 week', '+1 month'), // 予約日時: 1週間後〜1か月後
        ];
    }
}
