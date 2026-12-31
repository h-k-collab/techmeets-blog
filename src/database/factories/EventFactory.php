<?php

// PHP ファイルの始まり

namespace Database\Factories; // このファイルの住所(database/factories フォルダ)

use Illuminate\Database\Eloquent\Factories\Factory; // Factory の基本クラスを読み込む

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Event>
 */
class EventFactory extends Factory // テスト用の、ダミーのイベントを作る工場
{
    // ダミーイベントの中身の、ひな形を決める
    public function definition(): array
    {
        return [
            'title'       => fake()->words(3, true), // イベント名: ランダムな3単語
            'description' => fake()->sentence(), // 説明: ランダムな1文
            'location'    => fake()->city(), // 場所: ランダムな都市名
            'event_date'  => fake()->dateTimeBetween('+1 week', '+1 month'), // 開催日: 1週間後〜1か月後のランダムな日時
        ];
    }
}
