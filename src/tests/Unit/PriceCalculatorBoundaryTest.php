<?php

// PHP ファイルの始まり

namespace Tests\Unit; // このテストの住所(tests/Unit フォルダ)

use App\Services\PriceCalculator; // テストする対象のクラスを読み込む
use PHPUnit\Framework\TestCase; // PHPUnit の基本クラスを読み込む

class PriceCalculatorBoundaryTest extends TestCase // 境界値だけを集めたテストスイート
{
    private PriceCalculator $calculator; // 各テストで使う、計算クラスを入れる箱

    // 各テストの直前に、自動で呼ばれる準備
    protected function setUp(): void
    {
        parent::setUp(); // 親クラスの準備も実行する
        $this->calculator = new PriceCalculator(); // 計算クラスを1つ作って箱に入れる
    }

    // 境界値: 割引率0%(有効範囲の下限ちょうど)→ 値引きなし
    public function test_discount_at_lower_boundary()
    {
        $result = $this->calculator->applyDiscount(1000, 0); // 実行: 0%割引
        $this->assertEquals(1000, $result); // 検証: 1000円のまま
    }

    // 境界値: 割引率100%(有効範囲の上限ちょうど)→ 無料になる
    public function test_discount_at_upper_boundary()
    {
        $result = $this->calculator->applyDiscount(1000, 100); // 実行: 100%割引
        $this->assertEquals(0, $result); // 検証: 0円になる
    }

    // 直前値: 割引率-1(下限の1つ外)→ 無効なので例外
    public function test_discount_below_lower_boundary()
    {
        $this->expectException(\InvalidArgumentException::class); // 準備: 例外が出るはず、と宣言
        $this->calculator->applyDiscount(1000, -1); // 実行: -1%を渡す
    }

    // 直後値: 割引率101(上限の1つ外)→ 無効なので例外
    public function test_discount_above_upper_boundary()
    {
        $this->expectException(\InvalidArgumentException::class); // 準備: 例外が出るはず、と宣言
        $this->calculator->applyDiscount(1000, 101); // 実行: 101%を渡す
    }
}
