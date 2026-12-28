<?php // PHP ファイルの始まり

namespace App\Models; // このファイルの住所(app/Models フォルダ)

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory を使うための部品を読み込む(Week 14 で追加)
use Illuminate\Database\Eloquent\Model; // Eloquent(DB 操作)の基本クラスを読み込む

class Task extends Model // タスクを表すモデル
{
    use HasFactory; // Task::factory() を使えるようにする(Week 14 で追加)

    // 一括で保存してよい列の一覧
    protected $fillable = ['user_id', 'title', 'due_date', 'is_completed'];

    // DB から取り出すとき、型を自動で変換する設定
    protected $casts = [
        'due_date'     => 'date', // 期限は、日付として扱う
        'is_completed' => 'boolean', // 完了フラグは、true/false として扱う
    ];

    // このタスクの持ち主
    public function user()
    {
        return $this->belongsTo(User::class); // タスク 多 : 持ち主 1
    }
}