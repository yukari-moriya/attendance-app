# 画面設計

[目次に戻る](README.md)

画面の一覧とパスは画面設計（PG01〜PG13）に従う（D14・D16）。画面は提供 Blade・CSS を使う。提供物なので、直すのは、規約に合わないところ（D15）、画面設計と違うところ（D14）、そのままでは正しく動かないところだけにし、見た目は変えない。コントローラーとモデルは、提供 Blade が使う形で値を渡す。業務ルールは [rules.md](rules.md)、入力の検証は [validation.md](validation.md) に書く。

## ルーティング

| 画面 | メソッド | パス | コントローラー@アクション | ミドルウェア | ルート名 |
|---|---|---|---|---|---|
| — | GET | `/` | `HomeController@redirect` | — | `home` |
| PG01 会員登録 | GET | `/register` | Fortify | `guest` | `register` |
| | POST | `/register` | Fortify（`CreateNewUser`） | `guest` | — |
| PG02 ログイン | GET | `/login` | Fortify | `guest` | `login` |
| | POST | `/login` | Fortify | `guest` | — |
| — | POST | `/logout` | Fortify | `auth` | `logout` |
| PG03 勤怠登録 | GET | `/attendance` | `StampController@show` | `auth`、`role:staff` | `stamp.show` |
| | POST | `/attendance` | `StampController@store` | `auth`、`role:staff` | `stamp.store` |
| PG04 勤怠一覧 | GET | `/attendance/list` | `AttendanceRecordController@listMonthly` | `auth`、`role:staff` | `attendance-records.list-monthly` |
| PG05 勤怠詳細 | GET | `/attendance/detail/{attendanceRecord}` | `AttendanceRecordController@show` | `auth`、`role:staff` | `attendance-records.show` |
| | POST | `/attendance/detail/{attendanceRecord}` | `CorrectionRequestController@store` | `auth`、`role:staff`、`can:requestCorrection,attendanceRecord` | `correction-requests.store` |
| PG06・PG12 申請一覧 | GET | `/stamp_correction_request/list` | `CorrectionRequestController@list` | `auth` | `correction-requests.list` |
| PG07 管理者ログイン | GET | `/admin/login` | Fortify の `AuthenticatedSessionController@create` | `guest` | `admin.login` |
| | POST | `/admin/login` | Fortify の `AuthenticatedSessionController@store` | `guest` | — |
| — | POST | `/admin/logout` | Fortify の `AuthenticatedSessionController@destroy` | `auth` | `admin.logout` |
| PG08 日次勤怠一覧 | GET | `/admin/attendance/list` | `Admin\AttendanceRecordController@listDaily` | `auth`、`role:admin` | `admin.attendance-records.list-daily` |
| PG09 勤怠詳細 | GET | `/admin/attendance/{attendanceRecord}` | `Admin\AttendanceRecordController@show` | `auth`、`role:admin` | `admin.attendance-records.show` |
| | POST | `/admin/attendance/{attendanceRecord}` | `Admin\AttendanceRecordController@update` | `auth`、`role:admin` | `admin.attendance-records.update` |
| PG10 スタッフ一覧 | GET | `/admin/staff/list` | `Admin\StaffController@list` | `auth`、`role:admin` | `admin.staff.list` |
| PG11 スタッフ別勤怠一覧 | GET | `/admin/attendance/staff/{user}` | `Admin\StaffAttendanceController@listMonthly` | `auth`、`role:admin` | `admin.staff-attendance.list-monthly` |
| PG13 修正申請承認 | GET | `/stamp_correction_request/approve/{correctionRequest}` | `Admin\CorrectionApprovalController@show` | `auth`、`role:admin` | `admin.correction-requests.show` |
| | POST | `/stamp_correction_request/approve/{correctionRequest}` | `Admin\CorrectionApprovalController@approve` | `auth`、`role:admin` | `admin.correction-requests.approve` |

