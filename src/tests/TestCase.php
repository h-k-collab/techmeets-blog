<?php

// PHP ファイルの始まり

namespace Tests; // このファイルの住所(tests フォルダ)

use Illuminate\Foundation\Testing\TestCase as BaseTestCase; // Laravel のテストの基本クラスを読み込む

abstract class TestCase extends BaseTestCase // すべてのテストの、共通の土台(直接は、使わない)
{
    // 各テストの直前に、自動で呼ばれる準備
    protected function setUp(): void
    {
        parent::setUp(); // 先に、Laravel を起動する

        // テストでは、Vite のビルド成果物(manifest.json)を使わない(CI には、ビルド成果物がないため)
        $this->withoutVite();
    }
}
