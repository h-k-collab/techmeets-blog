<?php

// PHP ファイルの始まり

namespace Tests\Feature; // このテストの住所(tests/Feature フォルダ)

use App\Models\Task; // タスクモデルを読み込む
use App\Models\User; // ユーザーモデルを読み込む
use Illuminate\Foundation\Testing\RefreshDatabase; // テストごとに DB をまっさらにする部品
use Tests\TestCase; // Laravel 用のテストの基本クラス

class TaskTest extends TestCase // タスク機能の Feature Test
{
    use RefreshDatabase; // 各テストの後、メモリ上の DB を作り直す(開発用 MySQL は触らない)

    // ---------- 一覧 ----------

    // 【異常系】ゲストは、一覧を見られず、ログイン画面へ移動するか
    public function test_guest_cannot_view_tasks()
    {
        $response = $this->get('/tasks'); // 実行: ログインせずに一覧を開く

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
    }

    // 【正常系】ログイン済みなら、自分のタスクが一覧に表示されるか
    public function test_user_can_see_own_tasks()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        Task::factory()->create(['user_id' => $user->id, 'title' => 'My Task']); // 準備: 自分のタスクを作る

        $response = $this->actingAs($user)->get('/tasks'); // 実行: ログインして一覧を開く

        $response->assertSee('My Task'); // 検証: 自分のタスクが表示されている
    }

    // 【認可】他人のタスクは、一覧に表示されないか(他人に漏れない)
    public function test_user_cannot_see_other_users_tasks()
    {
        $user = User::factory()->create(); // 準備: 自分のユーザーを作る
        $other = User::factory()->create(); // 準備: 別のユーザーを作る
        Task::factory()->create(['user_id' => $other->id, 'title' => 'Secret Task']); // 準備: 他人のタスクを作る

        $response = $this->actingAs($user)->get('/tasks'); // 実行: 自分としてログインして一覧を開く

        $response->assertDontSee('Secret Task'); // 検証: 他人のタスクは表示されない
    }

    // ---------- 追加 ----------

    // 【正常系】タスクを追加でき、一覧へ移動し、DB に保存されるか
    public function test_user_can_create_task()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/tasks', [ // 実行: ログインしてタスクを送る
            'title'    => 'New Task', // タイトル
            'due_date' => '2026-12-31', // 期限
        ]);

        $response->assertRedirect(route('tasks.index')); // 検証: 一覧へ移動する
        $this->assertDatabaseHas('tasks', [ // 検証: DB に保存されている
            'title'   => 'New Task', // タイトルが一致
            'user_id' => $user->id, // 持ち主が、ログインしたユーザー
        ]);
    }

    // 【正常系】期限(due_date)なしでも、追加できるか
    public function test_task_can_be_created_without_due_date()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/tasks', [ // 実行: 期限を送らずに送信する
            'title' => 'No Due Date', // タイトルだけ
        ]);

        $response->assertSessionHasNoErrors(); // 検証: エラーがない
    }

    // 【異常系】ゲストは、追加できず、ログイン画面へ移動するか
    public function test_guest_cannot_create_task()
    {
        $response = $this->post('/tasks', ['title' => 'New Task']); // 実行: ログインせずに送る

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
    }

    // ---------- バリデーション ----------

    // 【異常系】タイトルが空ならエラーになるか
    public function test_task_requires_title()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/tasks', ['title' => '']); // 実行: タイトルを空にして送る

        $response->assertSessionHasErrors(['title']); // 検証: title のエラーがある
    }

    // 【境界値】タイトルが100文字ちょうど(上限)なら、追加できるか
    public function test_title_at_max_length_is_accepted()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/tasks', [ // 実行: 100文字のタイトルで送る
            'title' => str_repeat('a', 100), // タイトル(a を100個)
        ]);

        $response->assertSessionHasNoErrors(); // 検証: エラーがない
    }

    // 【境界値】タイトルが101文字(上限を1つ超える)なら、エラーになるか
    public function test_title_over_max_length_is_rejected()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/tasks', [ // 実行: 101文字のタイトルで送る
            'title' => str_repeat('a', 101), // タイトル(a を101個)
        ]);

        $response->assertSessionHasErrors(['title']); // 検証: title のエラーがある
    }

    // 【異常系】期限が日付ではない文字なら、エラーになるか
    public function test_due_date_must_be_a_date()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/tasks', [ // 実行: 日付ではない期限で送る
            'title'    => 'Bad Date', // タイトル
            'due_date' => 'not-a-date', // 期限(日付ではない文字)
        ]);

        $response->assertSessionHasErrors(['due_date']); // 検証: due_date のエラーがある
    }

    // ---------- 完了の切り替え ----------

    // 【正常系】未完了のタスクを切り替えると、完了になるか
    public function test_owner_can_complete_task()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $task = Task::factory()->create(['user_id' => $user->id, 'is_completed' => false]); // 準備: 未完了のタスクを作る

        $this->actingAs($user)->patch(route('tasks.toggle', $task)); // 実行: 持ち主として、切り替えを送る

        $this->assertTrue($task->fresh()->is_completed); // 検証: DB を読み直すと、完了になっている
    }

    // 【正常系】完了のタスクを切り替えると、未完了に戻るか
    public function test_owner_can_uncomplete_task()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $task = Task::factory()->create(['user_id' => $user->id, 'is_completed' => true]); // 準備: 完了のタスクを作る

        $this->actingAs($user)->patch(route('tasks.toggle', $task)); // 実行: 持ち主として、切り替えを送る

        $this->assertFalse($task->fresh()->is_completed); // 検証: DB を読み直すと、未完了に戻っている
    }

    // 【認可】他人のタスクは、切り替えられず、403 で拒否されるか
    public function test_other_user_cannot_toggle_task()
    {
        $owner = User::factory()->create(); // 準備: 持ち主のユーザーを作る
        $other = User::factory()->create(); // 準備: 別のユーザーを作る
        $task = Task::factory()->create(['user_id' => $owner->id, 'is_completed' => false]); // 準備: 持ち主の未完了タスクを作る

        $response = $this->actingAs($other)->patch(route('tasks.toggle', $task)); // 実行: 別のユーザーとして切り替えを送る

        $response->assertForbidden(); // 検証: 403(禁止)が返る
        $this->assertFalse($task->fresh()->is_completed); // 検証: 未完了のまま
    }

    // ---------- 削除 ----------

    // 【正常系】持ち主は、タスクを削除でき、一覧へ移動するか
    public function test_owner_can_delete_task()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $task = Task::factory()->create(['user_id' => $user->id]); // 準備: そのユーザーのタスクを作る

        $response = $this->actingAs($user)->delete(route('tasks.destroy', $task)); // 実行: 持ち主として削除を送る

        $response->assertRedirect(route('tasks.index')); // 検証: 一覧へ移動する
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]); // 検証: DB から消えている
    }

    // 【認可】他人のタスクは、削除できず、403 で拒否されるか
    public function test_other_user_cannot_delete_task()
    {
        $owner = User::factory()->create(); // 準備: 持ち主のユーザーを作る
        $other = User::factory()->create(); // 準備: 別のユーザーを作る
        $task = Task::factory()->create(['user_id' => $owner->id]); // 準備: 持ち主のタスクを作る

        $response = $this->actingAs($other)->delete(route('tasks.destroy', $task)); // 実行: 別のユーザーとして削除を送る

        $response->assertForbidden(); // 検証: 403(禁止)が返る
        $this->assertDatabaseHas('tasks', ['id' => $task->id]); // 検証: タスクが残っている
    }

    // 【異常系】ゲストは、削除できず、ログイン画面へ移動するか
    public function test_guest_cannot_delete_task()
    {
        $task = Task::factory()->create(); // 準備: ダミーのタスクを作る

        $response = $this->delete(route('tasks.destroy', $task)); // 実行: ログインせずに削除を送る

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
        $this->assertDatabaseHas('tasks', ['id' => $task->id]); // 検証: タスクが残っている
    }
}
