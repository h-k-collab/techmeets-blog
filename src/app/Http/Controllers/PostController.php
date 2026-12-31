<?php

// PHP ファイルの始まり

namespace App\Http\Controllers; // このファイルの住所(app/Http/Controllers フォルダ)

use App\Models\Post; // 投稿モデルを読み込む
use App\Repositories\PostRepository; // 投稿の DB 操作(Repository)を読み込む
use App\Services\PostService; // 投稿の処理(Service)を読み込む
use Illuminate\Http\Request; // リクエスト(送られてきた内容)を読み込む
use Illuminate\Support\Facades\Gate; // 認可(許可の判定)の窓口を読み込む
use Illuminate\Support\Facades\Storage; // ファイル保存(S3)の窓口を読み込む

class PostController extends Controller // 投稿の担当コントローラー
{
    public function __construct(// 必要な部品を、Laravel が、自動で渡してくれる
        private PostService $postService, // 投稿の処理(Service)
        private PostRepository $postRepository // 投稿の DB 操作(Repository)
    ) {
    }

    // 一覧
    public function index()
    {
        $posts = $this->postRepository->getPublished(); // 一覧用の投稿を取り出す(最新順、10件ずつ)
        return view('posts.index', compact('posts')); // 一覧の画面に、投稿を渡して表示する
    }

    // 作成フォーム
    public function create()
    {
        return view('posts.create'); // 作成フォームの画面を表示する
    }

    // 作成の保存
    public function store(Request $request)
    {
        $validated = $request->validate([ // 入力を検査する(不正ならエラーで戻る)
            'title'    => 'required|max:200', // タイトル: 必須、200文字まで
            'content'  => 'required', // 本文: 必須
            'category' => 'required|max:50', // カテゴリ: 必須、50文字まで
            'image'    => 'nullable|image|max:2048', // 画像: 空でもよい、画像ファイル、2MBまで
        ]);

        $validated['user_id'] = auth()->id(); // 持ち主として、ログイン中のユーザーを記録する

        if ($request->hasFile('image')) { // 画像が、送られてきたとき
            $validated['image_path'] = Storage::disk('s3')->put('images', $request->file('image')); // S3 に保存して、そのパスを記録する
        }
        unset($validated['image']); // ファイル本体は、DB に入れないので、取り除く

        $post = $this->postService->createPost($validated); // Service で投稿を保存する

        return redirect()->route('posts.show', $post) // 作った投稿の詳細へ移動する
            ->with('success', '投稿を作成しました'); // 成功メッセージを添える
    }

    // 詳細
    public function show(Post $post)
    {
        return view('posts.show', compact('post')); // 詳細の画面に、投稿を渡して表示する
    }

    // 編集フォーム
    public function edit(Post $post)
    {
        Gate::authorize('update', $post); // 持ち主だけ許可する(他人は 403)

        return view('posts.edit', compact('post')); // 編集フォームの画面を表示する
    }

    // 更新の保存
    public function update(Request $request, Post $post)
    {
        Gate::authorize('update', $post); // 持ち主だけ許可する(他人は 403)

        $validated = $request->validate([ // 入力を検査する
            'title'    => 'required|max:200', // タイトル: 必須、200文字まで
            'content'  => 'required', // 本文: 必須
            'category' => 'required|max:50', // カテゴリ: 必須、50文字まで
        ]);

        $post = $this->postService->updatePost($post->id, $validated); // Service で投稿を更新する

        return redirect()->route('posts.show', $post) // 更新した投稿の詳細へ移動する
            ->with('success', '投稿を更新しました'); // 成功メッセージを添える
    }

    // 削除
    public function destroy(Post $post)
    {
        Gate::authorize('delete', $post); // 持ち主だけ許可する(他人は 403)

        $this->postRepository->delete($post); // 投稿を削除する

        return redirect()->route('posts.index') // 一覧へ移動する
            ->with('success', '投稿を削除しました'); // 成功メッセージを添える
    }

    // いいね(Week 14 の TDD で追加。Refactor で、Service を通す形にそろえた)
    public function like(Post $post)
    {
        $this->postService->likePost($post, auth()->user()); // Service に任せて、ログイン中のユーザーが、いいねする

        return redirect()->route('posts.show', $post) // 投稿の詳細へ戻る
            ->with('success', 'いいねしました'); // 成功メッセージを添える
    }
}
