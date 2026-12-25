# coachtech 勤怠管理アプリ

## 環境構築

```bash
git clone https://github.com/yukari-moriya/attendance-app.git
cd attendance-app
cp .env.example .env
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php82-composer:latest \
    composer install --ignore-platform-reqs
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

初回の `./vendor/bin/sail up -d` のあと、MySQL の準備に 20 秒ほどかかる。準備が終わる前に `migrate --seed` を実行すると `Connection refused` で失敗するので、そのときは少し待ってから `./vendor/bin/sail artisan migrate --seed` をもう一度実行する。

## 使用技術（実行環境）

- PHP 8.2
- Laravel 10.x
- Laravel Fortify 1.x
- MySQL 8.4
- Mailpit
- Docker（Laravel Sail）
- phpMyAdmin

## ER図

```mermaid
erDiagram
    users {
        bigint id PK
        varchar(255) name
        varchar(255) email UK
        timestamp email_verified_at
        varchar(255) password
        tinyint(1) admin_status
        varchar(100) remember_token
        timestamp created_at
        timestamp updated_at
    }
    attendance_records {
        bigint id PK
        bigint user_id FK
        date worked_on
        time clock_in_at
        time clock_out_at
        varchar(255) comment
        timestamp created_at
        timestamp updated_at
    }
    breaks {
        bigint id PK
        bigint attendance_record_id FK
        time started_at
        time ended_at
        timestamp created_at
        timestamp updated_at
    }
    correction_requests {
        bigint id PK
        bigint attendance_record_id FK
        time clock_in_at
        time clock_out_at
        varchar(255) comment
        varchar(20) status
        timestamp created_at
        timestamp updated_at
    }
    correction_request_breaks {
        bigint id PK
        bigint correction_request_id FK
        time started_at
        time ended_at
        timestamp created_at
        timestamp updated_at
    }

    users ||--o{ attendance_records : "1対多"
    attendance_records ||--o{ breaks : "1対多"
    attendance_records ||--o{ correction_requests : "1対多"
    correction_requests ||--o{ correction_request_breaks : "1対多"
```

## URL

- 開発環境: http://localhost/
- phpMyAdmin: http://localhost:8080/
- Mailpit: http://localhost:8025/

## ログイン情報

3 人とも `migrate --seed` で作られる。

| 種別 | メールアドレス | パスワード | ログイン画面 |
|---|---|---|---|
| 一般ユーザー | user1@example.com | password | http://localhost/login |
| 一般ユーザー | user2@example.com | password | http://localhost/login |
| 管理者 | user3@example.com | password | http://localhost/admin/login |

管理者は、同じメールアドレスとパスワードで http://localhost/login からもログインできる。管理者の画面は http://localhost/admin/login から、打刻などの一般ユーザーの画面は http://localhost/login からログインして使う。

## 使うときの注意

- 勤怠詳細（一般ユーザーの修正申請と、管理者の直接修正）で入力する時刻は、半角の `09:00` の形にする。`9:00` や `0900`、全角の数字はエラーになる。
- 一般ユーザーの画面と管理者の画面には、同時にはログインできない。もう一方を使うときは、ログアウトしてからログインし直す。
