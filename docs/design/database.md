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

- 勤怠は、1人につき1日1件（`UNIQUE(user_id, worked_on)`）。
- 修正申請は、勤怠を通してユーザーにつながる。申請するのは勤怠の本人だけなので、`user_id` は持たない。
- 日付と時刻は別々のカラムに持つ。日付をまたぐ勤務は扱わないため（D27）。
- ID と外部キーは、すべて `bigint unsigned`。

## テーブル定義

提出時に、アプリのテーブルがこの定義と一致しているか確認する。

**users**（Laravel 標準のマイグレーションに `admin_status` を足す）

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| name | varchar(255) | | ○ | | |
| email | varchar(255) | | ○ | | UNIQUE |
| email_verified_at | timestamp | | | | NULL 許可 |
| password | varchar(255) | | ○ | | |
| admin_status | tinyint(1) | | ○ | | 管理者なら 1。初期値 0（`boolean('admin_status')->default(false)`）。名前は仕様のとおり（D7・D15） |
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
- `users` には、標準のマイグレーションに `admin_status` を足す。まだ動いている DB がない新しいプロジェクトなので、変更用のマイグレーションは別に作らない。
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
| 公開 API 一覧（応用） | R | R | R | | |
| 公開 API 詳細（応用） | R | R | R | R | |
| 公開 API 登録（応用） | R | C・R（重複チェック） | R | | |
| 公開 API 更新（応用） | R | U・R（重複チェック） | R | | |
| 公開 API 削除（応用） | | D | D | D | D |
| シーディング | C | C | C | | |

- 直接修正と承認では、休憩を入力された内容に置き換える（今の休憩を消して作り直す）。breaks の C・D はこのため。
- 承認では、勤怠の出勤・退勤・休憩・備考を、申請の内容に置き換える（[rules.md](rules.md) の「修正申請の流れ」）。
- 勤怠詳細（一般）は、承認待ちの申請があれば、その申請の内容を読み取り専用で出す。correction_requests と correction_request_breaks の R はこのため。
- users に U・D はない（プロフィールの編集や退会がない）。attendance_records の D は、公開 API の削除だけ。休憩と修正申請は、外部キーの `ON DELETE CASCADE` で一緒に消える。ほかに correction_requests の D はない（却下・取り消しがない。D30）。
- 表に書くのは、各機能の目的にあたる操作だけ。次の読み取り（R）は書かない。
  - `auth` ミドルウェアが、ログイン中のユーザーを users から読む R。ログイン後のすべての画面で、リクエストごとに起きる。
  - ルートモデルバインディングが対象を取り出す R。
- ログアウトは users を読むだけで、書き込まない。ログイン画面に「ログイン状態を保存」がないので、トークンの付け替え（U）が起きない。

## モデル

| モデル | `$fillable` | リレーション・メソッド |
|---|---|---|
| `User` | `name`, `email`, `password` | `attendanceRecords()`: `hasMany(AttendanceRecord::class)`<br>`todayAttendanceRecord()`: `hasOne(AttendanceRecord::class)`。当日の勤怠<br>`correctionRequests()`: `hasManyThrough(CorrectionRequest::class, AttendanceRecord::class)`<br>`attendanceStatus(): string`: 打刻ステータス（[rules.md](rules.md)）<br>`clockIn(): AttendanceRecord`: 当日の勤怠を作る |
| `AttendanceRecord` | `user_id`, `worked_on`, `clock_in_at`, `clock_out_at`, `comment` | `user()`: `belongsTo(User::class)`<br>`breaks()`: `hasMany(BreakTime::class)`。開始時刻の順<br>`correctionRequests()`: `hasMany(CorrectionRequest::class)`<br>`pendingCorrectionRequest()`: `hasOne(CorrectionRequest::class)`。承認待ちの申請<br>`clockOut(): void`、`startBreak(): BreakTime`、`endBreak(): void`: 打刻（[rules.md](rules.md)）<br>`totalBreakMinutes(): int`、`totalWorkMinutes(): ?int`: 時間の計算（[rules.md](rules.md)）<br>`updateWithBreaks(array $attributes, array $breaks): void`: `DB::transaction()` の中で自分を `update()` し、休憩を置き換える。直接修正と承認で使う |
| `BreakTime` | `attendance_record_id`, `started_at`, `ended_at` | `attendanceRecord()`: `belongsTo(AttendanceRecord::class)` |
| `CorrectionRequest` | `attendance_record_id`, `clock_in_at`, `clock_out_at`, `comment` | `attendanceRecord()`: `belongsTo(AttendanceRecord::class)`<br>`breaks()`: `hasMany(CorrectionRequestBreak::class)`。開始時刻の順<br>`createWithBreaks(AttendanceRecord $attendanceRecord, array $attributes, array $breaks): CorrectionRequest`（static）: `DB::transaction()` の中で申請と休憩を作る<br>`approve(): void`: `DB::transaction()` の中で、勤怠を申請の内容に置き換え（`updateWithBreaks()`）、`status` を `approved` にする<br>`isPending(): bool`: 承認待ちか |
| `CorrectionRequestBreak` | `correction_request_id`, `started_at`, `ended_at` | `correctionRequest()`: `belongsTo(CorrectionRequest::class)` |

