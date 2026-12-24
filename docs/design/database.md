# DB 設計

[目次に戻る](README.md)

## ER 図

```mermaid
erDiagram
    users {
        bigint id PK
        varchar(255) name
        varchar(255) email UK
        timestamp email_verified_at
        varchar(255) password
        tinyint(1) is_admin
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

- 勤怠は、1人につき1日1件（`UNIQUE(user_id, worked_on)`）。
- 修正申請は、勤怠を通してユーザーにつながる。申請するのは勤怠の本人だけなので、`user_id` は持たない。
- 日付と時刻は別々のカラムに持つ。日付をまたぐ勤務は扱わないため（D27）。
- ID と外部キーは、すべて `bigint unsigned`。

## テーブル定義

提出時に、アプリのテーブルがこの定義と一致しているか確認する。

**users**（Laravel 標準のマイグレーションに `is_admin` を足す）

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| name | varchar(255) | | ○ | | |
| email | varchar(255) | | ○ | | UNIQUE |
| email_verified_at | timestamp | | | | NULL 許可 |
| password | varchar(255) | | ○ | | |
| is_admin | tinyint(1) | | ○ | | 管理者なら 1。初期値 0（`boolean('is_admin')->default(false)`）。仕様での名前は `admin_status`（D7・D15） |
| remember_token | varchar(100) | | | | `$table->rememberToken()` |
| created_at / updated_at | timestamp | | | | `$table->timestamps()` |

**attendance_records**（勤怠）

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| user_id | bigint unsigned | | ○ | users.id | ON DELETE CASCADE（`foreignId()->constrained()->cascadeOnDelete()`） |
| worked_on | date | | ○ | | 勤務した日（出勤した日。D27） |
| clock_in_at | time | | ○ | | 出勤時刻。秒まで記録する（D31） |
| clock_out_at | time | | | | 退勤時刻。退勤するまで NULL |
| comment | varchar(255) | | | | 備考。打刻だけの日は NULL |
| created_at / updated_at | timestamp | | | | `$table->timestamps()` |
| （複合制約） | | | | | UNIQUE(user_id, worked_on) |

**breaks**（休憩。モデルは `BreakTime`。D3）

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| attendance_record_id | bigint unsigned | | ○ | attendance_records.id | ON DELETE CASCADE |
| started_at | time | | ○ | | 休憩の開始時刻 |
| ended_at | time | | | | 休憩の終了時刻。休憩から戻るまで NULL |
| created_at / updated_at | timestamp | | | | `$table->timestamps()` |

**correction_requests**（修正申請）

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| attendance_record_id | bigint unsigned | | ○ | attendance_records.id | ON DELETE CASCADE。修正したい勤怠 |
| clock_in_at | time | | ○ | | 申請する出勤時刻 |
| clock_out_at | time | | ○ | | 申請する退勤時刻 |
| comment | varchar(255) | | ○ | | 申請理由（画面の「備考」） |
| status | varchar(20) | | ○ | | `pending`（承認待ち）/ `approved`（承認済み）（D9） |
| created_at / updated_at | timestamp | | | | `$table->timestamps()`。`created_at` を申請日時として画面に出す（D8） |

**correction_request_breaks**（修正申請の休憩）

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| correction_request_id | bigint unsigned | | ○ | correction_requests.id | ON DELETE CASCADE |
| started_at | time | | ○ | | 申請する休憩の開始時刻 |
| ended_at | time | | ○ | | 申請する休憩の終了時刻。申請では開始・終了とも必須（D21） |
| created_at / updated_at | timestamp | | | | `$table->timestamps()` |

- Laravel 標準のテーブル（`password_reset_tokens`、`failed_jobs`、`personal_access_tokens`）はそのまま残す。`personal_access_tokens` は応用の公開 API（Sanctum）で使う。テーブルは全部で 8 個。
- 基本要件のあいだは、ER 図とテーブル仕様書には、アプリの5つのテーブルだけを書き、Laravel 標準の3つは書かない。`personal_access_tokens` を載せるかは、応用のあとに決める。
- `users` には、標準のマイグレーションに `is_admin` を足す。まだ動いている DB がない新しいプロジェクトなので、変更用のマイグレーションは別に作らない。
- マイグレーションは `sail artisan make:migration` で作る。外部キーの参照先を先に作るため、`attendance_records` → `breaks` → `correction_requests` → `correction_request_breaks` の順に実行されるようにする。

## CRUD 表

| 機能 | users | attendance_records | breaks | correction_requests | correction_request_breaks |
|---|---|---|---|---|---|
| 会員登録 | C・R（重複チェック） | | | | |
| ログイン（一般・管理者） | R | | | | |
| ログアウト（一般・管理者） | R | | | | |
| 打刻画面 | | R | R | | |
| 出勤 | | C・R（当日の勤怠の確認） | | | |
| 休憩入 | | R | C・R | | |
| 休憩戻 | | R | U | | |
| 退勤 | | U | R | | |
| 勤怠一覧（一般） | | R | R | | |
| 勤怠詳細（一般） | | R | R | R | R |
| 修正申請 | | R | | C・R（承認待ちの確認） | C |
| 申請一覧（一般） | | R | | R | |
| 日次勤怠一覧（管理者） | R | R | R | | |
| 勤怠詳細（管理者） | R | R | R | | |
| 直接修正（管理者） | | U | C・D | | |
| スタッフ一覧 | R | | | | |
| スタッフ別勤怠一覧 | R | R | R | | |
| 申請一覧（管理者） | R | R | | R | |
| 修正申請承認画面 | R | R | | R | R |
| 承認 | | U | C・D | U | R |
| シーディング | C | C | C | | |

- 直接修正と承認では、休憩を入力された内容に置き換える（今の休憩を消して作り直す）。breaks の C・D はこのため。
- 承認では、勤怠の出勤・退勤・休憩・備考を、申請の内容に置き換える（[rules.md](rules.md) の「修正申請の流れ」）。
- 勤怠詳細（一般）は、承認待ちの申請があれば、その申請の内容を読み取り専用で出す。correction_requests と correction_request_breaks の R はこのため。
- users に U・D はない（プロフィールの編集や退会がない）。attendance_records の D は、応用の公開 API で足す。correction_requests の D はない（却下・取り消しがない。D30）。
- 表に書くのは、各機能の目的にあたる操作だけ。次の読み取り（R）は書かない。
  - `auth` ミドルウェアが、ログイン中のユーザーを users から読む R。ログイン後のすべての画面で、リクエストごとに起きる。
  - ルートモデルバインディングが対象を取り出す R。
- ログアウトは users を読むだけで、書き込まない。ログイン画面に「ログイン状態を保存」がないので、トークンの付け替え（U）が起きない。

## モデル

| モデル | `$fillable` | リレーション・メソッド |
|---|---|---|
| `User` | `name`, `email`, `password` | `attendanceRecords()`: `hasMany(AttendanceRecord::class)`<br>`todayAttendanceRecord()`: `hasOne(AttendanceRecord::class)`。当日の勤怠<br>`correctionRequests()`: `hasManyThrough(CorrectionRequest::class, AttendanceRecord::class)`<br>`attendanceStatus(): string`、`attendanceStatusLabel(): string`: 打刻ステータスと、画面に出す文言（[rules.md](rules.md)）<br>`hasClockedOutToday(): bool`: 今日退勤したか。退勤後のヘッダーの出し分けに使う（[screens.md](screens.md)）<br>`clockIn(): AttendanceRecord`: 当日の勤怠を作る |
| `AttendanceRecord` | `user_id`, `worked_on`, `clock_in_at`, `clock_out_at`, `comment` | `user()`: `belongsTo(User::class)`<br>`breaks()`: `hasMany(BreakTime::class)`。開始時刻の順<br>`correctionRequests()`: `hasMany(CorrectionRequest::class)`<br>`pendingCorrectionRequest()`: `hasOne(CorrectionRequest::class)`。承認待ちの申請<br>`clockOut(): void`、`startBreak(): BreakTime`、`endBreak(): void`: 打刻（[rules.md](rules.md)）<br>`totalBreakMinutes(): int`、`totalWorkMinutes(): ?int`: 時間の計算（[rules.md](rules.md)）<br>`updateWithBreaks(array $attributes, array $breaks): void`: `DB::transaction()` の中で自分を `update()` し、休憩を置き換える。直接修正と承認で使う |
| `BreakTime` | `attendance_record_id`, `started_at`, `ended_at` | `attendanceRecord()`: `belongsTo(AttendanceRecord::class)` |
| `CorrectionRequest` | `attendance_record_id`, `clock_in_at`, `clock_out_at`, `comment` | `attendanceRecord()`: `belongsTo(AttendanceRecord::class)`<br>`breaks()`: `hasMany(CorrectionRequestBreak::class)`。開始時刻の順<br>`createWithBreaks(AttendanceRecord $attendanceRecord, array $attributes, array $breaks): CorrectionRequest`（static）: `DB::transaction()` の中で申請と休憩を作る<br>`approve(): void`: `DB::transaction()` の中で、勤怠を申請の内容に置き換え（`updateWithBreaks()`）、`status` を `approved` にする<br>`isPending(): bool`、`statusLabel(): string`: 状態と、画面に出す文言 |
| `CorrectionRequestBreak` | `correction_request_id`, `started_at`, `ended_at` | `correctionRequest()`: `belongsTo(CorrectionRequest::class)` |

- `User` の `is_admin` は `$fillable` に入れない。会員登録のリクエストで管理者にされないようにするため。シーダーとファクトリーでは直接入れる。
- `User` は `is_admin` を `boolean` に、`AttendanceRecord` は `worked_on` を `date` にキャストする。
- `BreakTime` は `$table = 'breaks'` を指定する（D3）。
- `CorrectionRequest` は定数 `STATUS_PENDING`（`pending`）、`STATUS_APPROVED`（`approved`）、`STATUS_LABELS`（承認待ち・承認済み）を持つ。`status` は `$fillable` に入れず、`$attributes` で初期値を `pending` にし、`approve()` だけで変える。
- 打刻ステータスの定数は、[rules.md](rules.md) の「打刻ステータス」で決める。
- 月次一覧と勤怠詳細を表示用に組み立てるメソッド（D10）は、[screens.md](screens.md) の「Blade に渡す変数」で決める。
- `preventLazyLoading()`（D13）を有効にするため、リレーションは使う前に `with()` で読み込む。

## シーディング

| シーダー | 内容 |
|---|---|
| `UserSeeder` | 開発プロセスのとおり3件作る。どれもメール認証済み（`email_verified_at` に今の日時）、password は `password`<br>・user1（一般）: 山田 太郎 / `user1@example.com`<br>・user2（一般）: 佐藤 花子 / `user2@example.com`<br>・user3（管理者）: 鈴木 一郎 / `user3@example.com` / `is_admin` = true |
| `AttendanceRecordSeeder` | 全ユーザー（管理者を含む）に、前々月の1日から昨日までの平日の勤怠と休憩を作る。今日の分は作らない（打刻画面が「勤務外」から始まるようにする） |
| `DatabaseSeeder` | `UserSeeder` → `AttendanceRecordSeeder` の順に呼ぶ。`sail artisan db:seed` でまとめて投入できること |

`AttendanceRecordSeeder` の値（開発プロセスの「件数・日付分布は実運用に近い内容」に合わせる）:

| 項目 | 値 |
|---|---|
| 休み | 平日のおよそ 1 割を休みにする（勤怠を作らない） |
| 出勤 | 8:45〜9:15 のどこか（秒もばらつかせる） |
| 退勤 | 17:45〜19:30 のどこか |
| 休憩 | 毎日 12:00〜13:00。およそ 2 割の日は、15:00〜15:15 の休憩も足す |
| 備考 | NULL |

- 応用に着手するときに、user1 の勤怠を開発プロセスの「user1 の意図的データ」に置き換える（D2。確認事項 C3）。
- 修正申請はシーダーで作らない（画面から作って確かめる）。
- テストで使うため、`AttendanceRecordFactory`、`BreakTimeFactory`、`CorrectionRequestFactory`、`CorrectionRequestBreakFactory` を作る。値は、9:00 出勤・18:00 退勤・12:00〜13:00 休憩の決まった値にする（テストで期待値を書きやすくするため）。`UserFactory` には `is_admin` = false を足し、管理者を作る `admin()` の状態を足す。

## 新旧の名前の対応

仕様と提供 Blade が使っている名前を、規約に合わせて次のように変える（D15）。画面に渡す変数の対応は、[screens.md](screens.md) に書く。

| 仕様・提供 Blade の名前 | 新しい名前 | 場所 |
|---|---|---|
| `admin_status` | `is_admin` | users のカラム |
| `date` | `worked_on` | attendance_records のカラム |
| `clock_in` / `clock_out` | `clock_in_at` / `clock_out_at` | attendance_records のカラム |
| `break_in` / `break_out` | `started_at` / `ended_at` | breaks のカラム |
| application、attendance correct request | correction request（`correction_requests`、`CorrectionRequest`） | 修正申請のテーブルとモデル |
| `new_clock_in` / `new_clock_out` | `clock_in_at` / `clock_out_at` | correction_requests のカラム |
| `proposalBreaks` | `breaks()`（`correction_request_breaks`、`CorrectionRequestBreak`） | 修正申請の休憩のリレーション・テーブル・モデル |
| `new_date` | なし（`attendanceRecord->worked_on` を使う） | D8 |
| `application_date` | なし（`created_at` を使う） | D8 |
| `approval_status` | `status`（画面の文言は `statusLabel()`） | correction_requests のカラム |
| `AttendanceRecord`（リレーション） | `attendanceRecord()` | CorrectionRequest のリレーション |
