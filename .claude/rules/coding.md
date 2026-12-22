- 変数名・メソッド名は camelCase、テーブル名・カラム名は snake_case
- Controller 名は単数形 + Controller（例: CourseController）
- モデルのリレーションは明示的に定義する

## バリデーション
- Controller ではバリデーションに Form Request を使用し、`app/Http/Requests/` に配置する
- 既存コードには `$request->validate()` が残っているが、新規コードでは必ず Form Request を使う（既存を触る場合も Form Request へ移行する）

## Controller / Service
- Controller は薄く保つ。複数モデルにまたがる処理や複雑なロジックは `app/Services/` の Service クラスに切り出す（例: EnrollmentService）
- 既存の Fat Controller（CoachCourseController など）は踏襲しない。新規コードでは Service に切り出す

## 認可
- リソースのアクセス制御は Policy で実装し、Controller で `$this->authorize()` を使う
- 新しい Policy は `AuthServiceProvider` の `$policies` に登録する
- 新規の Controller アクションでは、ルートの role ミドルウェアだけに頼らず `authorize()` を呼ぶ

## エラーハンドリング
- Blade 画面はリダイレクトでエラーを返し、フラッシュメッセージで結果を通知する

## イベント
- 重要なドメインイベントは Event/Listener パターンで実装し、`EventServiceProvider` に登録する

## テスト
- 新機能には Feature テストを書く
- テストメソッド名は `test_` プレフィックス

詳細は README.md のコーディング規約・設計方針セクションを参照
