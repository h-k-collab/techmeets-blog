<?php

// PHP ファイルの始まり

namespace Tests\Feature; // このテストの住所(tests/Feature フォルダ)

use App\Models\Post; // 投稿モデルを読み込む
use App\Models\User; // ユーザーモデルを読み込む
use Illuminate\Foundation\Testing\RefreshDatabase; // テストごとに DB をまっさらにする部品
use Tests\TestCase; // Laravel 用のテストの基本クラス

class PostLikeTest extends TestCase // 投稿の「いいね」機能のテスト(TDD で作る)
{
    use RefreshDatabase; // 各テストの後、メモリ上の DB を作り直す(開発用 MySQL は触らない)

    // 【正常系】できたばかりの投稿は、いいねが0件か
    public function test_new_post_has_zero_likes()
    {
        $post = Post::factory()->create(); // 準備: ダミーの投稿を作る

        $count = $post->likesCount(); // 実行: いいねの数を数える

        $this->assertSame(0, $count); // 検証: 0件(型も完全一致)
    }

    // 【正常系】ユーザーが、いいねすると、1件と数えられるか
    public function test_user_can_like_post()
    {
        $post = Post::factory()->create(); // 準備: ダミーの投稿を作る
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $post->like($user); // 実行: ユーザーが、いいねする

        $this->assertSame(1, $post->likesCount()); // 検証: 1件になる
    }

    // 【二重に起きる】同じユーザーが、2回いいねしても、1件と数えられるか
    public function test_same_user_liking_twice_counts_once()
    {
        $post = Post::factory()->create(); // 準備: ダミーの投稿を作る
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $post->like($user); // 実行: 1回目のいいね
        $post->like($user); // 実行: 同じ人が、2回目のいいね

        $this->assertSame(1, $post->likesCount()); // 検証: 1件のまま(二重に数えない)
    }

    // 【正常系】別々のユーザーのいいねは、別々に数えられるか
    public function test_different_users_likes_are_counted_separately()
    {
        $post = Post::factory()->create(); // 準備: ダミーの投稿を作る
        $userA = User::factory()->create(); // 準備: ユーザーAを作る
        $userB = User::factory()->create(); // 準備: ユーザーBを作る

        $post->like($userA); // 実行: Aが、いいねする
        $post->like($userB); // 実行: Bが、いいねする

        $this->assertSame(2, $post->likesCount()); // 検証: 2件になる
    }
}
