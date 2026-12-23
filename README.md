# Bookshelf App

書籍・レビュー・お気に入り・読書計画・マイ読書レポートを管理できる Laravel 製 Web アプリケーションです。  
Sanctum による REST API（`/api/v1/books`）や、日次バッチによるリマインダー通知・期限切れ自動失効機能も備えています。

## 使用技術

- **Backend**: PHP / Laravel 10.x
- **Auth**: Laravel Fortify（Web）/ Laravel Sanctum（API Bearer トークン）
- **Database**: MySQL（Laravel Sail）
- **Frontend**: Blade / Tailwind CSS / Vite
- **Test / Lint**: PHPUnit / Laravel Pint

## 環境構築

ホスト側に PHP / Composer がなくても、Docker Desktop と Laravel Sail で構築できます。

```bash
# 1. クローン
git clone https://github.com/inagaki1223/bookshelf-app.git
cd bookshelf-app

# 2. 環境変数ファイル作成
cp .env.example .env

# 3. コンテナ起動
./vendor/bin/sail up -d

# 4. 依存インストール & キー生成
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate

# 5. DB マイグレーション & シーディング
./vendor/bin/sail artisan migrate:fresh --seed

# 6. フロントエンドビルド
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

## ER図

```mermaid
erDiagram
users ||--o{ books : creates
users ||--o{ reviews : writes
users ||--o{ favorites : saves
users ||--o{ review_likes : likes
users ||--o{ reading_plans : plans
users ||--o{ notifications : receives

    books ||--o{ reviews : has
    books ||--o{ favorites : favorited_in
    books ||--o{ reading_plans : targeted_in
    books ||--o{ book_genre : has
    genres ||--o{ book_genre : has

    reviews ||--o{ review_likes : liked_in

    users {
        bigint id PK
        string name
        string email UK
        string password
    }
    books {
        bigint id PK
        bigint user_id FK
        string title
        string author
        varchar_13 isbn UK
        date published_date
        text description
        string image_url
    }
    genres {
        bigint id PK
        string name UK
    }
    book_genre {
        bigint book_id FK
        bigint genre_id FK
    }
    reviews {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        int rating
        text body
    }
    favorites {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
    }
    review_likes {
        bigint id PK
        bigint user_id FK
        bigint review_id FK
    }
    reading_plans {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        varchar_30 status
        date target_date
        timestamp completed_at
    }
    notifications {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
    }
```

## API 一覧（v1 / Sanctum）

| Method      | Endpoint               | Route Name      | Auth             | 説明                                  |
| ----------- | ---------------------- | --------------- | ---------------- | ------------------------------------- |
| `GET`       | `/api/v1/books`        | `books.index`   | 不要             | 書籍一覧取得・検索・絞り込み          |
| `POST`      | `/api/v1/books`        | `books.store`   | Bearer           | 書籍作成（未認証 401 / 不正入力 422） |
| `GET`       | `/api/v1/books/{book}` | `books.show`    | 不要             | 書籍詳細取得（未存在 404）            |
| `PUT/PATCH` | `/api/v1/books/{book}` | `books.update`  | Bearer（所有者） | 書籍更新（非所有者 403）              |
| `DELETE`    | `/api/v1/books/{book}` | `books.destroy` | Bearer（所有者） | 書籍削除（非所有者 403）              |

### 主な環境変数（`.env`）

| キー                    | 説明                                      | 既定値 / 例                           |
| ----------------------- | ----------------------------------------- | ------------------------------------- |
| `GOOGLE_BOOKS_API_KEY`  | ISBN 検索で利用する Google Books API キー | （任意・未設定でも動作可）            |
| `GOOGLE_BOOKS_BASE_URL` | Google Books API のベース URL             | `https://www.googleapis.com/books/v1` |

### デモアカウント（Seeder 投入データ）

`migrate:fresh --seed` 実行後、以下のユーザーでログインできます（パスワードはいずれも `password`）。

| 氏名     | メールアドレス          | パスワード |
| -------- | ----------------------- | ---------- |
| 山田太郎 | `yamada@example.com`    | `password` |
| 鈴木花子 | `suzuki@example.com`    | `password` |
| 田中一郎 | `tanaka@example.com`    | `password` |
| 佐藤美咲 | `sato@example.com`      | `password` |
| 高橋健太 | `takahashi@example.com` | `password` |

## バッチ処理・テスト実績

```bash
# 読書計画のリマインダー通知送信・期限切れ自動失効
./vendor/bin/sail artisan reading-plans:process

# 全テスト + カバレッジ計測（目標 80% 以上）
./vendor/bin/sail artisan test --coverage --min=80

# Laravel Pint チェック / 自動整形
./vendor/bin/sail pint --test
./vendor/bin/sail pint
```

テスト結果: 55 passed (277 assertions)
コードカバレッジ: 88.4%

## 開発環境URL

- **Web アプリケーション**: http://localhost
- **API ベース URL**: http://localhost/api/v1

## 作成者

- **inagaki**（GitHub: [@inagaki1223](https://github.com/inagaki1223)）
