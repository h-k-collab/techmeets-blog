<?php

// PHP ファイルの始まり

namespace App\Services; // このクラスの住所(app/Services フォルダ)

class PriceCalculator // 価格を計算するクラス
{
    // 税込みの合計を計算する(単価、個数、税率を受け取り、整数で返す)
    public function calculateTotal(int $price, int $quantity, float $taxRate = 0.1): int
    {
        // 単価か個数がマイナスなら、不正な入力として例外(エラー)を投げる
        if ($price < 0 || $quantity < 0) {
            // 例外を投げて、処理をここで止める
            throw new \InvalidArgumentException('Price and quantity must be positive');
        }

        // 税抜きの小計 = 単価 × 個数
        $subtotal = $price * $quantity;
        // 消費税 = 小計 × 税率
        $tax = $subtotal * $taxRate;

        // 小計と消費税を足して、整数にして返す
        return (int) ($subtotal + $tax);
    }

    // 割引後の価格を計算する(価格と、割引率(%)を受け取り、整数で返す)
    public function applyDiscount(int $price, int $discountPercent): int
    {
        // 割引率が 0 未満か 100 より大きいなら、不正な入力として例外を投げる
        if ($discountPercent < 0 || $discountPercent > 100) {
            // 例外を投げて、処理をここで止める
            throw new \InvalidArgumentException('Discount must be between 0 and 100');
        }

        // 価格 × (1 − 割引率) を計算して、整数にして返す
        return (int) ($price * (1 - $discountPercent / 100));
    }
}
