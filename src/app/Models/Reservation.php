<?php // PHP ファイルの始まり

namespace App\Models; // このファイルの住所(app/Models フォルダ)

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory を使うための部品を読み込む(Week 14 で追加)
use Illuminate\Database\Eloquent\Model; // Eloquent(DB 操作)の基本クラスを読み込む

class Reservation extends Model // 予約を表すモデル
{
    use HasFactory; // Reservation::factory() を使えるようにする(Week 14 で追加)

    // 一括で保存してよい列の一覧
    protected $fillable = ['event_id', 'name', 'email', 'people', 'reserved_at'];

    // DB から取り出すとき、型を自動で変換する設定
    protected $casts = [
        'reserved_at' => 'datetime', // 予約日時は、日時として扱う
    ];

    // 1つの予約は、1つのイベントのもの
    public function event()
    {
        return $this->belongsTo(Event::class); // 予約 多 : イベント 1
    }
}