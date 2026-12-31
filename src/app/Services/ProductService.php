<?php

// PHP ファイルの始まり

namespace App\Services; // このファイルの住所(app/Services フォルダ)

use App\Models\Product; // 商品モデルを読み込む
use App\Repositories\ProductRepository; // 商品の DB 操作(Repository)を読み込む
use Illuminate\Support\Facades\DB; // トランザクション(全部成功か、全部取り消し)の窓口
use Illuminate\Support\Facades\Log; // ログ記録の窓口

class ProductService // 商品に関する処理をまとめるクラス
{
    public function __construct(
        private ProductRepository $productRepository // 商品の DB 操作を、Laravel が自動で渡してくれる
    ) {
    }

    public function createProduct(array $data)
    {
        return DB::transaction(function () use ($data) { // 全部成功か、全部取り消しで、作成する
            $product = $this->productRepository->create($data); // 商品を保存する

            Log::info('Product created', ['product_id' => $product->id]); // 作成をログに残す

            return $product; // 作った商品を返す
        });
    }

    public function updateProduct(Product $product, array $data)
    {
        return DB::transaction(function () use ($product, $data) { // 全部成功か、全部取り消しで、更新する
            $updated = $this->productRepository->update($product, $data); // 商品を更新する

            Log::info('Product updated', ['product_id' => $updated->id]); // 更新をログに残す

            return $updated; // 更新した商品を返す
        });
    }

    public function deleteProduct(Product $product): void
    {
        DB::transaction(function () use ($product) { // 全部成功か、全部取り消しで、削除する(何も返さないので、return しない)
            $this->productRepository->delete($product); // 商品を削除する

            Log::info('Product deleted', ['product_id' => $product->id]); // 削除をログに残す
        });
    }
}
