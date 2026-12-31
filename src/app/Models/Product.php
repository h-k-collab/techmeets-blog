<?php

// PHP ファイルの始まり

namespace App\Models; // このファイルの住所(app/Models フォルダ)

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory を使うための部品を読み込む(Week 14 で追加)
use Illuminate\Database\Eloquent\Model; // Eloquent(DB 操作)の基本クラスを読み込む

class Product extends Model // 商品を表すモデル
{
    use HasFactory; // Product::factory() を使えるようにする(Week 14 で追加)

    // 一括で保存してよい列の一覧(これ以外の列は、create() で入れられない)
    protected $fillable = ['name', 'price', 'description', 'stock', 'category'];
}