- パスの形は画面設計のとおり。`{id}` の名前は、ルートモデルバインディングで使うモデルの名前にする（`{attendanceRecord}` など）。
- ID の部分には `whereNumber()` を付ける。`/admin/attendance/list` と `/admin/attendance/staff/{user}` を、`/admin/attendance/{attendanceRecord}` と取り違えないようにするため。
- Fortify が登録するルート（`/register`、`/login`、`/logout`）は、Fortify にまかせる。`/admin/login` と `/admin/logout` は、Fortify のコントローラーを指すルートを `routes/web.php` に足す（D6）。`/admin/login` の POST には、`/login` と同じログインの回数制限（`throttle:login`）を付ける。
- `stamp.store` と `correction-requests.store` には `->block()` を付ける。同じセッションからの送信を順番に処理し、ダブルクリックの2つの送信が、同時に確認を通らないようにするため（D17）。確認は、打刻なら `StampRequest` の確認、修正申請なら承認待ちの申請がないことの確認。ロックを使えるキャッシュドライバーが要る（初期値の `file` は使える）。
- 月次一覧は `?month=2026-12`、日次一覧は `?date=2026-12-16` で表示する期間を受け取る。形式が正しくないときは、今月・今日を出す。名前は応用の公開 API（FN058）の `month`・`date` とそろえる。
- 管理者の直接修正は、提供 Blade のフォームのとおり POST で受ける。
- 提供 Blade の URL は、パスの文字列のまま、画面設計のパスに直す（D14）。`route()` には直さない。

## 画面遷移図

```mermaid
flowchart LR
    subgraph 一般ユーザー
        PG01[PG01 会員登録] -->|登録する| PG03
        PG01 -->|ログインはこちら| PG02
        PG02[PG02 ログイン] -->|会員登録はこちら| PG01
        PG02 -->|ログインする| PG03[PG03 勤怠登録]
        PG04[PG04 勤怠一覧] -->|詳細| PG05[PG05 勤怠詳細]
        PG06[PG06 申請一覧] -->|詳細| PG05
    end
    subgraph 管理者
        PG07[PG07 管理者ログイン] -->|管理者ログインする| PG08[PG08 日次勤怠一覧]
        PG08 -->|詳細| PG09[PG09 勤怠詳細]
        PG10[PG10 スタッフ一覧] -->|詳細| PG11[PG11 スタッフ別勤怠一覧]
        PG11 -->|詳細| PG09
        PG12[PG12 申請一覧] -->|詳細| PG13[PG13 修正申請承認]
    end
```

ヘッダーのリンク:

| 対象 | リンク |
|---|---|
| 一般ユーザー（`layouts/app`） | 勤怠 → PG03、勤怠一覧 → PG04、申請 → PG06、レポート → マイ勤怠レポート（応用）、ログアウト → PG02 |
| 一般ユーザーで、今日のステータスが退勤済のとき | 今月の出勤一覧 → PG04、申請一覧 → PG06、レポート → マイ勤怠レポート（応用）、ログアウト → PG02 |
| 管理者（`layouts/admin-app`） | 勤怠一覧 → PG08、スタッフ一覧 → PG10、申請一覧 → PG12、ログアウト → PG07 |
| どちらも | ロゴ → `/`（役割ごとの最初の画面へ。未ログインなら PG02） |

- 退勤後のヘッダーは Figma のとおり。提供 Blade にはないので足す（D14）。今日のステータスで決まるので、PG03 だけでなく一般ユーザーのどの画面でも、退勤してから 0 時までは退勤後のヘッダーにする。`layouts/app` は `User::hasClockedOutToday()` で出し分ける。
- 「レポート」は Figma にない応用のリンクで、提供 Blade が足している。退勤後のヘッダーにも残す。

送信したあとの移動先（どれも、送信のあとに GET の画面へ移す）:

| 送信 | 成功したとき | 失敗したとき |
|---|---|---|
| 会員登録 | PG03（FN005） | PG01 にエラーを出す |
| ログイン | 一般ユーザーは PG03、管理者は PG08 | 送ったログイン画面にエラーを出す |
| 打刻 | PG03 | PG03（何も記録しない。D17） |
| 修正申請 | PG05（承認待ちの表示になる） | PG05 にエラーを出す |
| 直接修正 | PG09 | PG09 にエラーを出す |
| 承認 | PG13（「承認済み」の表示になる） | PG13（何も変えない。D17） |
| ログアウト | 一般ユーザーは PG02、管理者は PG07 | — |

