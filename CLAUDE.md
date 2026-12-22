# CourseHub

オンライン学習プラットフォーム。コーチがコースを作成し、受講生が学習・進捗管理する。

## 技術スタック

- PHP 8.2
- Laravel 10
- MySQL 8.0
- Blade + Tailwind CSS
- Laravel Sail（Docker 開発環境）

## 開発環境

すべてのコマンドは Sail 経由で実行する（ホストの `php` / `composer` / `npm` は使わない）。

```bash
./vendor/bin/sail up -d                    # 起動
./vendor/bin/sail artisan migrate          # マイグレーション
./vendor/bin/sail artisan db:seed          # シーディング
./vendor/bin/sail composer install         # Composer
./vendor/bin/sail npm run dev              # フロントエンドビルド
```

## ユーザーロール

- admin: 管理者
- coach: コーチ（コース作成）
- student: 受講生

## コース構造

Course > Chapter > Lesson > Quiz の階層構造。

- Course: コーチが作成するコース（`chapters()` を持つ）
- Chapter: コース内の章（`lessons()` を持つ）
- Lesson: 章内のレッスン。受講生の進捗は LessonProgress で管理
- Quiz: レッスンに紐づく小テスト（Lesson と 1:1）。Question / Option で構成され、回答は Submission に記録

受講登録は Enrollment（受講生と Course の関連）で管理する。

## テスト

```bash
./vendor/bin/sail artisan test
```

## コーディング規約・設計方針

`.claude/rules/` 配下を参照する（git.md、coding.md）。
README.md にも同様の記載があるが、食い違う場合は rules を優先する。
README のコマンド（`php artisan` など）は `./vendor/bin/sail` 経由に読み替える。
