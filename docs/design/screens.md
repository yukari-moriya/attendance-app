# 画面設計

[目次に戻る](README.md)

公開 API は [api.md](api.md) に書く。画面の一覧とパスは画面設計（PG01〜PG14）に従う（D16）。画面は提供 Blade・CSS を、変更せずに使う（D14）。コントローラーとモデルは、提供 Blade が使う名前と形で値を渡す（D15）。業務ルールは [rules.md](rules.md)、入力の検証は [validation.md](validation.md) に書く。

## ルーティング

| 画面 | メソッド | パス | コントローラー@アクション | ミドルウェア | ルート名 |
|---|---|---|---|---|---|
| — | GET | `/` | `HomeController@redirect` | — | `home` |
| PG01 会員登録 | GET | `/register` | Fortify の `RegisteredUserController@create` | `guest` | `register` |
| | POST | `/register` | Fortify の `RegisteredUserController@store`（`CreateNewUser`） | `guest` | — |
| PG02 ログイン | GET | `/login` | Fortify の `AuthenticatedSessionController@create` | `guest` | `login` |
| | POST | `/login` | Fortify の `AuthenticatedSessionController@store` | `guest` | — |
| — | POST | `/logout` | Fortify の `AuthenticatedSessionController@destroy` | `auth:web` | `logout` |
| —（メール認証誘導） | GET | `/email/verify` | Fortify の `EmailVerificationPromptController` | `auth:web` | `verification.notice` |
| —（メール認証） | GET | `/email/verify/{id}/{hash}` | Fortify の `VerifyEmailController` | `auth:web`、`signed`、`throttle:6,1` | `verification.verify` |
| —（認証メールの再送） | POST | `/email/verification-notification` | Fortify の `EmailVerificationNotificationController@store` | `auth:web`、`throttle:6,1` | `verification.send` |
| PG03 勤怠登録 | GET | `/attendance` | `StampController@show` | `auth:web`、`verified` | `stamp.show` |
| | POST | `/attendance` | `StampController@store` | `auth:web`、`verified` | `stamp.store` |
| PG04 勤怠一覧 | GET | `/attendance/list` | `AttendanceRecordController@listMonthly` | `auth:web`、`verified` | `attendance-records.list-monthly` |
| PG05 勤怠詳細 | GET | `/attendance/detail/{attendanceRecord}` | `AttendanceRecordController@show` | `auth:web`、`verified` | `attendance-records.show` |
| | POST | `/attendance/detail/{attendanceRecord}` | `CorrectionRequestController@store` | `auth:web`、`verified`、`can:requestCorrection,attendanceRecord` | `correction-requests.store` |
| PG06・PG12 申請一覧 | GET | `/stamp_correction_request/list` | `CorrectionRequestController@list` | `auth:admin,web`、`verified` | `correction-requests.list` |
| —（転送） | GET・POST | `/attendance/{attendanceRecord}` | `AttendanceDetailRedirectController@redirectToDetail` | `auth:admin,web`、`verified` | `attendance-records.redirect` |
| —（転送） | GET | `/application/{correctionRequest}` | `AttendanceDetailRedirectController@redirectFromCorrectionRequest` | `auth:web`、`verified` | `correction-requests.redirect` |
| PG14 マイ勤怠レポート | GET | `/attendance/report` | `AttendanceReportController@show` | `auth:web`、`verified` | `attendance-report.show` |
| PG07 管理者ログイン | GET | `/admin/login` | Fortify の `AuthenticatedSessionController@create` | `guest` | `admin.login` |
| | POST | `/admin/login` | Fortify の `AuthenticatedSessionController@store` | `guest` | — |
| — | POST | `/admin/logout` | Fortify の `AuthenticatedSessionController@destroy` | `auth:admin` | `admin.logout` |
| PG08 日次勤怠一覧 | GET | `/admin/attendance/list` | `Admin\AttendanceRecordController@listDaily` | `auth:admin` | `admin.attendance-records.list-daily` |
| PG09 勤怠詳細 | GET | `/admin/attendance/{attendanceRecord}` | `Admin\AttendanceRecordController@show` | `auth:admin` | `admin.attendance-records.show` |
| | POST | `/admin/attendance/{attendanceRecord}` | `Admin\AttendanceRecordController@update` | `auth:admin` | `admin.attendance-records.update` |
| PG10 スタッフ一覧 | GET | `/admin/staff/list` | `Admin\StaffController@list` | `auth:admin` | `admin.staff.list` |
| PG11 スタッフ別勤怠一覧 | GET | `/admin/attendance/staff/{user}` | `Admin\StaffAttendanceController@listMonthly` | `auth:admin` | `admin.staff-attendance.list-monthly` |
| | POST | `/export` | `Admin\StaffAttendanceController@exportMonthly` | `auth:admin` | `admin.staff-attendance.export-monthly` |
| PG13 修正申請承認 | GET | `/stamp_correction_request/approve/{correctionRequest}` | `Admin\CorrectionApprovalController@show` | `auth:admin` | `admin.correction-requests.show` |
| | POST | `/stamp_correction_request/approve/{correctionRequest}` | `Admin\CorrectionApprovalController@approve` | `auth:admin` | `admin.correction-requests.approve` |