## 認証と権限

| 区分 | 対象 | 入れなかったとき |
|---|---|---|
| 未ログインだけ（`guest`） | PG01、PG02、PG07 | 役割ごとの最初の画面へ移す（`RedirectIfAuthenticated`） |
| 一般ユーザーだけ（`auth`、`role:staff`） | PG03〜PG05 と、その送信 | 未ログインは PG02 へ移す。管理者は 403 |
| 管理者だけ（`auth`、`role:admin`） | PG08〜PG11、PG13 と、その送信 | 未ログインは PG07 へ移す（`admin/*` のとき。`Authenticate`）。一般ユーザーは 403 |
| ログイン中なら両方（`auth`） | PG06・PG12、ログアウト | 未ログインは PG02 へ移す |

- 一般ユーザーと管理者は、同じ `web` ガードを使い、`is_admin` で分ける（D7）。`role` ミドルウェア（`EnsureUserRole`）が、ログイン中のユーザーの役割を確かめる。
- ログイン画面ごとに、通す役割を分ける（D6・D22）。Fortify の `authenticateUsing()` で、メールアドレスとパスワードが合っていても、PG02 では管理者を、PG07 では一般ユーザーを通さず、「ログイン情報が登録されていません」を出す。
- 申請一覧（PG06・PG12）は同じパスを使う（画面設計の PG12 の留意点）。`CorrectionRequestController@list` が、ログイン中のユーザーの役割で、出す Blade と申請の範囲を分ける。
- 一般ユーザーが、ほかの人の勤怠の詳細（PG05）を URL で開いたとき、申請を送ったときは 403 にする（D22）。確かめるのは `AttendanceRecordPolicy`（`view`：本人か管理者、`requestCorrection`：本人だけ）。`view` はコントローラーで `$this->authorize()` を呼んで確かめ、`requestCorrection` はルートの `can` ミドルウェアで確かめる。申請の送信は、`AttendanceDetailRequest` の検証がコントローラーの中身より先に走るので、入力が不正でも 403 にするために、検証より先に動くミドルウェアで確かめる。応用では、公開 API のための `update`・`delete` を足す（FN067）。
- 管理者の ID は、管理者の画面でも URL で開けない（PG11 で 404）。スタッフ別勤怠一覧は、スタッフ一覧に出る一般ユーザーだけが対象のため（B9）。
- Fortify は会員登録だけを使い、パスワードのリセット、プロフィールの更新、2段階認証は使わない（`config/fortify.php` の `features`）。メール認証は応用で足す。
- ログイン後・ログアウト後の移動先は、Fortify の `LoginResponse`・`LogoutResponse` を差し替えて役割で分ける。会員登録のあとは PG03 へ移す（`config/fortify.php` の `home` を `/attendance` にする）。

## 画面ごとの処理