- `User` の `admin_status` は `$fillable` に入れない。会員登録のリクエストで管理者にされないようにするため。シーダーとファクトリーでは直接入れる。
- `User` は `admin_status` を `boolean` に、`AttendanceRecord` は `worked_on` を `date` にキャストする。
- `BreakTime` は `$table = 'breaks'` を指定する（D3）。
- `CorrectionRequest` は定数 `STATUS_PENDING`（`pending`）、`STATUS_APPROVED`（`approved`）、`STATUS_LABELS`（承認待ち・承認済み）を持つ。`status` は `$fillable` に入れず、`$attributes` で初期値を `pending` にし、`approve()` だけで変える。
- 打刻ステータスの定数は、[rules.md](rules.md) の「打刻ステータス」で決める。
- 提供 Blade が読む名前のアクセサは、「提供 Blade の名前との対応」で決める。
- 月次一覧と勤怠詳細などを表示用に組み立てるメソッド（D10）は、[screens.md](screens.md) の「Blade に渡す変数」で決める。
- `preventLazyLoading()`（D13）を有効にするため、リレーションは使う前に `with()` で読み込む。

## シーディング

| シーダー | 内容 |
|---|---|
| `UserSeeder` | 開発プロセスのとおり3件作る。どれもメール認証済み（`email_verified_at` に今の日時）、password は `password`<br>・user1（一般）: 山田 太郎 / `user1@example.com`<br>・user2（一般）: 佐藤 花子 / `user2@example.com`<br>・user3（管理者）: 鈴木 一郎 / `user3@example.com` / `admin_status` = true |
| `AttendanceRecordSeeder` | user1 以外のユーザー（管理者を含む）に、前々月の1日から昨日までの平日の勤怠と休憩を作る。今日の分は作らない（打刻画面が「勤務外」から始まるようにする） |
| `AttendanceReportSeeder` | user1 に、開発プロセスの「user1 の意図的データ」の勤怠と休憩を作る（応用） |
| `DatabaseSeeder` | `UserSeeder` → `AttendanceRecordSeeder` → `AttendanceReportSeeder` の順に呼ぶ。`sail artisan db:seed` でまとめて投入できること |

`AttendanceRecordSeeder` の値（開発プロセスの「件数・日付分布は実運用に近い内容」に合わせる）:

| 項目 | 値 |
|---|---|
| 休み | 平日のおよそ 1 割を休みにする（勤怠を作らない） |
| 出勤 | 8:45〜9:15 のどこか（秒もばらつかせる） |
| 退勤 | 17:45〜19:30 のどこか |
| 休憩 | 毎日 12:00〜13:00。およそ 2 割の日は、15:00〜15:15 の休憩も足す |
| 備考 | NULL |

`AttendanceReportSeeder` の値（休憩はどれも 12:00〜13:00、備考は NULL）:

| 期間 | 日 | 出勤〜退勤 |
|---|---|---|
| 前の5か月 | 各月の平日を、月初から15日 | 9:00〜18:00 |
| 当月 | 今日を除く平日を、月初から17日。右の順に割り当てる | 9:00〜18:00 を10日、9:00〜20:00 を3日、9:30〜18:00 を2日、9:00〜17:00 を1日、8:00〜21:00 を1日 |

- 当月は、未来の日付も含める。いつ実行してもレポートの予測値（744時間など）と合い、user1 で今日の打刻も試せるようにするため（こちらで決めた）。
- 修正申請はシーダーで作らない（画面から作って確かめる）。
- テストで使うため、`AttendanceRecordFactory`、`BreakTimeFactory`、`CorrectionRequestFactory`、`CorrectionRequestBreakFactory` を作る。値は、9:00 出勤・18:00 退勤・12:00〜13:00 休憩の決まった値にする（テストで期待値を書きやすくするため）。`UserFactory` には `admin_status` = false を足し、管理者を作る `admin()` の状態を足す。

## 提供 Blade の名前との対応

DB のカラムとモデルの名前は、コーディング規約に合わせる（D15）。提供 Blade は変更できない（D14）ので、提供 Blade が使う名前には、次のところで変換する。`admin_status` は、仕様と提供 Blade の名前をそのままカラム名にする。変数とフォームの名前は、[screens.md](screens.md) に書く。

**モデルのアクセサ**（提供 Blade がモデルのまま読む画面で使う）

| モデル | 提供 Blade の名前 | 返すもの | 使う画面 |
|---|---|---|---|
| `User` | `attendance_status` | 打刻ステータスの文言（「勤務外」など） | PG03 |
| `AttendanceRecord` | `date` | `worked_on` | PG12 |
| | `clock_in`・`clock_out` | `clock_in_at`・`clock_out_at` | PG08 |
| `CorrectionRequest` | `approval_status` | `status` の文言（「承認待ち」「承認済み」） | PG12・PG13 |
| | `application_date` | `created_at`（D8） | PG12 |
| | `new_date` | 勤怠の `worked_on`（D8） | PG13 |
| | `new_clock_in`・`new_clock_out` | `clock_in_at`・`clock_out_at`（`09:00` の形） | PG13 |
| | `proposalBreaks` | `breaks` | PG13 |
| | `user` | 勤怠のユーザー | PG12 |
| | `AttendanceRecord` | `attendanceRecord`。大文字と小文字の違いで、先に読んだリレーションが使われず、もう一度読みに行くのを防ぐ（D13） | PG12 |
| `CorrectionRequestBreak` | `break_in`・`break_out` | `started_at`・`ended_at` | PG13 |

**配列のキー**（`toListRow()`・`toDetail()`。[screens.md](screens.md) の「Blade に渡す変数」）

| 提供 Blade の名前 | カラム | 使う画面 |
|---|---|---|
| `clock_in`・`clock_out` | `clock_in_at`・`clock_out_at` | PG04・PG05・PG09・PG11 |
| `break_in`・`break_out` | `started_at`・`ended_at` | PG05・PG09 |
| `date` | `worked_on` | PG04・PG05・PG06・PG09・PG11 |
| `approval_status`・`application_date` | `status`・`created_at` | PG06 |
