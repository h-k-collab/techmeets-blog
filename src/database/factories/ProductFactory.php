<?php

// PHP ファイルの始まり

namespace Database\Factories; // このファイルの住所(database/factories フォルダ)

use Illuminate\Database\Eloquent\Factories\Factory; // Factory の基本クラスを読み込む

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory // テスト用の、ダミーの商品を作る工場
{
    // ダミー商品の中身の、ひな形を決める
    public function definition(): array
    {
        return [
            'name'        => fake()->words(2, true), // 商品名: ランダムな2単語(100文字を超えない)
            'price'       => fake()->numberBetween(100, 10000), // 価格: 100〜10000 の整数
            'description' => fake()->sentence(), // 説明: ランダムな1文
            'stock'       => fake()->numberBetween(0, 100), // 在庫: 0〜100 の整数
            'category'    => fake()->word(), // カテゴリ: ランダムな単語(50文字を超えない)
        ];
    }
}