| 画面 | アクション | 処理 |
|---|---|---|
| — | `HomeController@redirect` | 未ログインなら PG02、一般ユーザーなら PG03、管理者なら PG08 へ移す（D22） |
| PG03 | `StampController@show` | ログイン中のユーザーの打刻ステータス（[rules.md](rules.md)）と、今日の日付・今の時刻を Blade に渡す |
| | `StampController@store` | `StampRequest` で、押した打刻が今のステータスで押せるか確かめ、`clockIn()`・`clockOut()`・`startBreak()`・`endBreak()` のどれかを呼ぶ |
| PG04 | `AttendanceRecordController@listMonthly` | 表示月の、ログイン中のユーザーの勤怠を日ごとに組み立てる（`User::monthlyAttendanceRows()`） |
| PG05 | `AttendanceRecordController@show` | `AttendanceRecordPolicy` の `view` で、自分の勤怠か確かめる。承認待ちの申請があれば申請の内容を、なければ今の勤怠を、詳細として組み立てる（`toDetail()`） |
| | `CorrectionRequestController@store` | 自分の勤怠かは、ルートの `can:requestCorrection`（`AttendanceRecordPolicy`）が先に確かめる。`AttendanceDetailRequest` で検証する。承認待ちの申請があれば、何もせず PG05 へ戻す（D17）。なければ `CorrectionRequest::createWithBreaks()` で申請を作る |
| PG06・PG12 | `CorrectionRequestController@list` | 一般ユーザーなら自分の申請を、管理者なら全一般ユーザーの申請を、申請日時の古い順に読む。承認待ち・承認済みのタブへの振り分けは、Blade が申請の状態で行う |
| PG08 | `Admin\AttendanceRecordController@listDaily` | 管理者を含む全ユーザーと、表示日の勤怠を読む。ユーザーと勤怠の突き合わせは、提供 Blade が行う（B9） |
| PG09 | `Admin\AttendanceRecordController@show` | 今の勤怠を詳細として組み立てる（`toDetail()`） |
| | `Admin\AttendanceRecordController@update` | `AttendanceDetailRequest` で検証し、`updateWithBreaks()` で勤怠と休憩を書き換える |
| PG10 | `Admin\StaffController@list` | 一般ユーザーをユーザー ID の順に読む（`User::staff()`） |
| PG11 | `Admin\StaffAttendanceController@listMonthly` | 選んだ一般ユーザーの、表示月の勤怠を日ごとに組み立てる（`User::monthlyAttendanceRows()`） |
| PG13 | `Admin\CorrectionApprovalController@show` | 申請を、勤怠と休憩と一緒に読む（提供 Blade が申請のモデルを直接使う） |
| | `Admin\CorrectionApprovalController@approve` | 承認待ちなら `approve()` を呼ぶ。承認済みなら何もしない（D17） |

- 一覧と詳細では、使うリレーションを `with()` で先に読む（D13）。
- 「自分の勤怠か」は、`AttendanceRecordPolicy` で確かめる（D10）。PG05 の表示（`view`）はコントローラーで `$this->authorize()` を呼び、申請の送信（`requestCorrection`）はルートの `can` ミドルウェアで確かめる。

## Blade に渡す変数

| Blade | 変数 | 中身 |
|---|---|---|
| `user/stamp` | `$attendanceStatus` | 打刻ステータスの定数の値（`User::ATTENDANCE_STATUS_*`）。ボタンの出し分けに使う |
| | `$attendanceStatusLabel` | 打刻ステータスの文言 |
| | `$formattedDate`、`$formattedTime` | 今日の日付（`2026年12月16日(水)`）と、今の時刻（`09:00`） |
| `user/attendance-list`、`admin/staff-attendance-list` | `$month` | 表示月の1日（`CarbonImmutable`） |
| | `$previousMonth`、`$nextMonth` | 前月・翌月（`2026-11` の形の文字列） |
| | `$attendanceRows` | `User::monthlyAttendanceRows()` の結果 |
| `admin/staff-attendance-list` | `$user` | 選んだ一般ユーザー |
| `user/attendance-detail` | `$user` | ログイン中のユーザー（名前に使う） |
| | `$attendanceRecord` | 勤怠（送信先の URL に使う） |
| | `$detail` | 承認待ちの申請があれば `CorrectionRequest::toDetail()`、なければ `AttendanceRecord::toDetail()` の結果 |
| | `$hasPendingCorrectionRequest` | 承認待ちの申請があるか |
| `admin/attendance-detail` | `$user` | 勤怠の一般ユーザー（名前に使う） |
| | `$attendanceRecord` | 勤怠（送信先の URL に使う） |
| | `$detail` | `AttendanceRecord::toDetail()` の結果 |
| `user/correction-request-list` | `$user` | ログイン中のユーザー（名前に使う） |
| `user/correction-request-list`、`admin/correction-request-list` | `$correctionRequests` | 申請。勤怠を先に読んでおく（管理者の画面では、勤怠のユーザーも） |
| `admin/attendance-list` | `$date` | 表示日（`CarbonImmutable`） |
| | `$previousDay`、`$nextDay` | 前日・翌日（`2026-12-15` の形の文字列） |
| | `$users` | 管理者を含む全ユーザー（ユーザー ID の順） |
| | `$attendanceRecords` | 表示日の勤怠。休憩を先に読んでおく |
| `admin/staff-list` | `$users` | 一般ユーザー |
| `admin/correction-request-approval` | `$user` | 申請した一般ユーザー（名前に使う） |
| | `$correctionRequest` | 申請。勤怠と休憩を先に読んでおく |

