<?php

// PHP ファイルの始まり

namespace Tests\Feature; // このテストの住所(tests/Feature フォルダ)

use App\Models\Comment; // コメントモデルを読み込む
use App\Models\Post; // 投稿モデルを読み込む
use App\Models\User; // ユーザーモデルを読み込む
use Illuminate\Foundation\Testing\RefreshDatabase; // テストごとに DB をまっさらにする部品
use Tests\TestCase; // Laravel 用のテストの基本クラス

class CommentTest extends TestCase // コメント機能の Feature Test
{
    use RefreshDatabase; // 各テストの後、メモリ上の DB を作り直す(開発用 MySQL は触らない)

    // 【正常系】ログイン済みなら、コメントでき、投稿の詳細へ移動し、DB に保存されるか
    public function test_user_can_post_comment()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $post = Post::factory()->create(); // 準備: コメント先の投稿を作る

        $response = $this->actingAs($user)->post(route('comments.store', $post), [ // 実行: ログインしてコメントを送る
            'content' => 'Nice post!', // コメントの本文
        ]);

        $response->assertRedirect(route('posts.show', $post)); // 検証: 投稿の詳細へ移動する
        $this->assertDatabaseHas('comments', [ // 検証: DB に保存されている
            'post_id' => $post->id, // コメント先が一致
            'user_id' => $user->id, // 書き手が、ログインしたユーザー
            'content' => 'Nice post!', // 本文が一致
        ]);
    }

    // 【異常系】ゲストは、コメントできず、ログイン画面へ移動するか
    public function test_guest_cannot_post_comment()
    {
        $post = Post::factory()->create(); // 準備: コメント先の投稿を作る

        $response = $this->post(route('comments.store', $post), ['content' => 'Nice post!']); // 実行: ログインせずに送る

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
    }

    // 【異常系】コメントが空ならエラーになるか
    public function test_comment_requires_content()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $post = Post::factory()->create(); // 準備: コメント先の投稿を作る

        $response = $this->actingAs($user)->post(route('comments.store', $post), ['content' => '']); // 実行: 空のコメントを送る

        $response->assertSessionHasErrors(['content']); // 検証: content のエラーがある
    }

    // 【境界値】コメントが1000文字ちょうど(上限)なら、受け付けるか
    public function test_comment_at_max_length_is_accepted()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $post = Post::factory()->create(); // 準備: コメント先の投稿を作る

        $response = $this->actingAs($user)->post(route('comments.store', $post), [ // 実行: 1000文字のコメントを送る
            'content' => str_repeat('a', 1000), // 本文(a を1000個)
        ]);

        $response->assertSessionHasNoErrors(); // 検証: エラーがない
    }

    // 【境界値】コメントが1001文字(上限を1つ超える)なら、エラーになるか
    public function test_comment_over_max_length_is_rejected()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $post = Post::factory()->create(); // 準備: コメント先の投稿を作る

        $response = $this->actingAs($user)->post(route('comments.store', $post), [ // 実行: 1001文字のコメントを送る
            'content' => str_repeat('a', 1001), // 本文(a を1001個)
        ]);

        $response->assertSessionHasErrors(['content']); // 検証: content のエラーがある
    }

    // 【正常系】書き手は、自分のコメントを削除でき、DB から消えるか
    public function test_owner_can_delete_comment()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $comment = Comment::factory()->create(['user_id' => $user->id]); // 準備: そのユーザーのコメントを作る

        $response = $this->actingAs($user)->delete(route('comments.destroy', $comment)); // 実行: 書き手として削除を送る

        $response->assertRedirect(route('posts.show', $comment->post)); // 検証: 投稿の詳細へ移動する
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]); // 検証: DB から消えている
    }

    // 【認可】他人のコメントは、削除できず、403 で拒否されるか
    public function test_other_user_cannot_delete_comment()
    {
        $owner = User::factory()->create(); // 準備: 書き手のユーザーを作る
        $other = User::factory()->create(); // 準備: 別のユーザーを作る
        $comment = Comment::factory()->create(['user_id' => $owner->id]); // 準備: 書き手のコメントを作る

        $response = $this->actingAs($other)->delete(route('comments.destroy', $comment)); // 実行: 別のユーザーとして削除を送る

        $response->assertForbidden(); // 検証: 403(禁止)が返る
        $this->assertDatabaseHas('comments', ['id' => $comment->id]); // 検証: コメントが残っている
    }

    // 【異常系】ゲストは、削除できず、ログイン画面へ移動するか
    public function test_guest_cannot_delete_comment()
    {
        $comment = Comment::factory()->create(); // 準備: ダミーのコメントを作る

        $response = $this->delete(route('comments.destroy', $comment)); // 実行: ログインせずに削除を送る

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
        $this->assertDatabaseHas('comments', ['id' => $comment->id]); // 検証: コメントが残っている
    }
}
