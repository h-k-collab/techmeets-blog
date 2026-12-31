<?php

// PHP ファイルの始まり

namespace Tests\Feature; // このテストの住所(tests/Feature フォルダ)

use App\Models\Post; // 投稿モデルを読み込む
use App\Models\User; // ユーザーモデルを読み込む
use Illuminate\Foundation\Testing\RefreshDatabase; // テストごとに DB をまっさらにする部品
use Tests\TestCase; // Laravel 用のテストの基本クラス(HTTP リクエストや DB が使える)

class PostTest extends TestCase // 投稿機能の Feature Test
{
    use RefreshDatabase; // 各テストの後、メモリ上の DB を作り直す(開発用 MySQL は触らない)

    // ---------- 表示(ログイン不要) ----------

    // 【正常系】ゲスト(未ログイン)でも、一覧が見られるか
    public function test_guest_can_view_posts_index()
    {
        Post::factory()->count(3)->create(); // 準備: ダミーの投稿を3件作る

        $response = $this->get('/posts'); // 実行: ログインせずに一覧を開く

        $response->assertStatus(200); // 検証: 200(成功)が返る
        $response->assertViewIs('posts.index'); // 検証: 一覧のビューが使われる
        $response->assertViewHas('posts'); // 検証: ビューに投稿が渡されている
    }

    // 【正常系】ゲストでも、詳細が見られるか
    public function test_guest_can_view_post_detail()
    {
        $post = Post::factory()->create(); // 準備: ダミーの投稿を1件作る

        $response = $this->get(route('posts.show', $post)); // 実行: ログインせずに詳細を開く

        $response->assertStatus(200); // 検証: 200(成功)が返る
    }

    // 【異常系】存在しない投稿の詳細は、404 になるか
    public function test_show_returns_404_for_missing_post()
    {
        $response = $this->get('/posts/999999'); // 実行: 存在しない ID を開く

        $response->assertStatus(404); // 検証: 404(見つからない)が返る
    }

    // ---------- 作成 ----------

    // 【正常系】ログイン済みなら、作成フォームが見られるか
    public function test_authenticated_user_can_view_create_form()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->get('/posts/create'); // 実行: ログインした状態で開く