表示用に組み立てるメソッド（D10）:

| メソッド | 返すもの |
|---|---|
| `AttendanceRecord` のアクセサ `total_break_time`・`total_time` | 一覧に出す休憩・合計（`1:00`）。空にするときは `null`。空にするかどうかは [rules.md](rules.md) の「一覧に出す範囲」のとおり。PG08 の Blade と `toListRow()` で使う |
| `AttendanceRecord::toListRow(): array` | 一覧の1行。`id`、`clock_in_at`（`09:00`）、`clock_out_at`、`total_break_time`、`total_time` |
| `User::monthlyAttendanceRows(CarbonImmutable $month): Collection` | 表示月の1日から末日までの各日。`date`（`12/16(水)`）と、その日の勤怠の `toListRow()`。勤怠がない日は、`date` 以外を空にする。PG04・PG11 と、応用の CSV 出力で使う |
| `AttendanceRecord::toDetail(): array`、`CorrectionRequest::toDetail(): array` | 勤怠詳細（PG05・PG09）の中身。`year`（`2026年`）、`date`（`12月16日`）、`clock_in_at`、`clock_out_at`（`09:00`）、`breaks`（`started_at`・`ended_at` の組の配列）、`comment`。2つのモデルで同じキーにして、PG05 で承認待ちの申請の内容を同じ Blade で出せるようにする |

- キーは提供 Blade のキーを使う。ただし時刻のキーは、カラム名とフォームの名前にそろえる（`clock_in` → `clock_in_at` など。「新旧の名前の対応」）。Blade では `old('clock_in_at', $detail['clock_in_at'])` のように、入力し直した値と並べて使う。
- 値をどこで整えるかは、提供 Blade に合わせる。提供 Blade が整えた文字列をそのまま出しているところ（打刻画面の日付・時刻、月次一覧の日付・時刻、勤怠詳細の日付・時刻）は PHP で整えて渡し、提供 Blade が `format()` で整えているところ（一覧の休憩・合計、日次一覧の時刻、申請一覧と承認画面の日付・時刻）は Blade で整える。
- 休憩の空の1行（FN026）は、提供 Blade が足している。

表示の形式:

| 値 | 形式 | 例 | 画面 |
|---|---|---|---|
| 打刻画面の日付 | `isoFormat('YYYY年M月D日(ddd)')` | 2026年12月16日(水) | PG03 |
| 打刻画面の時刻 | `H:i` | 09:00 | PG03 |
| 月次一覧の日付 | `isoFormat('MM/DD(ddd)')` | 12/16(水) | PG04・PG11 |
| 表示月 | `Y/m` | 2026/12 | PG04・PG11 |
| 日次一覧の見出し・表示日 | `Y年m月d日の勤怠`、`Y/m/d` | 2026年12月16日の勤怠、2026/12/16 | PG08 |
| 詳細の日付 | `Y年`、`n月j日` | 2026年、12月16日 | PG05・PG09・PG13 |
| 申請一覧の対象日時・申請日時 | `Y/m/d` | 2026/12/16 | PG06・PG12 |
| 時刻・時間 | [rules.md](rules.md) の「時間の計算」 | 09:00、8:00 | 一覧・詳細 |

## 応用の画面

- ヘッダーの「レポート」（マイ勤怠レポート）、スタッフ別勤怠一覧の「CSV出力」、メール認証誘導画面（`auth/verify-email`）は応用の機能。提供 Blade に入っているので、基本のあいだも残す。応用に着手するまでは、リンク先・送信先のルートがない。
- 応用で足すルートと画面は、応用に着手するときにこの文書へ足す（D2）。

## 新旧の名前の対応

提供 Blade・CSS の名前を、規約に合わせて次のように変える（D15）。ここにない名前（`$formattedDate`、配列のキーの `date`・`year`・`id`・`total_time` など）は、提供のまま使う。DB とモデルの名前の対応は [database.md](database.md) に書く。

