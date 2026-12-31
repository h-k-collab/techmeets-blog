<?php

// PHP ファイルの始まり

namespace App\Services; // このファイルの住所(app/Services フォルダ)

use App\Models\Post; // 投稿モデルを読み込む(いいねで使う)
use App\Models\User; // ユーザーモデルを読み込む(いいねで使う)
use App\Repositories\PostRepository; // 投稿の DB 操作(Repository)を読み込む
use Illuminate\Support\Facades\DB; // トランザクション(全部成功か、全部取り消し)の窓口
use Illuminate\Support\Facades\Log; // ログ記録の窓口

class PostService // 投稿に関する処理をまとめるクラス
{
    // コンストラクタインジェクション（DIパターン、次のSection 4で詳しく説明）
    // 「private PostRepository $postRepository」はPHP 8のコンストラクタプロモーションという書き方
    // 従来の書き方と同じ意味：
    //   private PostRepository $postRepository;
    //   public function __construct(PostRepository $postRepository) {
    //       $this->postRepository = $postRepository;
    //   }
    public function __construct(
        private PostRepository $postRepository // 投稿の DB 操作を、Laravel が自動で渡してくれる
    ) {
    }

    public function createPost(array $data)
    {
        // DB::transaction(): この中の処理が全て成功すれば確定、途中でエラーが起きたら全て取り消す
        return DB::transaction(function () use ($data) {
            // 1. 投稿作成
            $post = $this->postRepository->create($data);

            // 2. ログ記録
            Log::info('Post created', ['post_id' => $post->id]);

            // 処理が増えた場合の例（Week 7・8 のブログには画像やメール通知はないので、今は書かなくてOK）
            //   画像を保存する → 画像を保存して、そのパスを投稿に記録する処理をここに追加
            //   投稿者にメールで通知する → メール送信の処理をここに追加
            // 処理が増えても、コントローラーは createPost() を呼ぶだけで変わらない

            return $post; // 作った投稿を返す
        });
    }

    public function updatePost(int $id, array $data)
    {
        $post = $this->postRepository->findById($id); // 更新する投稿を、ID で取り出す(なければ 404 の例外)

        return DB::transaction(function () use ($post, $data) { // 全部成功か、全部取り消しで、更新する
            $updated = $this->postRepository->update($post, $data); // 投稿を更新する

            Log::info('Post updated', ['post_id' => $updated->id]); // 更新したことを、ログに残す

            return $updated; // 更新した投稿を返す
        });
    }

    // 投稿に、いいねする(Week 14 の TDD の Refactor で、コントローラーから移した)
    public function likePost(Post $post, User $user): void
    {
        $post->like($user); // 投稿のモデルに任せて、いいねする(二重のいいねは、モデルが防ぐ)
    }
}