        $response->assertStatus(200); // 検証: 200(成功)が返る
    }

    // 【正常系】ログイン済みなら、投稿でき、詳細画面へ移動してDBに保存されるか
    public function test_authenticated_user_can_create_post()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/posts', [ // 実行: ログインした状態で投稿を送る
            'title'    => 'Test Post', // タイトル
            'content'  => 'This is a test post.', // 本文
            'category' => 'test', // カテゴリ
        ]);

        $post = Post::where('title', 'Test Post')->first(); // 保存された投稿を取り出す
        $response->assertRedirect(route('posts.show', $post)); // 検証: 作った投稿の詳細へ移動する
        $this->assertDatabaseHas('posts', [ // 検証: DB に保存されている
            'title'   => 'Test Post', // タイトルが一致
            'user_id' => $user->id, // 持ち主が、ログインしたユーザー
        ]);
    }

    // 【異常系】ゲストは、投稿できず、ログイン画面へ移動するか
    public function test_guest_cannot_create_post()
    {
        $response = $this->post('/posts', [ // 実行: ログインせずに投稿を送る
            'title'    => 'Test Post', // タイトル
            'content'  => 'This is a test post.', // 本文
            'category' => 'test', // カテゴリ
        ]);

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
        $this->assertDatabaseMissing('posts', ['title' => 'Test Post']); // 検証: 保存されていない
    }

    // ---------- バリデーション ----------

    // 【異常系】タイトルが空ならエラーになるか
    public function test_post_requires_title()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/posts', [ // 実行: タイトルを空にして送る
            'title'    => '', // タイトル(空)
            'content'  => 'This is a test post.', // 本文
            'category' => 'test', // カテゴリ
        ]);

        $response->assertSessionHasErrors(['title']); // 検証: title のエラーがある
    }

    // 【異常系】本文が空ならエラーになるか
    public function test_post_requires_content()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/posts', [ // 実行: 本文を空にして送る
            'title'    => 'Test Post', // タイトル
            'content'  => '', // 本文(空)
            'category' => 'test', // カテゴリ
        ]);

        $response->assertSessionHasErrors(['content']); // 検証: content のエラーがある
    }

    // 【異常系】カテゴリが空ならエラーになるか
    public function test_post_requires_category()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/posts', [ // 実行: カテゴリを空にして送る
            'title'    => 'Test Post', // タイトル
            'content'  => 'This is a test post.', // 本文
            'category' => '', // カテゴリ(空)
        ]);

        $response->assertSessionHasErrors(['category']); // 検証: category のエラーがある
    }

    // 【境界値】タイトルが200文字ちょうど(上限)なら、保存できるか
    public function test_title_at_max_length_is_accepted()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/posts', [ // 実行: 200文字のタイトルで送る
            'title'    => str_repeat('a', 200), // タイトル(a を200個)
            'content'  => 'This is a test post.', // 本文
            'category' => 'test', // カテゴリ
        ]);

        $response->assertSessionHasNoErrors(); // 検証: エラーがない
    }

    // 【境界値】タイトルが201文字(上限を1つ超える)なら、エラーになるか
    public function test_title_over_max_length_is_rejected()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/posts', [ // 実行: 201文字のタイトルで送る
            'title'    => str_repeat('a', 201), // タイトル(a を201個)
            'content'  => 'This is a test post.', // 本文
            'category' => 'test', // カテゴリ
        ]);

        $response->assertSessionHasErrors(['title']); // 検証: title のエラーがある
    }

    // ---------- 更新 ----------

    // 【正常系】持ち主は、投稿を更新でき、詳細画面へ移動するか
    public function test_owner_can_update_post()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $post = Post::factory()->create(['user_id' => $user->id]); // 準備: そのユーザーの投稿を作る

        $response = $this->actingAs($user)->put(route('posts.update', $post), [ // 実行: 持ち主として更新を送る
            'title'    => 'Updated Title', // 新しいタイトル
            'content'  => 'Updated content.', // 新しい本文
            'category' => 'updated', // 新しいカテゴリ
        ]);

        $response->assertRedirect(route('posts.show', $post)); // 検証: 詳細画面へ移動する
        $this->assertDatabaseHas('posts', [ // 検証: DB が書き換わっている
            'id'    => $post->id, // 同じ投稿で
            'title' => 'Updated Title', // タイトルが新しくなっている
        ]);
    }

    // 【認可】他人の投稿は、更新できず、403 で拒否されるか
    public function test_other_user_cannot_update_post()
    {
        $owner = User::factory()->create(); // 準備: 持ち主のユーザーを作る
        $other = User::factory()->create(); // 準備: 別のユーザーを作る
        $post = Post::factory()->create(['user_id' => $owner->id, 'title' => 'Original']); // 準備: 持ち主の投稿を作る

        $response = $this->actingAs($other)->put(route('posts.update', $post), [ // 実行: 別のユーザーとして更新を送る
            'title'    => 'Hacked Title', // 書き換えようとするタイトル
            'content'  => 'Hacked content.', // 書き換えようとする本文
            'category' => 'hacked', // 書き換えようとするカテゴリ
        ]);

        $response->assertForbidden(); // 検証: 403(禁止)が返る
        $this->assertDatabaseHas('posts', ['id' => $post->id, 'title' => 'Original']); // 検証: タイトルが元のまま
    }

    // 【認可】他人の投稿の編集画面は、開けず、403 で拒否されるか
    public function test_other_user_cannot_view_edit_form()
    {
        $owner = User::factory()->create(); // 準備: 持ち主のユーザーを作る
        $other = User::factory()->create(); // 準備: 別のユーザーを作る
        $post = Post::factory()->create(['user_id' => $owner->id]); // 準備: 持ち主の投稿を作る

        $response = $this->actingAs($other)->get(route('posts.edit', $post)); // 実行: 別のユーザーとして編集画面を開く

        $response->assertForbidden(); // 検証: 403(禁止)が返る
    }

    // 【異常系】ゲストは、更新できず、ログイン画面へ移動するか
    public function test_guest_cannot_update_post()
    {
        $post = Post::factory()->create(['title' => 'Original']); // 準備: ダミーの投稿を作る

        $response = $this->put(route('posts.update', $post), [ // 実行: ログインせずに更新を送る
            'title'    => 'Hacked Title', // 書き換えようとするタイトル
            'content'  => 'Hacked content.', // 書き換えようとする本文
            'category' => 'hacked', // 書き換えようとするカテゴリ
        ]);

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
    }

    // ---------- 削除 ----------

    // 【正常系】持ち主は、投稿を削除でき、一覧へ移動するか
    public function test_owner_can_delete_post()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $post = Post::factory()->create(['user_id' => $user->id]); // 準備: そのユーザーの投稿を作る

        $response = $this->actingAs($user)->delete(route('posts.destroy', $post)); // 実行: 持ち主として削除を送る

        $response->assertRedirect(route('posts.index')); // 検証: 一覧へ移動する
        $this->assertDatabaseMissing('posts', ['id' => $post->id]); // 検証: DB から消えている
    }

    // 【認可】他人の投稿は、削除できず、403 で拒否されるか
    public function test_other_user_cannot_delete_post()
    {
        $owner = User::factory()->create(); // 準備: 持ち主のユーザーを作る
        $other = User::factory()->create(); // 準備: 別のユーザーを作る
        $post = Post::factory()->create(['user_id' => $owner->id]); // 準備: 持ち主の投稿を作る

        $response = $this->actingAs($other)->delete(route('posts.destroy', $post)); // 実行: 別のユーザーとして削除を送る

        $response->assertForbidden(); // 検証: 403(禁止)が返る
        $this->assertDatabaseHas('posts', ['id' => $post->id]); // 検証: 投稿が残っている
    }

    // 【異常系】ゲストは、削除できず、ログイン画面へ移動するか
    public function test_guest_cannot_delete_post()
    {
        $post = Post::factory()->create(); // 準備: ダミーの投稿を作る

        $response = $this->delete(route('posts.destroy', $post)); // 実行: ログインせずに削除を送る

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
        $this->assertDatabaseHas('posts', ['id' => $post->id]); // 検証: 投稿が残っている
    }
}
