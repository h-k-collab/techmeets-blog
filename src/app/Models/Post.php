<?php // PHP ファイルの始まり

namespace App\Models; // このファイルの住所(app/Models フォルダ)

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory を使うための部品を読み込む
use Illuminate\Database\Eloquent\Model; // Eloquent(DB 操作)の基本クラスを読み込む

class Post extends Model // 投稿を表すモデル
{
    use HasFactory; // Post::factory() を使えるようにする

    // 一括で保存してよい列の一覧(これ以外の列は、create() で入れられない)
    protected $fillable = ['title', 'content', 'category', 'user_id', 'image_path'];

    // 1つの投稿に、たくさんのコメント
    public function comments()
    {
        return $this->hasMany(Comment::class); // 投稿 1 : コメント 多
    }

    // 投稿の作者
    public function user()
    {
        return $this->belongsTo(User::class); // 投稿 多 : 作者 1
    }

    // この投稿に、いいねしたユーザーたち(Week 14 の TDD で追加)
    public function likes()
    {
        return $this->belongsToMany(User::class, 'post_likes')->withTimestamps(); // 投稿 多 : ユーザー 多(post_likes テーブルでつなぐ)
    }

    // ユーザーが、いいねする(Week 14 の TDD で追加)
    public function like(User $user): void
    {
        $this->likes()->syncWithoutDetaching([$user->id]); // すでにいいね済みなら、何もしない。まだなら、追加する
    }

    // いいねの数を数える(Week 14 の TDD で追加)
    public function likesCount(): int
    {
        return $this->likes()->count(); // いいねしたユーザーの数を返す
    }
}