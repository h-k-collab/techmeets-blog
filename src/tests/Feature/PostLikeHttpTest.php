<?php

// PHP ファイルの始まり

namespace Tests\Feature; // このテストの住所(tests/Feature フォルダ)

use App\Models\Post; // 投稿モデルを読み込む
use App\Models\User; // ユーザーモデルを読み込む
use Illuminate\Foundation\Testing\RefreshDatabase; // テストごとに DB をまっさらにする部品
use Tests\TestCase; // Laravel 用のテストの基本クラス

class PostLikeHttpTest extends TestCase // 「いいね」の送信(HTTP)のテスト(TDD で作る)
{
    use RefreshDatabase; // 各テストの後、メモリ上の DB を作り直す(開発用 MySQL は触らない)

    // 【正常系】ログイン済みなら、いいねを送ると、投稿の詳細画面へ戻るか
    public function test_authenticated_user_is_redirected_after_liking()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $post = Post::factory()->create(); // 準備: ダミーの投稿を作る

        $response = $this->actingAs($user)->post(route('posts.like', $post)); // 実行: ログインして、いいねを送る

        $response->assertRedirect(route('posts.show', $post)); // 検証: 投稿の詳細画面へ移動する
    }

    // 【正常系】ログイン済みなら、いいねを送ると、いいねが1件増えるか
    public function test_authenticated_user_can_like_post_via_http()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $post = Post::factory()->create(); // 準備: ダミーの投稿を作る

        $this->actingAs($user)->post(route('posts.like', $post)); // 実行: ログインして、いいねを送る

        $this->assertSame(1, $post->likesCount()); // 検証: いいねが1件になっている
    }

    // 【異常系】ゲストは、いいねできず、ログイン画面へ移動するか
    public function test_guest_cannot_like_post()
    {
        $post = Post::factory()->create(); // 準備: ダミーの投稿を作る

        $response = $this->post(route('posts.like', $post)); // 実行: ログインせずに、いいねを送る

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
    }

    // 【二重に起きる】同じ人が、2回送っても、1件と数えられるか
    public function test_liking_twice_via_http_counts_once()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $post = Post::factory()->create(); // 準備: ダミーの投稿を作る

        $this->actingAs($user)->post(route('posts.like', $post)); // 実行: 1回目のいいねを送る
        $this->actingAs($user)->post(route('posts.like', $post)); // 実行: 同じ人が、2回目を送る

        $this->assertSame(1, $post->likesCount()); // 検証: 1件のまま
    }
}