- パスの形は画面設計のとおり。`{id}` の名前は、ルートモデルバインディングで使うモデルの名前にする（`{attendanceRecord}` など）。
- ID の部分には `whereNumber()` を付ける。`/admin/attendance/list` と `/admin/attendance/staff/{user}` を、`/admin/attendance/{attendanceRecord}` と取り違えないようにするため。
- 「転送」の2つは、提供 Blade のリンク先・送信先を、画面設計のパスへ移すためのルート（D16）。
  - `/attendance/{attendanceRecord}`: PG04・PG08・PG11 の「詳細」のリンク先と、PG05・PG09 のフォームの送信先。`web` でログインしていれば PG05 の、`admin` なら PG09 のパスへ移す。同時に両方へログインすることはない（D26）ので、行き先は1つに決まる。
  - `/application/{correctionRequest}`: PG06 の「詳細」のリンク先。その申請の勤怠の PG05 へ移す。
  - どちらも 307 で転送する。302 では、POST の送信が GET に変わり、入力した内容が失われるため。本人の勤怠かどうかなどの権限は、転送先のルートで確かめる。
- 会員登録・ログイン・ログアウト（管理者を含む）は、Fortify のコントローラーを指すルートを `routes/web.php` に書く（D6・D35）。Fortify のルートの自動登録は、`FortifyServiceProvider` の `Fortify::ignoreRoutes()` で止める。メール認証のルートも、同じように書く。`/login` と `/admin/login` の POST には、ログインの回数制限（`throttle:login`）を付ける。Fortify のコントローラーが使うガードは、`FortifyServiceProvider` で、パスが `admin/*` なら `admin`、ほかは `web` にする（D6）。Fortify は `config/fortify.php` の `guard` に書いたガードしか使わない。また、コントローラーはルートのミドルウェアより先に作られるので、ミドルウェアではガードを切り替えられないため。
- `stamp.store`・`correction-requests.store`・`admin.correction-requests.approve` には `->block()` を付ける。同じセッションからの送信を順番に処理し、ダブルクリックの2つの送信が、同時に確認を通らないようにするため（D17）。確認は、打刻なら `StampRequest` の確認、修正申請なら承認待ちの申請がないことの確認、承認なら申請が承認待ちであることの確認。ロックを使えるキャッシュドライバーが要る（初期値の `file` は使える）。
- 月次一覧は `?date=2026-12`、日次一覧は `?date=2026-12-16` で表示する期間を受け取る（提供 Blade の「前月」「前日」などのリンクのとおり）。形式が正しくないときは、今月・今日を出す。
- 管理者の直接修正は、提供 Blade のフォームのとおり POST で受ける。

## 画面遷移図

