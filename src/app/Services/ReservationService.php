<?php

// PHP ファイルの始まり

namespace App\Services; // このファイルの住所(app/Services フォルダ)

use App\Models\Event; // イベントモデルを読み込む
use App\Models\Reservation; // 予約モデルを読み込む
use App\Repositories\ReservationRepository; // 予約の DB 操作(Repository)を読み込む
use Illuminate\Support\Facades\DB; // トランザクション(全部成功か、全部取り消し)の窓口
use Illuminate\Support\Facades\Log; // ログ記録の窓口

class ReservationService // 予約に関する処理をまとめるクラス
{
    public function __construct(
        private ReservationRepository $reservationRepository // 予約の DB 操作を、Laravel が自動で渡してくれる
    ) {
    }

    // 予約の作成
    public function createReservation(Event $event, array $data)
    {
        return DB::transaction(function () use ($event, $data) { // 全部成功か、全部取り消しで、作成する
            $data['event_id'] = $event->id; // どのイベントの予約かを記録する

            $reservation = $this->reservationRepository->create($data); // 予約を保存する

            Log::info('Reservation created', [ // 作成をログに残す
                'reservation_id' => $reservation->id, // 予約の番号
                'event_id'       => $event->id, // イベントの番号
            ]);

            return $reservation; // 作った予約を返す
        });
    }

    // 予約のキャンセル
    public function cancelReservation(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation) { // 全部成功か、全部取り消しで、キャンセルする(何も返さないので、return しない)
            $this->reservationRepository->delete($reservation); // 予約を削除する

            Log::info('Reservation canceled', ['reservation_id' => $reservation->id]); // キャンセルをログに残す
        });
    }
}
