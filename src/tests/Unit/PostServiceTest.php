<?php

// PHP ファイルの始まり

namespace Tests\Unit; // このテストの住所(tests/Unit フォルダ)

use App\Models\Post; // 投稿モデルを読み込む
use App\Models\User; // ユーザーモデルを読み込む
use App\Services\PostService; // テストする対象のサービスを読み込む
use Illuminate\Database\Eloquent\ModelNotFoundException; // 「見つからない」例外を読み込む
use Illuminate\Database\QueryException; // DB のエラー例外を読み込む
use Illuminate\Foundation\Testing\RefreshDatabase; // テストごとに DB をまっさらにする部品
use Illuminate\Support\Facades\Log; // ログ記録の窓口(記録されたか確かめるために使う)
use Tests\TestCase; // Laravel 用の基本クラス(DB やログが使える。PHPUnit の素のクラスとは別物)

class PostServiceTest extends TestCase // PostService のテストスイート
{
    use RefreshDatabase; // 各テストの後、メモリ上の DB を作り直す(開発用 MySQL は触らない)

    private PostService $service; // 各テストで使う、サービスを入れる箱

    // 各テストの直前に、自動で呼ばれる準備
    protected function setUp(): void
    {
        parent::setUp(); // 先に Laravel を起動する(これがないと app() が使えない)
        $this->service = app(PostService::class); // 必要な部品(Repository)ごと、自動で組み立てて取り出す
    }

    // 【正常系】投稿を作ると、DB に保存され、作った投稿が返るか
    public function test_create_post_saves_to_database()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $post = $this->service->createPost([ // 実行: サービスで投稿を作る
            'title'    => 'Service Post', // タイトル
            'content'  => 'Service content.', // 本文
            'category' => 'test', // カテゴリ
            'user_id'  => $user->id, // 持ち主
        ]);

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'title' => 'Service Post']); // 検証: DB に保存されている
    }

    // 【正常系】投稿を作ると、ログが残るか(あとで「何が起きたか」を追える)
    public function test_create_post_writes_log()
    {
        Log::spy(); // 準備: ログの呼び出しを記録するスパイに差し替える
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $post = $this->service->createPost([ // 実行: サービスで投稿を作る
            'title'    => 'Service Post', // タイトル
            'content'  => 'Service content.', // 本文
            'category' => 'test', // カテゴリ
            'user_id'  => $user->id, // 持ち主
        ]);

        Log::shouldHaveReceived('info') // 検証: info ログが、
            ->once() // 1回だけ、
            ->with('Post created', ['post_id' => $post->id]); // この内容で、記録された
    }

    // 【異常系】必須の列(category)が欠けると、例外になり、DB に何も残らないか
    public function test_create_post_fails_without_required_column()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        try { // 例外が出ても、このあとの検証まで進めるために囲む
            $this->service->createPost([ // 実行: category を渡さずに作る
                'title'   => 'No Category', // タイトル
                'content' => 'No category content.', // 本文
                'user_id' => $user->id, // 持ち主
            ]);
        } catch (QueryException $e) { // DB のエラーが出るのは、想定どおり
            // ここでは何もしない(出たこと自体が正しい)
        }

        $this->assertDatabaseCount('posts', 0); // 検証: 中途半端な投稿が、1件も残っていない
    }

    // 【境界値】タイトルが200文字ちょうどでも、そのまま保存されるか
    public function test_create_post_keeps_title_of_max_length()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $title = str_repeat('a', 200); // 準備: 200文字のタイトルを用意する

        $post = $this->service->createPost([ // 実行: 200文字のタイトルで作る
            'title'    => $title, // タイトル(200文字)
            'content'  => 'Boundary content.', // 本文
            'category' => 'test', // カテゴリ
            'user_id'  => $user->id, // 持ち主
        ]);

        $this->assertSame(200, mb_strlen($post->title)); // 検証: 200文字のまま、削られていない
    }

    // 【正常系】投稿を更新すると、DB の内容が書き換わるか
    public function test_update_post_changes_database()
    {
        $post = Post::factory()->create(['title' => 'Before']); // 準備: 更新前の投稿を作る

        $this->service->updatePost($post->id, [ // 実行: 投稿 ID を指定して更新する
            'title'    => 'After', // 新しいタイトル
            'content'  => 'After content.', // 新しい本文
            'category' => 'after', // 新しいカテゴリ
        ]);

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'title' => 'After']); // 検証: タイトルが新しくなっている
    }

    // 【異常系】存在しない投稿を更新しようとすると、「見つからない」例外になるか
    public function test_update_post_throws_exception_for_missing_post()
    {
        $this->expectException(ModelNotFoundException::class); // 準備: この例外が出るはず、と宣言

        $this->service->updatePost(999999, [ // 実行: 存在しない ID で更新する
            'title'    => 'After', // 新しいタイトル
            'content'  => 'After content.', // 新しい本文
            'category' => 'after', // 新しいカテゴリ
        ]);
    }
}