```mermaid
flowchart LR
    subgraph 一般ユーザー
        PG01[PG01 会員登録] -->|登録する| VERIFY[メール認証誘導]
        VERIFY -->|認証はこちらから| MAIL[Mailpit]
        MAIL -->|メールのリンク| PG03
        PG01 -->|ログインはこちら| PG02
        PG02[PG02 ログイン] -->|会員登録はこちら| PG01
        PG02 -->|ログインする| PG03[PG03 勤怠登録]
        PG02 -->|未認証でログインする| VERIFY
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

「詳細」のリンクは、転送用のルートを通って移る（D16）。

ヘッダーのリンク:

| 対象 | リンク |
|---|---|
| 一般ユーザー（`layouts/app`） | 勤怠 → PG03、勤怠一覧 → PG04、申請 → PG06、レポート → PG14、ログアウト → PG02 |
| 管理者（`layouts/admin-app`） | 勤怠一覧 → PG08、スタッフ一覧 → PG10、申請一覧 → PG12、ログアウト → PG07 |
| どちらも | ロゴ → `/`（ログインしている側の最初の画面へ。未ログインなら PG02） |

- Figma では、退勤後の一般ユーザーのヘッダーが「今月の出勤一覧」「申請一覧」に変わるが、提供 Blade は変わらないので、そのままにする（D14）。
- 「レポート」は、基本の画面の Figma にはないが、提供 Blade に入っている（PG14 の Figma にはある）。

送信したあとの移動先（どれも、送信のあとに GET の画面へ移す）:

| 送信 | 成功したとき | 失敗したとき |
|---|---|---|
| 会員登録 | メール認証誘導画面（FN011）。認証が済むと PG03（FN005） | PG01 にエラーを出す |
| 認証メールの再送 | メール認証誘導画面に「認証メールを再送しました」を出す（FN012） | — |
| ログイン | PG02 からは PG03（管理者も。D24）。メール認証が済んでいなければ、メール認証誘導画面（FN011）。PG07 からは PG08 | 送ったログイン画面にエラーを出す |
| 打刻 | PG03 | PG03（何も記録しない。D17） |
| 修正申請 | PG05（承認待ちの表示になる） | PG05 にエラーを出す |
| 直接修正 | PG09 | PG09 にエラーを出す |
| CSV 出力 | CSV をダウンロードする（画面は PG11 のまま） | PG11 に戻す（メッセージは出さない） |
| 承認 | PG13（「承認済み」の表示になる） | PG13（何も変えない。D17） |
| ログアウト | `/logout` は PG02、`/admin/logout` は PG07 | — |

## 認証と権限

| 区分 | 対象 | 入れなかったとき |
|---|---|---|
| 未ログインだけ（`guest`） | PG01、PG02、PG07 | ログインしている側の最初の画面へ移す（`RedirectIfAuthenticated`。D26） |
| 一般ユーザーの側（`auth:web`） | PG03〜PG05、PG14 と、その送信、`/logout` | 未ログインは PG02 へ移す。`admin` でログインしていれば 403（D22） |
| 管理者の側（`auth:admin`） | PG08〜PG11、PG13 と、その送信、`/admin/logout` | 未ログインは PG07 へ移す。`web` でログインしていれば 403（D22） |
| どちらの側でも（`auth:admin,web`） | PG06・PG12 | 未ログインは PG02 へ移す |

- 一般ユーザーの画面は `web`、管理者の画面は `admin` のガードを使う（D7）。どちらのガードも `users` テーブルを使う（`config/auth.php` に `admin` ガードを足す）。管理者が PG02 からログインすると、`web` でログインして一般ユーザーの画面を使う（D24）。
- PG07 は管理者だけを通す（D22）。Fortify の `authenticateUsing()` で、メールアドレスとパスワードが合っていても、PG07 では一般ユーザーを通さず、「ログイン情報が登録されていません」を出す。PG02 は管理者も通す（D24）。
- `web` と `admin` には同時にログインさせない（D26）。`RedirectIfAuthenticated` は、ルートが渡すガード（Fortify のルートは `web`）にかかわらず、`admin`・`web` の両方を確かめる。どちらかでログインしていれば、その側の最初の画面へ移す。
- `Authenticate` は、ルートが求めるガードでログインしていないときに、もう一方のガードでログインしていれば 403 にする（D22）。どちらでもログインしていなければ、`admin` ガードだけを求めるルートは PG07 へ、ほかは PG02 へ移す。パスではなくガードで決めるので、PG13 も PG07 へ移る。
- 申請一覧（PG06・PG12）は同じパスを使い、認証ミドルウェアで区別する（画面設計の PG12 の留意点）。ログインしているガードは、ルートの `auth:admin,web` が決める。`CorrectionRequestController@list` は、`admin` でログインしていれば PG12 の、`web` なら PG06 の Blade と申請の範囲を使う。
- 一般ユーザーの側で（`web` でログインした管理者も）、ほかの人の勤怠の詳細（PG05）を URL で開いたときと、申請を送ったときは 403 にする（D22）。確かめるのは `AttendanceRecordPolicy`（`view`・`requestCorrection`。どちらも本人だけ）。`view` はコントローラーで `$this->authorize()` を呼んで確かめ、`requestCorrection` はルートの `can` ミドルウェアで確かめる。申請の送信は、`AttendanceDetailRequest` の検証がコントローラーの中身より先に走るので、入力が不正でも 403 にするために、検証より先に動くミドルウェアで確かめる。公開 API のための `update`・`delete` も、同じ Policy に書く（FN067。[api.md](api.md) の「認証と認可」）。
- Fortify は会員登録とメール認証だけを使い、パスワードのリセット、プロフィールの更新、2段階認証は使わない（`config/fortify.php` の `features`）。
- ログイン後・ログアウト後の移動先は、Fortify の `LoginResponse`・`LogoutResponse` を差し替えて、ログイン画面（ガード）で分ける。
- 会員登録ではメール認証を行う（FN011）。`User` に `MustVerifyEmail` を実装し、`features` に `emailVerification()` を足す。認証が済むまでは、`verified` ミドルウェアが、一般ユーザーの側の画面からメール認証誘導画面（`auth/verify-email`）へ移す（D38）。
- 次の3つも、Fortify のレスポンスを差し替える。標準のままだと、前に開こうとした画面へ移ることがあり、再送のメッセージの名前も提供 Blade（`session('message')`）と合わないため。
  - `RegisterResponse`: メール認証誘導画面へ移す
  - `VerifyEmailResponse`: いつも PG03 へ移す（FN011）
  - `EmailVerificationNotificationSentResponse`: `message` にメッセージを入れて、メール認証誘導画面へ戻す
- 認証のリンクは60分で切れる（Laravel の初期値）。切れたときは 403 の画面に理由を出す。ログインしていないブラウザで開くと PG02 へ移るので、ログインしてからリンクを開き直す。

## 画面ごとの処理

| 画面 | アクション | 処理 |
|---|---|---|
| — | `HomeController@redirect` | `admin` でログインしていれば PG08 へ、`web` なら PG03 へ、未ログインなら PG02 へ移す（D22） |
| PG03 | `StampController@show` | ログイン中のユーザーと、今日の日付・今の時刻を Blade に渡す。打刻ステータス（[rules.md](rules.md)）は、Blade が `$user->attendance_status` で読む |
| | `StampController@store` | `StampRequest` で、押した打刻が今のステータスで押せるか確かめ、`clockIn()`・`clockOut()`・`startBreak()`・`endBreak()` のどれかを呼ぶ |
| PG04 | `AttendanceRecordController@listMonthly` | 表示月の、ログイン中のユーザーの勤怠を日ごとに組み立てる（`User::monthlyAttendanceRows()`） |
| PG05 | `AttendanceRecordController@show` | `AttendanceRecordPolicy` の `view` で、自分の勤怠か確かめる。承認待ちの申請があれば申請の内容を、なければ今の勤怠を、詳細として組み立てる（`toDetail()`）。エラーで戻ったときは、入力した値に置き換える（[validation.md](validation.md) の「エラー時の動作」） |
| | `CorrectionRequestController@store` | 自分の勤怠かは、ルートの `can:requestCorrection`（`AttendanceRecordPolicy`）が先に確かめる。`AttendanceDetailRequest` で検証する。承認待ちの申請があれば、何もせず PG05 へ戻す（D17）。なければ `CorrectionRequest::createWithBreaks()` で申請を作る |
| PG14 | `AttendanceReportController@show` | ログイン中のユーザーの、当月と前5か月の勤怠を集計する（`User::attendanceReport()`。[rules.md](rules.md) の「マイ勤怠レポート」） |
| PG06・PG12 | `CorrectionRequestController@list` | `web` でログインしていれば自分の申請を、`admin` なら管理者を含む全ユーザーの申請を（D25）、申請日時の古い順に読む。承認待ち・承認済みのタブへの振り分けは、Blade が申請の状態で行う |
| PG08 | `Admin\AttendanceRecordController@listDaily` | 管理者を含む全ユーザーと、表示日の勤怠を読む。ユーザーと勤怠の突き合わせは、提供 Blade が行う（D25） |
| PG09 | `Admin\AttendanceRecordController@show` | 今の勤怠を詳細として組み立てる（`toDetail()`）。エラーで戻ったときは、PG05 と同じように入力した値に置き換える |
| | `Admin\AttendanceRecordController@update` | `AttendanceDetailRequest` で検証し、`updateWithBreaks()` で勤怠と休憩を書き換える |
| PG10 | `Admin\StaffController@list` | 管理者を含む全ユーザーを、ユーザー ID の順に読む（D25） |
| PG11 | `Admin\StaffAttendanceController@listMonthly` | 選んだユーザー（管理者を含む。D25）の、表示月の勤怠を日ごとに組み立てる（`User::monthlyAttendanceRows()`） |
| | `Admin\StaffAttendanceController@exportMonthly` | `StaffAttendanceExportRequest` で検証し、選んだユーザーの選んだ月の `User::monthlyAttendanceRows()` を CSV で返す（FN045）。形式は次の「CSV 出力」のとおり |
| PG13 | `Admin\CorrectionApprovalController@show` | 申請を、勤怠と休憩と一緒に読む（提供 Blade が申請のモデルを直接使う） |
| | `Admin\CorrectionApprovalController@approve` | 承認待ちなら `approve()` を呼ぶ。承認済みなら何もしない（D17） |
| —（転送） | `AttendanceDetailRedirectController` | 画面設計のパスへ転送するだけ（「ルーティング」） |

- 一覧と詳細では、使うリレーションを `with()` で先に読む（D13）。
- 「自分の勤怠か」は、`AttendanceRecordPolicy` で確かめる（D10）。PG05 の表示（`view`）はコントローラーで `$this->authorize()` を呼び、申請の送信（`requestCorrection`）はルートの `can` ミドルウェアで確かめる。

### CSV 出力（FN045）

形式は仕様にないので、確認事項 C1 の想定で作る。

| 項目 | 内容 |
|---|---|
| 1行目 | 日付、出勤、退勤、休憩、合計（PG11 の表と同じ。「詳細」は除く） |
| 2行目から | 表示月の1日から末日まで。値の形は PG11 と同じ。勤怠がない日は、日付以外を空にする |
| 文字コード | BOM 付き UTF-8（Excel で開いても文字化けしないようにするため）。改行は CRLF |
| ファイル名 | `attendance_ユーザーID_年-月.csv`（例: `attendance_1_2026-12.csv`） |

## Blade に渡す変数

| Blade | 変数 | 中身 |
|---|---|---|
| `user/attendance-register` | `$user` | ログイン中のユーザー。`attendance_status`（打刻ステータスの文言）を読む |
| | `$formattedDate`、`$formattedTime` | 今日の日付（`2026年12月16日(水)`）と、今の時刻（`09:00`） |
| `user/user-attendance-list`、`admin/staff-attendance-list` | `$date` | 表示月の1日（`CarbonImmutable`） |
| | `$previousMonth`、`$nextMonth` | 前月・翌月（`2026-11` の形の文字列） |
| | `$formattedAttendanceRecords` | `User::monthlyAttendanceRows()` の結果 |
| `admin/staff-attendance-list` | `$user` | 選んだユーザー |
| `user/user-detail` | `$user` | ログイン中のユーザー（名前に使う） |
| | `$data` | 勤怠詳細の配列（`toDetail()`）に、`id`（勤怠の ID）と `application`（承認待ちの申請。なければ `null`）を足したもの。承認待ちの申請があれば `CorrectionRequest::toDetail()`、なければ `AttendanceRecord::toDetail()` を使う |
| `admin/admin-detail` | `$user` | 勤怠のユーザー（名前に使う） |
| | `$attendanceRecord` | 勤怠詳細の配列（`AttendanceRecord::toDetail()`）に、`id`（勤怠の ID）を足したもの |
| `user/user-application-list` | `$user` | ログイン中のユーザー（名前に使う） |
| | `$formattedApplications` | 自分の申請を `CorrectionRequest::toListRow()` にしたもの |
| `admin/admin-attendance-list` | `$date` | 表示日（`CarbonImmutable`） |
| | `$previousDay`、`$nextDay` | 前日・翌日（`2026-12-15` の形の文字列） |
| | `$users` | 管理者を含む全ユーザー（ユーザー ID の順） |
| | `$attendanceRecords` | 表示日の勤怠（モデル）。休憩を先に読んでおく |
| `admin/staff-list` | `$users` | 管理者を含む全ユーザー（ユーザー ID の順） |
| `admin/admin-application-list` | `$applications` | 全ユーザーの申請（モデル）。勤怠と勤怠のユーザーを先に読んでおく |
| `admin/admin-application-detail` | `$user` | 申請したユーザー（名前に使う） |
| | `$application` | 申請（モデル）。勤怠と休憩を先に読んでおく |
| `reports/index` | `$summary` | `total_work_minutes`、`total_overtime_minutes`、`avg_work_minutes`（どれも分） |
| | `$monthlyTrend` | 6か月分の行。`month`（`2026-12`）、`work_minutes`、`overtime_minutes`（分） |
| | `$anomalies` | `late_count`、`early_leave_count`、`long_work_count` |

表示用に組み立てるメソッド（D10）:

| メソッド | 返すもの |
|---|---|
| `AttendanceRecord` のアクセサ `total_break_time`・`total_time` | 一覧に出す休憩・合計（`1:00`）。空にするときは `null`。空にするかどうかは [rules.md](rules.md) の「一覧に出す範囲」のとおり。PG08 の Blade と `toListRow()` で使う |
| `AttendanceRecord::toListRow(): array` | 月次一覧の1行。`id`、`clock_in`（`09:00`）、`clock_out`、`total_break_time`、`total_time` |
| `User::monthlyAttendanceRows(CarbonImmutable $month): Collection` | 表示月の1日から末日までの各日。`date`（`12/16(水)`）と、その日の勤怠の `toListRow()`。勤怠がない日は、`date` 以外を空にする。PG04・PG11 と、応用の CSV 出力で使う |
| `AttendanceRecord::toDetail(): array`、`CorrectionRequest::toDetail(): array` | 勤怠詳細（PG05・PG09）の中身。`year`（`2026年`）、`date`（`12月16日`）、`clock_in`、`clock_out`（`09:00`）、`breaks`（`break_in`・`break_out` の組の配列）、`comment`。2つのモデルで同じキーにして、PG05 で承認待ちの申請の内容を同じ Blade で出せるようにする |
| `CorrectionRequest::toListRow(): array` | 申請一覧（PG06）の1行。`id`、`approval_status`（「承認待ち」「承認済み」）、`date`・`application_date`（`2026/12/16`）、`comment` |
| `User::attendanceReport(): array` | マイ勤怠レポート（PG14）の `summary`・`monthlyTrend`・`anomalies` |

- キーは提供 Blade のキーを使う。提供 Blade がモデルのまま読む画面（PG03・PG08・PG12・PG13）の名前は、モデルのアクセサで受け持つ（[database.md](database.md) の「提供 Blade の名前との対応」）。
- 値をどこで整えるかは、提供 Blade に合わせる。提供 Blade が整えた文字列をそのまま出しているところ（打刻画面の日付・時刻、月次一覧の日付・時刻、勤怠詳細の日付・時刻、申請一覧（PG06）の日付、承認画面の出勤・退勤の時刻）は PHP で整えて渡し、提供 Blade が `format()` で整えているところ（一覧の休憩・合計、日次一覧の時刻、申請一覧（PG12）の日付、承認画面の日付と休憩の時刻）は Blade に任せる。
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
| レポートの月 | `Y-m`（Figma のとおり） | 2026-12 | PG14 |
| レポートの時間 | `8h 5m`（提供 Blade が分から整える） | 8h 5m | PG14 |
| 時刻・時間 | [rules.md](rules.md) の「時間の計算」 | 09:00、8:00 | 一覧・詳細 |

## 提供 Blade の名前との対応

提供 Blade・CSS は変更しない（D14）。提供 Blade が使う名前のうち、アプリの中の名前と違うものを、どこで変換するかを書く。DB のカラムとの対応は [database.md](database.md) に書く。

**Blade**（CSS も同じ名前）

| 画面 | Blade |
|---|---|
| PG01 | `user/register` |
| PG02 | `user/user-login` |
| PG03 | `user/attendance-register` |
| PG04 | `user/user-attendance-list` |
| PG05 | `user/user-detail` |
| PG06 | `user/user-application-list` |
| PG07 | `admin/admin-login` |
| PG08 | `admin/admin-attendance-list` |
| PG09 | `admin/admin-detail` |
| PG10 | `admin/staff-list` |
| PG11 | `admin/staff-attendance-list` |
| PG12 | `admin/admin-application-list` |
| PG13 | `admin/admin-application-detail` |
| PG14 | `reports/index` |

**フォームと URL**

| 提供 Blade の名前 | 場所 | アプリでの扱い |
|---|---|---|
| 打刻の `action` の値 `clock_in`・`clock_out`・`break_in`・`break_out` | PG03 のフォーム | `StampRequest` の定数 `ACTION_*` の値にする |
| `new_clock_in`・`new_clock_out` | PG05・PG09 のフォーム | `AttendanceDetailRequest` が検証し、`clock_in_at`・`clock_out_at` にして渡す |
| `new_break_in[]`・`new_break_out[]` | PG05・PG09 のフォーム | `AttendanceDetailRequest` が検証し、行ごとに `started_at`・`ended_at` の組にして渡す |
| `name`・`new_date` | PG05・PG09 のフォーム（読み取り専用の欄） | 受け取っても使わない |
| `?date=`（表示月・表示日） | PG04・PG08・PG11 | 「ルーティング」のとおり |
| `/attendance/{id}`、`/application/{id}` | PG04〜PG06・PG08・PG09・PG11 | 画面設計のパスへ転送する（D16） |

- 申請一覧（PG06・PG12）の承認済みのタブの中身は `id="content2"`。テストでタブの区切りに使う（[testing.md](testing.md)）。

## 操作確認表

ブラウザで確かめる手順。ダミーデータ（[database.md](database.md) の「シーディング」）の user1（一般）と user3（管理者）を使う。

| No | 画面 | 操作 | 確かめること |
|---|---|---|---|
| 1 | PG01 | 何も入力せずに登録する | FN003 のメッセージが、項目ごとに出る |
| 2 | PG01 | 正しく入力して登録する | メール認証誘導画面に移り、Mailpit に日本語の認証メールが届く（FN011） |
| 3 | PG01・PG02 | 「ログインはこちら」「会員登録はこちら」を押す | 互いの画面に移る（FN004・FN010） |
| 4 | PG02 | 未入力、誤ったメールアドレスでログインする | FN009 のメッセージが出る |
| 5 | PG03 | 開く | 日付と時刻が今と一致する（FN018） |
| 6 | PG03 | 出勤 → 休憩入 → 休憩戻 → 休憩入 → 休憩戻 → 退勤 と押す | ステータスとボタンが FN019〜FN022 のとおりに変わり、退勤後は「お疲れ様でした。」が出て、出勤ボタンが出ない |
| 7 | PG03 | 出勤したあと、ブラウザの「戻る」で前の画面から出勤を押す | 何も記録されず、「出勤中」のまま（D17） |
| 8 | PG04 | 開き、前月・翌月を押す | 今月から始まり、月が変わる。全日が出て、勤怠がない日は空で「詳細」がない。6 の打刻が今日の行に出る |
| 9 | PG05 | 「詳細」から開く | 名前・日付・時刻・休憩が一致し、休憩の空の1行がある（FN026） |
| 10 | PG05 | FN029 の4つの誤りで送る | それぞれのメッセージが出て、入力した値が残る |
| 11 | PG05 | 正しく直して送る | 承認待ちの表示になり、「承認待ちのため修正できません」が出る（FN027・D14） |
| 12 | PG06 | 開き、「詳細」を押す | 11 の申請が「承認待ち」に出て、「詳細」で PG05 に移る（FN031・FN033） |
| 13 | — | user1 と、PG02 からログインした user3 で、`/admin/attendance/list` を開く | どちらも 403 になる（D22） |
| 14 | PG07 | 未入力、誤ったメールアドレス、user1 でログインする | FN016 のメッセージが出る。user1 は「ログイン情報が登録されていません」（D22） |
| 15 | PG08 | 開き、前日・翌日を押す | 今日から始まり、その日に勤怠があるユーザーだけが出る。退勤前は退勤・合計が空（FN034・FN035） |
| 16 | PG09 | 「詳細」から開き、FN039 の4つの誤りで送る | 内容が一致し、それぞれのメッセージが出て、入力した値が残る |
| 17 | PG09 | 正しく直して送る | PG09 と user1 の PG04 に反映され、申請一覧には出ない（FN040・D30） |
| 18 | PG10 | 開く | user3 を含む全ユーザーの氏名とメールアドレスが出る（FN041・D25） |
| 19 | PG11 | スタッフの「詳細」から開き、前月・翌月、「詳細」を押す。user3 の「詳細」も開く | 選んだスタッフの月次の勤怠が出て、「詳細」で PG09 に移る。user3 の勤怠も出る（FN043・FN044・FN046・D25） |
| 20 | PG12 | 開き、「詳細」を押す | user3 を含む全ユーザーの申請がタブに分かれて出て、「詳細」で PG13 に移る（FN047〜FN049） |
| 21 | PG13 | 承認する | 「承認済み」の表示になる。PG12 と user1 の PG06 で承認済みに移り、user1 の勤怠が申請の内容になる（FN051） |
| 22 | — | PG07 からログインした user3 で `/attendance` を開く | 403 になる（D22） |
| 23 | — | 未ログインで `/attendance`、`/admin/attendance/list`、`/` を開く | それぞれ PG02、PG07、PG02 に移る |
| 24 | — | 一般ユーザーと管理者でログアウトする | それぞれ PG02、PG07 に移る（FN013・FN017） |
| 25 | PG02 | user3 でログインし、打刻してから、申請一覧を開く | PG03 に移り、打刻できる。申請一覧は PG06（一般ユーザーのヘッダーで、user3 の申請だけ）が出る（D24） |
| 26 | PG07 | No.25 のログインのまま PG07 を開く。ログアウトしてから、PG07 から user3 でログインする | PG07 を開くと PG03 に移る。ログインし直すと PG08 に移る（D26） |
| 27 | メール認証誘導 | No.2 のあと「認証はこちらから」を押し、届いたメールのリンクを開く | Mailpit が開く。リンクから PG03 に移り、「勤務外」が出る（FN011・FN005） |
| 28 | メール認証誘導 | 別の人を登録し、認証しないまま Cookie を消して、PG02 からログインする。`/attendance/list` を開く。「認証メールを再送する」を押す | ログインしても、`/attendance/list` を開いても、メール認証誘導画面に移る（D38）。再送のメッセージが出て、メールがもう1通届く（FN011・FN012） |
| 29 | PG11 | 前月に移り、「CSV出力」を押す。ファイルを開く | 前月の CSV がダウンロードされ、文字化けせず、画面の表と同じ内容が並ぶ（FN045） |
| 30 | PG14 | user1 でログインし、「レポート」を押す | 744h 0m、10h 0m、8h 5m が出る。月次推移は、当月が 144h 0m・10h 0m、前の5か月が 120h 0m・0h 0m。遅刻2回、早退1回、長時間労働1日。Figma と同じ並びで出る（FN052〜FN054・FN056） |
| 31 | 公開 API | トークンなしの `curl` で、一覧、`?month=` を付けた一覧、詳細、`/99999` を開く。POST を送る | 一覧と詳細は 200 で、日本語が読める。`/99999` は 404、POST は 401 の JSON（FN058・FN059・FN066） |
| 32 | 公開 API | user1 のトークン（[api.md](api.md) の「認証と認可」）で、登録・更新・削除と、空の登録、user2 の勤怠の更新を送る。user3 のトークンで user2 の勤怠を更新する | 201・200・204。空の登録は 422、user2 の勤怠は 403。user3 は 200（FN060〜FN062・FN067） |
