<?php // PHP ファイルの始まり

// 検査する対象のフォルダとファイルを決める
$finder = PhpCsFixer\Finder::create()
    ->in(__DIR__) // このファイルがある場所(src/)以下を、対象にする
    ->exclude('vendor') // 外部の部品(vendor)は、対象にしない
    ->exclude('storage') // 一時ファイル置き場(storage)は、対象にしない
    ->exclude('bootstrap/cache') // キャッシュ置き場は、対象にしない
    ->exclude('node_modules') // JavaScript の部品は、対象にしない
    ->notName('*.blade.php'); // Blade の画面ファイルは、対象にしない(書き換えると壊れるため)

// 守る書式のルールを決める
return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true, // PHP の標準的な書式(PSR-12)に、そろえる
        'array_syntax' => ['syntax' => 'short'], // 配列は、array() ではなく、[] で書く
        'ordered_imports' => ['sort_algorithm' => 'alpha'], // use の行を、アルファベット順に並べる
        'no_unused_imports' => true, // 使っていない use を、取り除く
    ])
    ->setFinder($finder); // 上で決めた対象に、ルールを適用する