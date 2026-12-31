<?php

// PHP ファイルの始まり

namespace Tests\Feature; // このテストの住所(tests/Feature フォルダ)

use App\Models\Event; // イベントモデルを読み込む
use App\Models\Reservation; // 予約モデルを読み込む
use App\Models\User; // ユーザーモデルを読み込む
use Illuminate\Foundation\Testing\RefreshDatabase; // テストごとに DB をまっさらにする部品
use Tests\TestCase; // Laravel 用のテストの基本クラス

class EventReservationTest extends TestCase // イベントと予約の Feature Test
{
    use RefreshDatabase; // 各テストの後、メモリ上の DB を作り直す(開発用 MySQL は触らない)

    // 正しい入力の見本を返す(テストごとに、変えたい項目だけ、上書きして使う)
    private function validData(array $overrides = []): array
    {
        return array_merge([ // 見本に、上書き分を重ねて返す
            'name'        => 'Taro Yamada', // 予約者名
            'email'       => 'taro@example.com', // メール
            'people'      => 2, // 人数
            'reserved_at' => '2026-12-31 10:00:00', // 予約日時
        ], $overrides); // 上書き分(例: people を 0 にする)
    }

    // ---------- イベントの表示(ログイン不要) ----------

    // 【正常系】ゲストでも、イベント一覧が見られるか
    public function test_guest_can_view_events_index()
    {
        Event::factory()->count(3)->create(); // 準備: ダミーのイベントを3件作る

        $response = $this->get('/events'); // 実行: ログインせずに一覧を開く

        $response->assertStatus(200); // 検証: 200(成功)が返る
        $response->assertViewIs('events.index'); // 検証: 一覧のビューが使われる
    }

    // 【正常系】ゲストでも、イベント詳細が見られるか
    public function test_guest_can_view_event_detail()
    {
        $event = Event::factory()->create(); // 準備: ダミーのイベントを作る

        $response = $this->get(route('events.show', $event)); // 実行: ログインせずに詳細を開く

        $response->assertStatus(200); // 検証: 200(成功)が返る
    }

    // 【異常系】存在しないイベントの詳細は、404 になるか
    public function test_event_detail_returns_404_for_missing_event()
    {
        $response = $this->get('/events/999999'); // 実行: 存在しない ID を開く

        $response->assertStatus(404); // 検証: 404(見つからない)が返る
    }

    // ---------- 予約の作成(ログイン不要) ----------

    // 【正常系】ゲストでも、予約でき、予約一覧へ移動し、DB に保存されるか
    public function test_guest_can_create_reservation()
    {
        $event = Event::factory()->create(); // 準備: 予約先のイベントを作る

        $response = $this->post(route('reservations.store', $event), $this->validData()); // 実行: ログインせずに予約を送る

        $response->assertRedirect(route('reservations.index')); // 検証: 予約一覧へ移動する
        $this->assertDatabaseHas('reservations', [ // 検証: DB に保存されている
            'event_id' => $event->id, // 予約先のイベントが一致
            'email'    => 'taro@example.com', // メールが一致
        ]);
    }

    // 【異常系】存在しないイベントへの予約は、404 になるか
    public function test_reservation_for_missing_event_returns_404()
    {
        $response = $this->post('/events/999999/reservations', $this->validData()); // 実行: 存在しないイベントに予約を送る

        $response->assertStatus(404); // 検証: 404(見つからない)が返る
    }

    // ---------- 予約のバリデーション ----------

    // 【異常系】名前が空ならエラーになるか
    public function test_reservation_requires_name()
    {
        $event = Event::factory()->create(); // 準備: 予約先のイベントを作る

        $response = $this->post(route('reservations.store', $event), $this->validData(['name' => ''])); // 実行: 名前を空にして送る

        $response->assertSessionHasErrors(['name']); // 検証: name のエラーがある
    }

