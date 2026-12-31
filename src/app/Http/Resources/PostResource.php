<?php

// PHP ファイルの始まり

namespace App\Http\Resources; // このファイルの住所(API の返事の形を決める部品の置き場)

use Illuminate\Http\Request; // リクエストを読み込む
use Illuminate\Http\Resources\Json\JsonResource; // 返事の形を決める、基本クラスを読み込む

/**
 * @mixin \App\Models\Post
 */
class PostResource extends JsonResource // 投稿を、API の返事の形に変える部品
{
    // 投稿1件を、どんな形(配列)で返すかを決める
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id, // 投稿の番号
            'title'      => $this->title, // タイトル
            'content'    => $this->content, // 本文
            'category'   => $this->category, // カテゴリ
            'user'       => [
                'name' => $this->user->name,   // 投稿者の名前だけ(メールやパスワードは返さない)
            ],
            'created_at' => $this->created_at->toDateString(), // 作成日を、日付の文字列にして返す
        ];
    }
}
