<?php

// PHP ファイルの始まり

namespace Tests\Feature; // このテストの住所(tests/Feature フォルダ)

use App\Models\Product; // 商品モデルを読み込む
use App\Models\User; // ユーザーモデルを読み込む
use Illuminate\Foundation\Testing\RefreshDatabase; // テストごとに DB をまっさらにする部品
use Tests\TestCase; // Laravel 用のテストの基本クラス

class ProductTest extends TestCase // 商品機能の Feature Test
{
    use RefreshDatabase; // 各テストの後、メモリ上の DB を作り直す(開発用 MySQL は触らない)

    // 正しい入力の見本を返す(テストごとに、変えたい項目だけ、上書きして使う)
    private function validData(array $overrides = []): array
    {
        return array_merge([ // 見本に、上書き分を重ねて返す
            'name'     => 'Test Product', // 商品名
            'price'    => 1000, // 価格
            'stock'    => 10, // 在庫
            'category' => 'test', // カテゴリ
        ], $overrides); // 上書き分(例: price を -1 にする)
    }

    // ---------- 表示 ----------

    // 【異常系】ゲストは、一覧を見られず、ログイン画面へ移動するか
    public function test_guest_cannot_view_products()
    {
        $response = $this->get('/products'); // 実行: ログインせずに一覧を開く

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
    }

    // 【正常系】ログイン済みなら、一覧が見られるか
    public function test_user_can_view_products_index()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        Product::factory()->count(3)->create(); // 準備: ダミーの商品を3件作る

        $response = $this->actingAs($user)->get('/products'); // 実行: ログインして一覧を開く

