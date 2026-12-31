<?php

// PHP ファイルの始まり

namespace App\Models; // このファイルの住所(app/Models フォルダ)

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory を使うための部品を読み込む
use Illuminate\Database\Eloquent\Model; // Eloquent(DB 操作)の基本クラスを読み込む
use Illuminate\Database\Eloquent\Relations\HasMany; // 「1 : 多」の関連の型を読み込む

class Event extends Model // イベントを表すモデル
{
    use HasFactory; // Event::factory() を使えるようにする

    // 一括で保存してよい列の一覧
    protected $fillable = ['title', 'description', 'location', 'event_date'];

    // DB から取り出すとき、型を自動で変換する設定
    protected $casts = [
        'event_date' => 'datetime', // 開催日は、日時として扱う
    ];

    // 1つのイベントに、たくさんの予約
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class); // イベント 1 : 予約 多
    }
}