    // 【異常系】メールの形式が正しくないと、エラーになるか
    public function test_reservation_requires_valid_email()
    {
        $event = Event::factory()->create(); // 準備: 予約先のイベントを作る

        $response = $this->post(route('reservations.store', $event), $this->validData(['email' => 'not-an-email'])); // 実行: 不正なメールで送る

        $response->assertSessionHasErrors(['email']); // 検証: email のエラーがある
    }

    // 【異常系】予約日時が空ならエラーになるか
    public function test_reservation_requires_reserved_at()
    {
        $event = Event::factory()->create(); // 準備: 予約先のイベントを作る

        $response = $this->post(route('reservations.store', $event), $this->validData(['reserved_at' => ''])); // 実行: 予約日時を空にして送る

        $response->assertSessionHasErrors(['reserved_at']); // 検証: reserved_at のエラーがある
    }

    // 【境界値】人数が1人(下限ちょうど)なら、受け付けるか
    public function test_people_at_lower_boundary_is_accepted()
    {
        $event = Event::factory()->create(); // 準備: 予約先のイベントを作る

        $response = $this->post(route('reservations.store', $event), $this->validData(['people' => 1])); // 実行: 1人で送る

        $response->assertSessionHasNoErrors(); // 検証: エラーがない
    }

    // 【境界値】人数が0人(下限の1つ外)なら、エラーになるか
    public function test_people_below_lower_boundary_is_rejected()
    {
        $event = Event::factory()->create(); // 準備: 予約先のイベントを作る

        $response = $this->post(route('reservations.store', $event), $this->validData(['people' => 0])); // 実行: 0人で送る

        $response->assertSessionHasErrors(['people']); // 検証: people のエラーがある
    }

    // 【境界値】人数が20人(上限ちょうど)なら、受け付けるか
    public function test_people_at_upper_boundary_is_accepted()
    {
        $event = Event::factory()->create(); // 準備: 予約先のイベントを作る

        $response = $this->post(route('reservations.store', $event), $this->validData(['people' => 20])); // 実行: 20人で送る

        $response->assertSessionHasNoErrors(); // 検証: エラーがない
    }

    // 【境界値】人数が21人(上限の1つ外)なら、エラーになるか
    public function test_people_above_upper_boundary_is_rejected()
    {
        $event = Event::factory()->create(); // 準備: 予約先のイベントを作る

        $response = $this->post(route('reservations.store', $event), $this->validData(['people' => 21])); // 実行: 21人で送る

        $response->assertSessionHasErrors(['people']); // 検証: people のエラーがある
    }

    // ---------- 予約の一覧・キャンセル(ログイン必須) ----------

    // 【異常系】ゲストは、予約一覧を見られず、ログイン画面へ移動するか
    public function test_guest_cannot_view_reservations()
    {
        $response = $this->get('/reservations'); // 実行: ログインせずに一覧を開く

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
    }

    // 【正常系】ログイン済みなら、予約一覧が見られるか
    public function test_user_can_view_reservations()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        Reservation::factory()->count(2)->create(); // 準備: ダミーの予約を2件作る

        $response = $this->actingAs($user)->get('/reservations'); // 実行: ログインして一覧を開く

        $response->assertStatus(200); // 検証: 200(成功)が返る
    }

    // 【正常系】ログイン済みなら、予約をキャンセルでき、DB から消えるか
    public function test_user_can_cancel_reservation()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $reservation = Reservation::factory()->create(); // 準備: ダミーの予約を作る

        $response = $this->actingAs($user)->delete(route('reservations.destroy', $reservation)); // 実行: キャンセルを送る

        $response->assertRedirect(route('reservations.index')); // 検証: 予約一覧へ移動する
        $this->assertDatabaseMissing('reservations', ['id' => $reservation->id]); // 検証: DB から消えている
    }

    // 【異常系】ゲストは、キャンセルできず、ログイン画面へ移動するか
    public function test_guest_cannot_cancel_reservation()
    {
        $reservation = Reservation::factory()->create(); // 準備: ダミーの予約を作る

        $response = $this->delete(route('reservations.destroy', $reservation)); // 実行: ログインせずにキャンセルを送る

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id]); // 検証: 予約が残っている
    }
}
