<?php

// PHP ファイルの始まり

namespace Tests\Unit; // このテストの住所(tests/Unit フォルダ)

use App\Services\PriceCalculator; // テストする対象のクラスを読み込む
use PHPUnit\Framework\TestCase; // PHPUnit の基本クラスを読み込む(DB なしの、軽いテスト用)

class PriceCalculatorTest extends TestCase // 1クラス = 1つのテストスイート
{
    private PriceCalculator $calculator; // 各テストで使う、計算クラスを入れる箱

    // 各テストの直前に、PHPUnit が自動で呼ぶ(共通の準備をここにまとめる)
    protected function setUp(): void
    {
        parent::setUp(); // 親クラスの準備も実行する
        $this->calculator = new PriceCalculator(); // 計算クラスを1つ作って箱に入れる
    }

    // 【正常系】税率0%のとき、単価×個数がそのまま返るか
    public function test_calculate_total_without_tax()
    {
        $result = $this->calculator->calculateTotal(100, 2, 0); // 実行: 100円を2個、税率0%
        $this->assertEquals(200, $result); // 検証: 200円になるはず
    }

    // 【正常系】税率10%のとき、税込みの合計が正しく計算されるか
    public function test_calculate_total_with_tax()
    {
        $result = $this->calculator->calculateTotal(100, 2, 0.1); // 実行: 100円を2個、税率10%
        $this->assertEquals(220, $result); // 検証: 220円になるはず
    }

    // 【異常系】単価がマイナスのとき、例外が投げられるか
    public function test_calculate_total_throws_exception_for_negative_price()
    {
        $this->expectException(\InvalidArgumentException::class); // 準備: この種類の例外が出るはず、と宣言
        $this->expectExceptionMessage('Price and quantity must be positive'); // 準備: メッセージも一致するはず

        $this->calculator->calculateTotal(-100, 2); // 実行: マイナスの単価を渡す(ここで例外が出れば成功)
    }

    // 【正常系】20%割引で、1000円が800円になるか
    public function test_apply_discount()
    {
        $result = $this->calculator->applyDiscount(1000, 20); // 実行: 1000円に20%割引
        $this->assertEquals(800, $result); // 検証: 800円になるはず
    }

    // 【異常系】割引率が150%のとき、例外が投げられるか
    public function test_apply_discount_throws_exception_for_invalid_percent()
    {
        $this->expectException(\InvalidArgumentException::class); // 準備: この例外が出るはず、と宣言

        $this->calculator->applyDiscount(1000, 150); // 実行: 150%を渡す(ここで例外が出れば成功)
    }
}