**Blade と CSS のファイル名**（CSS は Blade と同じ名前にし、`vite.config.js` も直す）

| 画面 | 提供 Blade | 新しい Blade | 変える理由 |
|---|---|---|---|
| PG01 | `user/register` | （そのまま） | |
| PG02 | `user/user-login` | `user/login` | フォルダー名と重なる |
| PG03 | `user/attendance-register` | `user/stamp` | 「register」が会員登録と同じ言葉になる |
| PG04 | `user/user-attendance-list` | `user/attendance-list` | フォルダー名と重なる |
| PG05 | `user/user-detail` | `user/attendance-detail` | 何の詳細かを入れる |
| PG06 | `user/user-application-list` | `user/correction-request-list` | 修正申請の呼び名をそろえる |
| PG07 | `admin/admin-login` | `admin/login` | フォルダー名と重なる |
| PG08 | `admin/admin-attendance-list` | `admin/attendance-list` | フォルダー名と重なる |
| PG09 | `admin/admin-detail` | `admin/attendance-detail` | 何の詳細かを入れる |
| PG10 | `admin/staff-list` | （そのまま） | |
| PG11 | `admin/staff-attendance-list` | （そのまま） | |
| PG12 | `admin/admin-application-list` | `admin/correction-request-list` | 修正申請の呼び名をそろえる |
| PG13 | `admin/admin-application-detail` | `admin/correction-request-approval` | 修正申請の呼び名をそろえ、承認の画面であることを入れる |

**変数とフォームの名前**

| 提供 Blade の名前 | 新しい名前 | 場所 |
|---|---|---|
| `$user->attendance_status` | `$attendanceStatus`・`$attendanceStatusLabel` | PG03 |
| 打刻の `action` の値 `break_in`・`break_out` | `start_break`・`end_break` | PG03 のフォーム |
| `$date`（表示月） | `$month` | PG04・PG11 |
| `$formattedAttendanceRecords` | `$attendanceRows` | PG04・PG11 |
| ループ変数 `$attendanceRecord`（PG04）・`$attendanceRecords`（PG11） | `$attendanceRow` | PG04・PG11 |
| 配列のキー `clock_in`・`clock_out`、休憩の `break_in`・`break_out` | `clock_in_at`・`clock_out_at`、`started_at`・`ended_at` | PG04・PG05・PG09・PG11 |
| `$data`（PG05）、配列の `$attendanceRecord`（PG09） | `$detail` | PG05・PG09 |
| `$data['application']` | `$hasPendingCorrectionRequest` | PG05 |
| `$formattedApplications`、`$applications` と、そのループ変数 `$application` | `$correctionRequests`、`$correctionRequest` | PG06・PG12 |
| `$application` | `$correctionRequest` | PG13 |
| `new_clock_in`・`new_clock_out` | `clock_in_at`・`clock_out_at` | PG05・PG09 のフォーム |
| `new_break_in[]`・`new_break_out[]` | `breaks[][started_at]`・`breaks[][ended_at]` | PG05・PG09 のフォーム |
| 読み取り専用の欄の `name`（`name`・`new_date` など） | なし（送らない値なので消す） | PG05・PG09・PG13 |
| `?date=`（表示月） | `?month=` | PG04・PG11 |
| `Auth::user()->admin_status` | `Auth::user()->is_admin` | `layouts/admin-app` |
| class の `application-list__content`、`application__tab`、`application__tab--input`、`application__tab--label` | `application` を `correction-request` に変える（`correction-request-list__content`、`correction-request__tab` など） | PG06・PG12 の Blade と CSS |
| タブのラジオボタンの `id="tab1"`・`id="tab2"` | `id="pending-tab"`・`id="approved-tab"`（`label` の `for` も直す） | PG06・PG12 |
| タブの中身の `id="content1"`・`id="content2"` と、CSS の ID セレクター（`#tab1:checked~#content1` など） | class で選ぶ。ラジオボタンに `correction-request__tab--input--pending`・`correction-request__tab--input--approved`、タブの中身に `tab__content--pending`・`tab__content--approved` を足す（D15）。`tab__content--approved` は、テストでタブの区切りにも使う（[testing.md](testing.md)） | PG06・PG12 |

