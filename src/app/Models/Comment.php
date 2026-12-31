<?php

// PHP ファイルの始まり

namespace App\Models; // このファイルの住所(app/Models フォルダ)

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory を使うための部品を読み込む
use Illuminate\Database\Eloquent\Model; // Eloquent(DB 操作)の基本クラスを読み込む
use Illuminate\Database\Eloquent\Relations\BelongsTo; // 「多 : 1」の関連の型を読み込む

class Comment extends Model // コメントを表すモデル
{
    use HasFactory; // Comment::factory() を使えるようにする

    // 一括で保存してよい列の一覧
    protected $fillable = ['post_id', 'user_id', 'content'];

    // コメントを書いた人
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class); // コメント 多 : 書き手 1
    }

    // コメントが付いている投稿
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class); // コメント 多 : 投稿 1
    }
}
