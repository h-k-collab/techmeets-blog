<?php

// PHP ファイルの始まり

namespace App\Services; // このファイルの住所(app/Services フォルダ)

use App\Models\Task; // タスクモデルを読み込む
use App\Repositories\TaskRepository; // タスクの DB 操作(Repository)を読み込む
use Illuminate\Support\Facades\DB; // トランザクション(全部成功か、全部取り消し)の窓口
use Illuminate\Support\Facades\Log; // ログ記録の窓口

class TaskService // タスクに関する処理をまとめるクラス
{
    public function __construct(
        private TaskRepository $taskRepository // タスクの DB 操作を、Laravel が自動で渡してくれる
    ) {
    }

    // 追加
    public function createTask(array $data)
    {
        return DB::transaction(function () use ($data) { // 全部成功か、全部取り消しで、追加する
            $task = $this->taskRepository->create($data); // タスクを保存する

            Log::info('Task created', ['task_id' => $task->id]); // 追加をログに残す

            return $task; // 作ったタスクを返す
        });
    }

    // 完了・未完了の切り替え
    public function toggleCompletion(Task $task)
    {
        return DB::transaction(function () use ($task) { // 全部成功か、全部取り消しで、切り替える
            $updated = $this->taskRepository->update($task, [ // 完了フラグを反転して更新する
                'is_completed' => ! $task->is_completed, // 今の逆の値にする
            ]);

            Log::info('Task toggled', [ // 切り替えをログに残す
                'task_id'      => $updated->id, // タスクの番号
                'is_completed' => $updated->is_completed, // 切り替え後の状態
            ]);

            return $updated; // 更新したタスクを返す
        });
    }

    // 削除
    public function deleteTask(Task $task): void
    {
        DB::transaction(function () use ($task) { // 全部成功か、全部取り消しで、削除する(何も返さないので、return しない)
            $this->taskRepository->delete($task); // タスクを削除する

            Log::info('Task deleted', ['task_id' => $task->id]); // 削除をログに残す
        });
    }
}