        $response->assertStatus(200); // 検証: 200(成功)が返る
        $response->assertViewIs('products.index'); // 検証: 一覧のビューが使われる
    }

    // 【正常系】ログイン済みなら、作成フォームが見られるか
    public function test_user_can_view_create_form()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->get('/products/create'); // 実行: ログインして作成フォームを開く

        $response->assertStatus(200); // 検証: 200(成功)が返る
    }

    // 【正常系】ログイン済みなら、詳細が見られるか
    public function test_user_can_view_product_detail()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $product = Product::factory()->create(); // 準備: ダミーの商品を作る

        $response = $this->actingAs($user)->get(route('products.show', $product)); // 実行: ログインして詳細を開く

        $response->assertStatus(200); // 検証: 200(成功)が返る
    }

    // 【正常系】ログイン済みなら、編集フォームが見られるか
    public function test_user_can_view_edit_form()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $product = Product::factory()->create(); // 準備: ダミーの商品を作る

        $response = $this->actingAs($user)->get(route('products.edit', $product)); // 実行: ログインして編集フォームを開く

        $response->assertStatus(200); // 検証: 200(成功)が返る
    }

    // ---------- 作成 ----------

    // 【正常系】商品を作成でき、詳細画面へ移動し、DB に保存されるか
    public function test_user_can_create_product()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/products', $this->validData()); // 実行: 正しい入力で送る

        $product = Product::where('name', 'Test Product')->first(); // 保存された商品を取り出す
        $response->assertRedirect(route('products.show', $product)); // 検証: 作った商品の詳細へ移動する
        $this->assertDatabaseHas('products', ['name' => 'Test Product', 'price' => 1000]); // 検証: DB に保存されている
    }

    // 【異常系】ゲストは、作成できず、ログイン画面へ移動するか
    public function test_guest_cannot_create_product()
    {
        $response = $this->post('/products', $this->validData()); // 実行: ログインせずに送る

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
        $this->assertDatabaseMissing('products', ['name' => 'Test Product']); // 検証: 保存されていない
    }

    // 【正常系】説明(description)なしでも、作成できるか
    public function test_description_is_optional()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/products', $this->validData()); // 実行: description を含まない入力で送る

        $response->assertSessionHasNoErrors(); // 検証: エラーがない
    }

    // ---------- バリデーション ----------

    // 【異常系】商品名が空ならエラーになるか
    public function test_product_requires_name()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/products', $this->validData(['name' => ''])); // 実行: 商品名を空にして送る

        $response->assertSessionHasErrors(['name']); // 検証: name のエラーがある
    }

    // 【境界値】商品名が100文字ちょうど(上限)なら、受け付けるか
    public function test_name_at_max_length_is_accepted()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/products', $this->validData(['name' => str_repeat('a', 100)])); // 実行: 100文字で送る

        $response->assertSessionHasNoErrors(); // 検証: エラーがない
    }

    // 【境界値】商品名が101文字(上限を1つ超える)なら、エラーになるか
    public function test_name_over_max_length_is_rejected()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/products', $this->validData(['name' => str_repeat('a', 101)])); // 実行: 101文字で送る

        $response->assertSessionHasErrors(['name']); // 検証: name のエラーがある
    }

    // 【境界値】価格が0(下限ちょうど)なら、受け付けるか
    public function test_price_at_lower_boundary_is_accepted()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/products', $this->validData(['price' => 0])); // 実行: 価格0で送る

        $response->assertSessionHasNoErrors(); // 検証: エラーがない
    }

    // 【境界値】価格が-1(下限の1つ外)なら、エラーになるか
    public function test_price_below_lower_boundary_is_rejected()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/products', $this->validData(['price' => -1])); // 実行: 価格-1で送る

        $response->assertSessionHasErrors(['price']); // 検証: price のエラーがある
    }

    // 【異常系】価格が整数ではない文字なら、エラーになるか
    public function test_price_must_be_integer()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/products', $this->validData(['price' => 'abc'])); // 実行: 価格に文字を入れて送る

        $response->assertSessionHasErrors(['price']); // 検証: price のエラーがある
    }

    // 【境界値】在庫が-1(下限の1つ外)なら、エラーになるか
    public function test_stock_below_lower_boundary_is_rejected()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る

        $response = $this->actingAs($user)->post('/products', $this->validData(['stock' => -1])); // 実行: 在庫-1で送る

        $response->assertSessionHasErrors(['stock']); // 検証: stock のエラーがある
    }

    // ---------- 更新 ----------

    // 【正常系】商品を更新でき、詳細画面へ移動し、DB が書き換わるか
    public function test_user_can_update_product()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $product = Product::factory()->create(['name' => 'Before']); // 準備: 更新前の商品を作る

        $response = $this->actingAs($user)->put( // 実行: 更新を送る
            route('products.update', $product), // 更新の送り先
            $this->validData(['name' => 'After']) // 商品名だけ新しくした入力
        );

        $response->assertRedirect(route('products.show', $product)); // 検証: 詳細画面へ移動する
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'After']); // 検証: 商品名が新しくなっている
    }

    // ---------- 削除 ----------

    // 【正常系】商品を削除でき、一覧へ移動し、DB から消えるか
    public function test_user_can_delete_product()
    {
        $user = User::factory()->create(); // 準備: ダミーのユーザーを作る
        $product = Product::factory()->create(); // 準備: ダミーの商品を作る

        $response = $this->actingAs($user)->delete(route('products.destroy', $product)); // 実行: 削除を送る

        $response->assertRedirect(route('products.index')); // 検証: 一覧へ移動する
        $this->assertDatabaseMissing('products', ['id' => $product->id]); // 検証: DB から消えている
    }

    // 【異常系】ゲストは、削除できず、ログイン画面へ移動するか
    public function test_guest_cannot_delete_product()
    {
        $product = Product::factory()->create(); // 準備: ダミーの商品を作る

        $response = $this->delete(route('products.destroy', $product)); // 実行: ログインせずに削除を送る

        $response->assertRedirect('/login'); // 検証: ログイン画面へ移動する
        $this->assertDatabaseHas('products', ['id' => $product->id]); // 検証: 商品が残っている
    }
}