## 操作確認表

ブラウザで確かめる手順。ダミーデータ（[database.md](database.md) の「シーディング」）の user1（一般）と user3（管理者）を使う。

| No | 画面 | 操作 | 確かめること |
|---|---|---|---|
| 1 | PG01 | 何も入力せずに登録する | FN003 のメッセージが、項目ごとに出る |
| 2 | PG01 | 正しく入力して登録する | PG03 に移り、「勤務外」が出る（FN005） |
| 3 | PG01・PG02 | 「ログインはこちら」「会員登録はこちら」を押す | 互いの画面に移る（FN004・FN010） |
| 4 | PG02 | 未入力、誤ったメールアドレス、user3 でログインする | FN009 のメッセージが出る。user3 は「ログイン情報が登録されていません」（D22） |
| 5 | PG03 | 開く | 日付と時刻が今と一致する（FN018） |
| 6 | PG03 | 出勤 → 休憩入 → 休憩戻 → 休憩入 → 休憩戻 → 退勤 と押す | ステータスとボタンが FN019〜FN022 のとおりに変わり、退勤後は「お疲れ様でした。」が出て、出勤ボタンが出ない。ヘッダーが「今月の出勤一覧」「申請一覧」「レポート」「ログアウト」に変わり、PG04 などに移っても変わったまま |
| 7 | PG03 | 出勤したあと、ブラウザの「戻る」で前の画面から出勤を押す | 何も記録されず、「出勤中」のまま（D17） |
| 8 | PG04 | 開き、前月・翌月を押す | 今月から始まり、月が変わる。全日が出て、勤怠がない日は空で「詳細」がない。6 の打刻が今日の行に出る |
| 9 | PG05 | 「詳細」から開く | 名前・日付・時刻・休憩が一致し、休憩の空の1行がある（FN026） |
| 10 | PG05 | FN029 の4つの誤りで送る | それぞれのメッセージが出る |
| 11 | PG05 | 正しく直して送る | 承認待ちの表示になり、「承認待ちのため修正はできません。」が出る（FN027） |
| 12 | PG06 | 開き、「詳細」を押す | 11 の申請が「承認待ち」に出て、「詳細」で PG05 に移る（FN031・FN033） |
| 13 | — | user1 で `/admin/attendance/list` を開く | 403 になる |
| 14 | PG07 | 未入力、誤ったメールアドレス、user1 でログインする | FN016 のメッセージが出る。user1 は「ログイン情報が登録されていません」（D22） |
| 15 | PG08 | 開き、前日・翌日を押す | 今日から始まり、その日に勤怠があるユーザーだけが出る。退勤前は退勤・合計が空（FN034・FN035） |
| 16 | PG09 | 「詳細」から開き、FN039 の4つの誤りで送る | 内容が一致し、それぞれのメッセージが出る |
| 17 | PG09 | 正しく直して送る | PG09 と user1 の PG04 に反映され、申請一覧には出ない（FN040・B7） |
| 18 | PG10 | 開く | 全一般ユーザーの氏名とメールアドレスが出て、user3 は出ない（FN041・B9） |
| 19 | PG11 | スタッフの「詳細」から開き、前月・翌月、「詳細」を押す | 選んだスタッフの月次の勤怠が出て、「詳細」で PG09 に移る（FN043・FN044・FN046） |
| 20 | PG12 | 開き、「詳細」を押す | 全一般ユーザーの申請がタブに分かれて出て、「詳細」で PG13 に移る（FN047〜FN049） |
| 21 | PG13 | 承認する | 「承認済み」の表示になる。PG12 と user1 の PG06 で承認済みに移り、user1 の勤怠が申請の内容になる（FN051） |
| 22 | — | user3 で `/attendance` を開く | 403 になる |
| 23 | — | 未ログインで `/attendance`、`/admin/attendance/list`、`/` を開く | それぞれ PG02、PG07、PG02 に移る |
| 24 | — | 一般ユーザーと管理者でログアウトする | それぞれ PG02、PG07 に移る（FN013・FN017） |
