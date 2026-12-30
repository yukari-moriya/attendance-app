# coachtech 勤怠管理アプリ 設計書

- 仕様の原本: 仕様スプレッドシート（プロジェクト概要・機能要件・画面設計・開発プロセス・環境構築手順・テストケース一覧）、Figma、コーディング規約（Notion）、提供 Blade。本設計書だけで実装できるよう、必要な内容はすべてこのフォルダに書く。
- 本書と原本が食い違うときは原本に従う。ただし「決定事項」に書いた項目は本書を優先する。
- 仕様の不明点はクライアントに確認する。回答が来るまでは「回答待ちの想定」のとおりに作る。

## 目次

| ファイル | 内容 | 読む場面 |
|---|---|---|
| [README.md](README.md) | 概要、対象範囲、技術スタック、モジュール構成、決定事項、回答待ちの想定 | 最初に全体をつかむとき |
| [development.md](development.md) | 開発環境と初期構築、コーディング規約、Git 運用、応用要件に着手するとき、提出物 | 環境構築・コミット・提出のとき |
| [screens.md](screens.md) | ルーティング、画面遷移図、操作確認表、画面ごとの処理、認証と権限 | コントローラーとルートを書くとき、ブラウザで確かめるとき |
| [rules.md](rules.md) | 打刻ステータスと打刻、時間の計算、日付の区切り、一覧に出す範囲、修正申請の流れ | 打刻・一覧・申請・承認の処理を書くとき |
| [validation.md](validation.md) | 入力チェックとエラーメッセージ、日本語化、エラー時の動作 | FormRequest を書くとき |
| [database.md](database.md) | ER 図、テーブル定義、CRUD 表、モデル、シーディング | マイグレーション・モデル・シーダーを書くとき |
| [testing.md](testing.md) | テストの方針（書く時期を含む）、テスト一覧 | テストを書くとき |
| [api.md](api.md) | 公開 API（応用）のエンドポイント、返す項目、エラー、認証と認可 | 公開 API を書くとき |

---

## 概要

### システム

一般ユーザーが出勤・休憩・退勤を打刻し、自分の勤怠を確かめて修正を申請する画面と、管理者が全スタッフの勤怠を確かめて修正し、修正申請を承認する管理画面からなる Web アプリケーション。応用要件として、メール認証、CSV 出力、マイ勤怠レポート、公開 API を持つ。

- やること: 設計、コーディング（バックエンド）、テスト。納品は GitHub のリポジトリ共有。
- 提出物: アプリ、README、基本設計書・テーブル仕様書・ER 図。

### アーキテクチャ

- Traditional Web（SSR）構成。Blade テンプレートとセッション認証（Cookie）で動かす。
- 画面のルートは `routes/web.php` に置く。一般ユーザーと管理者は同じ `users` テーブルを使い、管理者フラグ `admin_status` で区別する。ガードは、一般ユーザーの画面の `web` と、管理者の画面の `admin` に分ける（D7）。
- Blade テンプレートと CSS（`resources/`）は完成品として提供されている（提供リポジトリの basic ブランチ）。変更せず、提供されたまま使う（D14）。ルート・コントローラー・モデル・FormRequest を、提供 Blade が使う名前とパスに合わせる（D15・D16）。
- 公開 API（応用）は `routes/api.php` に置き、書き込み系だけ Sanctum で認証する。

### 対象範囲

| 区分 | 内容 | 今回 |
|---|---|---|
| 基本要件 | 一般ユーザーの会員登録・ログイン・ログアウト、管理者のログイン・ログアウト、打刻、勤怠一覧・詳細、修正申請、申請一覧、管理者の日次勤怠一覧・勤怠詳細・直接修正、スタッフ一覧、スタッフ別勤怠一覧、修正申請の承認、ダミーデータ | 対象 |
| 基本要件 | テストケース一覧の ID 1〜15 のテスト | 対象（D11） |
| 応用要件 | メール認証（FN011・FN012） | 基本の完成後（D2） |
| 応用要件 | CSV 出力（FN045） | 基本の完成後（D2） |
| 応用要件 | マイ勤怠レポート（FN052〜FN056） | 基本の完成後（D2） |
| 応用要件 | 公開 API（FN057〜FN068） | 基本の完成後（D2） |
| 応用要件 | 全メソッドの型宣言、主要メソッドの PHPDoc | 基本の完成後（D2） |
| 応用要件 | テストケース一覧の ID 16〜20 のテスト | 基本の完成後（D2・D11） |

---

## 技術スタック

| 項目 | 内容 | 備考 |
|---|---|---|
| PHP | 8.2 | Sail の 8.2 ランタイム（`sail-8.2/app`） |
| フレームワーク | Laravel 10.x | 導入時点で 10.50.5 |
| DB | MySQL 8.4 | `mysql:8.4` |
| メール | Mailpit | `axllent/mailpit`。応用のメール認証で使う |
| 開発ツール | Docker、Laravel Sail、phpMyAdmin | phpMyAdmin は http://localhost:8080 |
| フロントエンド | Vite 5、提供 CSS | 提供 Blade が使用 |
| 認証 | Laravel Fortify 1.x | 追加する（D1） |
| API 認証 | Laravel Sanctum 3.x | Laravel 10 の初期状態で入っている。応用の公開 API で使う |
| コード整形 | Laravel Pint | |

---

## モジュール構成

### 作成・変更・削除するファイル（基本要件）

| 層 | ファイル | 役割 | 区分 |
|---|---|---|---|
| ルート | `routes/web.php` | [screens.md](screens.md) の「ルーティング」 | 変更 |
| | `routes/api.php` | 見本のルート（`api/user`）を消し、空にして残す。応用の公開 API で使う（D12） | 変更 |
| コントローラー | `app/Http/Controllers/HomeController.php` | `/` を、ログインしている側の最初の画面へ移す（D22） | 新規 |
| | `StampController.php` | 打刻画面と打刻 | 新規 |
| | `AttendanceRecordController.php` | 一般ユーザーの月次一覧と勤怠詳細 | 新規 |
| | `CorrectionRequestController.php` | 申請一覧（一般・管理者共通のパス）と修正申請 | 新規 |
| | `AttendanceDetailRedirectController.php` | 提供 Blade のリンク先・送信先（`/attendance/{id}`・`/application/{id}`）を、画面設計のパスへ転送する（D16） | 新規 |
| | `Admin/AttendanceRecordController.php` | 日次勤怠一覧、勤怠詳細、直接修正 | 新規 |
| | `Admin/StaffController.php` | スタッフ一覧 | 新規 |
| | `Admin/StaffAttendanceController.php` | スタッフ別の月次一覧 | 新規 |
| | `Admin/CorrectionApprovalController.php` | 承認画面と承認 | 新規 |
| | `Concerns/ResolvesMonth.php` | 月次一覧の表示月を `?date=` から決める（一般の勤怠一覧とスタッフ別勤怠一覧で共用するトレイト） | 新規 |
| | `Concerns/RestoresDetailInput.php` | 勤怠詳細で、エラーのあとに、入力した値を画面に渡す値へ戻す（一般と管理者の勤怠詳細で共用するトレイト） | 新規 |
| FormRequest | `app/Http/Requests/RegisterRequest.php`、`LoginRequest.php`、`StampRequest.php`、`AttendanceDetailRequest.php` | [validation.md](validation.md) | 新規 |
| ミドルウェア | `app/Http/Middleware/Authenticate.php` | もう一方のガードでログインしていれば 403 にする（D22）。どちらでもログインしていなければ、`admin` ガードだけを求めるルートは `/admin/login`、ほかは `/login` へ移す | 変更 |
| | `RedirectIfAuthenticated.php` | `web`・`admin` のどちらかでログインしていれば、ログイン画面・会員登録画面を開いても、その側の最初の画面へ移す（D26） | 変更 |
| Policy | `app/Policies/AttendanceRecordPolicy.php` | 本人の勤怠かどうかを確かめる（`view`・`requestCorrection`）。応用で `update`・`delete` を足す（FN067） | 新規 |
| モデル | `app/Models/AttendanceRecord.php`、`BreakTime.php`、`CorrectionRequest.php`、`CorrectionRequestBreak.php` | [database.md](database.md) の「モデル」 | 新規 |
| | `app/Models/User.php` | `admin_status`、打刻ステータス（`attendanceStatus()`）、リレーション | 変更 |
| ビュー | `resources/` の提供 Blade・CSS・JS | 提供されたまま使う（D14） | — |
| Fortify | `app/Actions/Fortify/CreateNewUser.php` | `RegisterRequest` を使って検証し、ユーザーを作る（D5） | 生成後に変更 |
| | `app/Http/Responses/LoginResponse.php`、`LogoutResponse.php` | ログイン後・ログアウト後の移動先を、ログイン画面（ガード）で分ける | 新規 |
| プロバイダー | `app/Providers/FortifyServiceProvider.php` | ビューの指定、`LoginRequest` の差し替え、ログイン画面ごとのガードの指定（D6）、管理者のログイン画面で管理者だけを通す確認（D22）、レスポンスの差し替え | 生成後に変更 |
| | `app/Providers/AppServiceProvider.php` | `preventLazyLoading()`（D13） | 変更 |
| | `app/Providers/RouteServiceProvider.php` | `HOME = '/attendance'` | 変更 |
| 設定 | `config/auth.php` | `admin` ガードを足す（`users` を使う。D7） | 変更 |
| | `config/fortify.php` | 使う機能だけにする（[screens.md](screens.md) の「認証と権限」） | 生成後に変更 |
| | `config/app.php` | タイムゾーン `Asia/Tokyo`、言語 `ja`、Faker の言語 `ja_JP` | 変更 |
| | `pint.json` | `laravel` プリセットのまま、テストのメソッド名だけをキャメルケースにする | 新規 |
| DB | マイグレーション（users を変更、4つ新規）、ファクトリー、シーダー | [database.md](database.md) | 新規・変更 |
| 言語 | `lang/ja/auth.php`、`lang/ja/validation.php`、`lang/ja.json` | [validation.md](validation.md) の「日本語化」 | 新規 |
| 環境 | `.env.example` | Sail の値（`DB_HOST=mysql` など）に合わせ、README の手順どおりにコピーして、そのまま使えるようにする | 変更 |
| | `vite.config.js` | 環境構築手順 6 の内容にする。レポートの CSS の行は、応用の最初の Issue で足す | 変更 |
| | `compose.yaml` | 初期構築で変更済み | — |
| | `public/index.php`、`.htaccess`、`favicon.ico`、`robots.txt` | 抜けている Laravel の初期ファイルを戻す（[development.md](development.md) の「初期設定で行うこと」） | 新規 |
| 文書 | `README.md` | 環境構築手順、ログイン情報（[development.md](development.md) の「提出物」） | 変更 |
| テスト | `tests/Feature/` の各ファイル | [testing.md](testing.md) の「テスト一覧」 | 新規 |
| | `tests/TestCase.php` | 全テストに共通の準備（`withoutVite()`、今の日時を止める）と、申請一覧のタブを分ける補助メソッド | 変更 |
| | `phpunit.xml` | Unit のテストスイートを消す | 変更 |
| 削除 | Fortify が生成する使わない Action とその登録、2段階認証用マイグレーション、`tests/Unit/ExampleTest.php`、`tests/Feature/ExampleTest.php`、Laravel の初期状態にある使わないファイル（`BroadcastServiceProvider`、`TrustHosts`、`routes/channels.php`、`routes/console.php`）、中身のない `//`、使っていない `use`、コメントアウトしたコード（D12） | | 削除 |

### 作成・変更するファイル（応用要件）

機能ごとの設計を足すときに、この表へ足す。

| 機能 | ファイル | 役割 | 区分 |
|---|---|---|---|
| コード品質 | `app/Models/Concerns/FormatsAttendanceRecord.php` | `AttendanceRecord` の Blade 向けの変換（アクセサ、`toListRow()`、`toDetail()`） | 新規 |
| メール認証 | `routes/web.php` | 誘導画面・認証・再送のルートと、`verified` ミドルウェア（D38） | 変更 |
| | `app/Models/User.php` | `MustVerifyEmail` を実装する | 変更 |
| | `app/Http/Responses/RegisterResponse.php`、`VerifyEmailResponse.php`、`EmailVerificationNotificationSentResponse.php` | 会員登録・認証・再送のあとの移動先とメッセージ（[screens.md](screens.md) の「認証と権限」） | 新規 |
| | `app/Providers/FortifyServiceProvider.php` | 誘導画面のビューの指定、レスポンスの差し替え、認証メールの文言 | 変更 |
| | `config/fortify.php` | `features` に `emailVerification()` を足す | 変更 |
| | `lang/ja.json` | メールの定型文とエラー画面の文言（[validation.md](validation.md) の「日本語化」） | 変更 |
| | `.env.example` | `APP_NAME` をアプリの名前にする（認証メールに出る） | 変更 |
| | `tests/Feature/EmailVerificationTest.php`、`RegisterTest.php` | ID 16 と、会員登録のあとの移動先（[testing.md](testing.md)） | 新規・変更 |
| CSV 出力 | `routes/web.php` | `/export` のルート | 変更 |
| | `app/Http/Controllers/Admin/StaffAttendanceController.php` | 月次の勤怠を CSV で返す（`exportMonthly()`） | 変更 |
| | `app/Http/Requests/StaffAttendanceExportRequest.php` | [validation.md](validation.md) の「CSV 出力」 | 新規 |
| | `tests/Feature/Admin/StaffAttendanceExportTest.php` | [testing.md](testing.md) の「CSV 出力」 | 新規 |
| マイ勤怠レポート | `routes/web.php` | `/attendance/report` のルート | 変更 |
| | `app/Http/Controllers/AttendanceReportController.php` | マイ勤怠レポートの画面 | 新規 |
| | `app/Models/AttendanceRecord.php` | 1日ごとの残業・遅刻・早退・長時間労働の判定 | 変更 |
| | `app/Models/User.php`、`app/Models/Concerns/BuildsAttendanceReport.php` | 6か月の集計（[rules.md](rules.md) の「マイ勤怠レポート」） | 変更・新規 |
| | `database/seeders/AttendanceReportSeeder.php`、`AttendanceRecordSeeder.php`、`DatabaseSeeder.php` | user1 のデータ（[database.md](database.md) の「シーディング」） | 新規・変更 |
| | `tests/Feature/AttendanceReportTest.php` | ID 20（[testing.md](testing.md)） | 新規 |
| 公開 API | `routes/api.php` | `/api/v1/attendance-records` の5つのルート（[api.md](api.md)） | 変更 |
| | `app/Http/Controllers/Api/V1/AttendanceRecordController.php` | 5つのエンドポイント（FN063） | 新規 |
| | `app/Http/Requests/Api/V1/IndexAttendanceRecordRequest.php`、`StoreAttendanceRecordRequest.php`、`UpdateAttendanceRecordRequest.php` | [validation.md](validation.md) の「公開 API」 | 新規 |
| | `app/Http/Resources/AttendanceRecordResource.php`、`UserResource.php`、`AttendanceBreakResource.php`、`ApplicationResource.php` | 返す JSON の形（FN064） | 新規 |
| | `app/Policies/AttendanceRecordPolicy.php` | `update`・`delete`・`before()`（D39） | 変更 |
| | `app/Exceptions/Handler.php` | `api/*` のエラーを JSON にする（FN068） | 変更 |
| | `lang/ja.json`、`README.md` | エラーの件数の文言、API の使い方 | 変更 |
| | `tests/Feature/Api/V1/` の3つ | ID 17〜19（[testing.md](testing.md)） | 新規 |

### 依存の向き

- コントローラーは FormRequest・Policy・モデルを使う。モデルはコントローラー・FormRequest・Policy を知らない。
- 業務ルール（打刻の可否、時間の計算、申請の承認）はモデルに置く（D10）。
- ビューに渡すのは、モデル・コレクション・配列だけにする。

---

## 決定事項

仕様に書かれていないこと、仕様どうしが矛盾していたこと、仕様から変えたことについての決定。D1〜D13 は 2026-12-15、D14〜D17 は 2026-12-16、D18〜D23 は 2026-12-21、D24〜D26 は 2026-12-22、D27〜D36 は 2026-12-24、D37 は 2026-12-25、D38・D39 は 2026-12-26、D40〜D42 は 2026-12-30 に決定（D11 は 2026-12-16 と 2026-12-17 に、D6・D7・D22 は 2026-12-22 に、D12 は 2026-12-24 に、D7〜D9・D12・D14〜D16・D32・D36 は 2026-12-25 に変更）。

| No | 決定 | 理由 |
|---|---|---|
| D1 | Fortify（`laravel/fortify`）を追加する。それ以外のパッケージは追加しない | 開発プロセスは「指定の技術スタック以外のパッケージを追加しない」としているが、Fortify は機能要件が指定している技術のため、対象外とした（A2） |
| D2 | 応用要件は基本要件の完成後に着手する | 基本要件を仕上げてから応用要件に進める進め方にしたため。機能要件の「基本要件実装後に着手」にも合う |
| D3 | 休憩のモデル名は `BreakTime` にし、テーブル名は仕様どおり `breaks` にする | `break` は PHP の予約語で、クラス名に使えないため |
| D4 | 打刻ステータス（勤務外・出勤中・休憩中・退勤済）は DB に保存せず、当日の勤怠と休憩から求める | 保存すると勤怠と食い違うおそれがあるため。日付が変われば自然に「勤務外」に戻る |
| D5 | 会員登録の検証は `RegisterRequest` に書き、Fortify の `CreateNewUser` から使う。ログインの検証は、Fortify の `LoginRequest` を継承したクラスに差し替える | 「Fortify を使う」と「検証は FormRequest」の両方を満たすため |
| D6 | 管理者ログイン（`/admin/login`）にも Fortify のログイン処理を使う。ログインに使うガードは、`/login` では `web`、`/admin/login` では `admin` にする（D7） | ログイン処理を2つ書かずに、Fortify を使う要件を満たすため。Fortify はガードを1つしか使わないので、ログイン画面のパスでガードを切り替える |
| D7 | 一般ユーザーと管理者は、同じ `users` テーブルで扱い、管理者フラグ `admin_status` で区別する。ガードは、一般ユーザーの画面の `web` と、管理者の画面の `admin` に分け、画面の権限はルートの認証ミドルウェア（`auth:web`・`auth:admin`）で確かめる。`admin` ガードでログインできるのは管理者だけ | テーブルとフラグは、ダミーデータの仕様が `users` テーブルのフラグ `admin_status` で管理者を表しているため。提供 Blade も同じ名前を使う。ガードを分けるのは、管理者が同じアカウントで両方のログイン画面からログインし（D24）、どちらの側にログインしているかで画面を分けるため。申請一覧の同じパスを「認証ミドルウェアで区別」する画面設計（PG12 の留意点）と、機能ごとにログイン・ログアウトするユーザーストーリー（US002・US004・US005）に合わせた |
| D8 | 修正申請は、対象日と申請日時のカラムを持たない。対象日は勤怠の日付（`worked_on`）を、申請日時は申請の `created_at` を使う | 日付は修正できない仕様で、同じ値を二重に持たないため。提供 Blade の `new_date`・`application_date` には、この2つの値を渡す（D15） |
| D9 | 承認状態は DB に `pending` / `approved` で保存し、画面には「承認待ち」「承認済み」と出す | 値を定数で扱い、表示の文言と分けるため。提供 Blade の `approval_status` には、画面の文言を渡す（D15） |
| D10 | 業務ルールはモデルに置き、サービスクラスは作らない。月次一覧の組み立て（一般の一覧・スタッフ別一覧・CSV で共用）と、勤怠詳細の組み立て（一般・管理者の詳細で共用）もモデルに置く | コントローラーは受け取って返すだけにするため |
| D11 | テストケース一覧の ID 1〜15 のテストは、その機能を作る Issue で書き、Issue ごとに全部のテストを回す。あとの Issue で作る画面を使うテストは、その画面を作る Issue で書く。ID 16〜20 も、その機能を作る Issue で書く | 前に作った機能を壊していないかを、Issue ごとに確かめるため。開発プロセスではテストは応用要件だが、ロードマップに合わせて ID 1〜15 のテストを基本要件に含める。ロードマップでは基本機能を作り終えたあとにまとめて書くが、機能と一緒に書くことにした |
| D12 | 使わないファイルと、使わないコードを消す（モジュール構成の「削除」の行）。使わないコードは、コメントアウトしたコード、Laravel の初期状態にある中身のない `//`・見本のルート（`api/user`）・見本のコマンド（`inspire`）、使っていない `use`。提供物（`resources/`）は、使わないものがあっても消さない（D14） | 規約の「デッドコードの削除」と、開発プロセスの「コメントアウトが適正か」「クラスやファイルの読み込みは必要十分か」に合わせるため |
| D13 | `preventLazyLoading()` を有効にする | N+1 の原因になる先読み忘れに、開発中に例外で気づけるようにするため |
| D14 | 提供 Blade・CSS（`resources/`）は変更しない。画面設計や機能要件と違うところは、バックエンドで合わせられるもの（リンク先・送信先のパス。D16）だけ合わせ、次のものは提供のままにする。<br>・承認待ちのメッセージ: FN027・FN033 は「承認待ちのため修正はできません。」、提供 Blade は「承認待ちのため修正できません」<br>・退勤後のヘッダー: Figma は「今月の出勤一覧」「申請一覧」に変わるが、提供 Blade は変わらない<br>・勤怠詳細（PG05）の備考: Figma は複数行の欄、提供 Blade は1行の欄 | クライアントに確認し、提供物は変更不可との回答を得たため。Blade・CSS のファイル名、Blade の中の変数名、フォームの項目名も提供時のとおりにする |
| D15 | 自分で名前を付けるところ（DB のカラム、モデル、メソッド、ルート名など）は、コーディング規約を守る（時刻は `_at`・日付は `_on` で終える、修正申請の呼び名は correction request にそろえる、など）。提供 Blade が使う名前（`clock_in`、`$application` など）は、コントローラーの変数、組み立てた配列のキー、モデルのアクセサ、FormRequest で受け持ち、DB の名前と変換する。名前の対応は [database.md](database.md) と [screens.md](screens.md) に書く。例外は、仕様が名前を決めている `admin_status`、Laravel・Fortify が決めている名前（`rules()`・`messages()` など）、応用の公開 API で仕様が決めている名前 | 提供 Blade の名前は変えられない（D14）が、Blade が見るのは渡された値の名前だけで、DB のカラム名は見ないため。DB のカラム名は仕様で決まっておらず、納品後の保守・運用はクライアント側で行うので、規約に合わせる |
| D16 | 勤怠詳細の URL は画面設計どおり、一般ユーザーは `/attendance/detail/{id}`、管理者は `/admin/attendance/{id}` に分ける。提供 Blade のリンク先・送信先の `/attendance/{id}` は、ログインしている側の勤怠詳細のパスへ、申請一覧（PG06）の「詳細」の `/application/{id}` は、その申請の勤怠の `/attendance/detail/{id}` へ転送する。転送は、送信の内容とメソッドを保つ 307 で行う | URL は、クライアントに確認し、画面設計どおりと回答を得たため（A1）。提供 Blade のパスは変えられない（D14）ので、受け取ってから転送する。画面と送信の処理・権限の確認を、画面設計のパスの1か所だけに置ける |
| D17 | 今のステータスで押せない打刻、承認待ちの申請がある勤怠への修正申請、承認済みの申請への承認は、何も変えずに元の画面へ戻し、メッセージは出さない | 画面には送れるボタンとフォームしか出ず、起きるのは二重送信や古い画面からの送信だけのため。打刻画面にはメッセージを出す場所がなく、戻った画面が今の状態を示すため |
| D18 | 出勤・退勤のエラー文言は、おかしい欄に合わせて変える。<br>・出勤だけが空欄・形式違い: 「出勤時間が不適切な値です」<br>・退勤だけが空欄・形式違い: 「退勤時間が不適切な値です」<br>・両方が空欄・形式違い: 上の2つを並べて出す<br>・出勤が退勤より後（同じ時刻を含む）: 「出勤時間もしくは退勤時間が不適切な値です」 | どこを直せばよいかが分かるようにするため。前後が逆のときは、どちらが誤りかを決められず、FN029・FN039 が文言を決めているので、そのとおりにする。同じ操作で「出勤時間が不適切な値です」としているテスト ID11 は、FN029 に読み替える（B1） |
| D19 | 仕様の誤記は、次のように読む。<br>・ステータス名: テスト ID6〜8 の「勤務中」は「出勤中」<br>・テスト ID9・14: 「翌月」を押すと、翌月の情報が出る（テスト内容の「前月の情報」は誤記）<br>・プロジェクト概要の冒頭の「coachtechフリマ」: 勤怠管理アプリ<br>・基本設計書の画面名「出勤登録画面」: 「勤怠登録画面」<br>・PG09 のパス: 先頭に「/」を足した `/admin/attendance/{id}` | ステータス名は、Figma と FN019・FN020 が「出勤中」のため。ほかは、期待挙動や画面設計などのほかの記載から、正しい読み方が分かるため（B1） |
| D20 | 勤怠一覧には休憩の合計時間だけを出し、休憩ごとの時刻は勤怠詳細で確かめる。テスト ID7「休憩時刻が勤怠一覧画面で確認できる」は、一覧の休憩の合計で確かめる | Figma の一覧に出ているのが休憩の合計時間だけのため。FN021「休憩に関する時刻が管理画面で正確に確認できること」は、勤怠詳細で満たす（B2） |
| D21 | 勤怠詳細（PG05・PG09）で入力する時刻は `HH:MM`（`09:00`）の形だけを通し、`9:00` などはエラーにする。休憩の形式違い、終了が開始以前、休憩どうしの重なり、開始・終了の片方だけの入力は「休憩時間が不適切な値です」にする | 時刻の形式と、これらの文言が FN029・FN039 にないため。形式は画面に出している時刻の形に、文言は FN029・FN039 の休憩の文言にそろえる（B5） |
| D22 | 管理者のログイン画面は管理者だけを通し、一般ユーザーには「ログイン情報が登録されていません」を出す。もう一方の側の画面（`web` でログインしているときの管理者の画面と、`admin` でログインしているときの一般ユーザーの画面）と、ほかの人の勤怠の詳細・修正申請は 403 にする。`/` は、`web` でログインしていれば打刻画面、`admin` でログインしていれば日次勤怠一覧へ移す（未ログインならログイン画面）。管理者は、一般ユーザーのログイン画面からもログインできる（D24） | どれも仕様に書かれていないため。文言は FN016 にあるものを使う。403 は、応用の FN067（ほかのユーザーの勤怠を操作したときは 403）にそろえる（B8） |
| D23 | 日次勤怠一覧には、その日の勤怠があるユーザーだけを出す。出勤していないユーザーの空欄の行は出さない。FN034「まだされていない勤怠のフィールドは空白」は、出勤したあとのまだ打刻していない欄（退勤など）のことと読む | FN034・テスト ID12 が「その日になされた」勤怠としていて、提供 Blade も勤怠がないユーザーの行を出さないため。Figma からは、どちらとも読める（B10） |
| D24 | 管理者も、管理者のアカウントのまま打刻し、修正申請を出せる。一般ユーザーのログイン画面（`/login`）からログインすると一般ユーザーの画面（打刻・勤怠一覧・勤怠詳細・修正申請・申請一覧）を、管理者のログイン画面（`/admin/login`）からログインすると管理者の画面を使う | クライアントに確認し、管理者も打刻すること、同じメールアドレスで `/login` にも `/admin/login` にもログインすることの回答を得たため（B14） |
| D25 | 仕様が「全一般ユーザー」「全ての一般ユーザー」を対象にしている画面は、管理者も含めた全ユーザーを対象にする。スタッフ一覧（FN041）には管理者も出し、スタッフ別勤怠一覧（FN043）で管理者の勤怠も開ける。管理者の申請一覧（FN047・FN048）には、管理者が出した修正申請も出す。日次勤怠一覧（FN034「全ユーザー」）にも管理者の勤怠を出し、管理者の勤怠も勤怠詳細（PG09）で直せる（本人の勤怠も直せる。D34）。管理者のダミーの勤怠は、指定どおり作る | クライアントに確認し、管理者は一般ユーザーに含まれるとの回答を得たため（B9） |
| D26 | `web` と `admin` に、同じブラウザで同時にはログインさせない。どちらかでログインしている間は、どちらのログイン画面（会員登録画面を含む）を開いても、ログインしている側の最初の画面へ移す。もう一方の側を使うときは、ログアウトしてからログインし直す | 両方にログインしていると、同じパスの申請一覧でどちらの画面を出すかが決まらず、一般ユーザーの画面のヘッダーの「申請」から管理者の申請一覧に移ってしまうため。Fortify のログアウトはセッションごと消すので、片方からログアウトすると両方ともログアウトされることにもよる |
| D27 | 勤怠は出勤した日の記録とし、0時を過ぎたら翌日の「勤務外」から始める。日付をまたぐ勤務は扱わない。退勤の押し忘れは、修正申請・直接修正で直す | クライアントに確認し、Figma に日付をまたぐ勤務はないので考えなくてよいと回答を得たため（B3） |
| D28 | 打刻をしなかった日（勤怠がない日）は、修正申請できない | クライアントに確認し、提供 Blade のとおり（記録がない日に「詳細」を出さない）でよいと回答を得たため（B4） |
| D29 | 休憩の取り消しは、機能として作らない。開始・終了とも空欄の休憩の行は、休憩にしない。今ある休憩の行を両方空欄にしたときも、同じ扱いになる | クライアントに確認し、休憩するときは休憩入を押すので取り消しは想定しなくてよく、要件に書かれていない機能は作らなくてよいと回答を得たため（B6）。空欄の行を休憩にしないのは、FN026 の空の1行を空のまま送れるようにするため。今ある行だけ空欄を止める検証は、要件にないので足さない |
| D30 | 修正申請に却下（差し戻し）はない。承認済みになった勤怠は、もう一度申請できる。管理者は承認待ちの申請がある勤怠も直接修正でき、申請は承認待ちのまま残る。直接修正は申請一覧に出さない。申請一覧の「詳細」は勤怠詳細を開き、承認済みの申請では今の勤怠を出す | クライアントに確認し、要件に書かれていない機能（却下）は不要で、ほかは想定どおりでよいと回答を得たため（B7）。再申請と承認待ちのときの直接修正は、止める処理を作らないとこうなる |
| D31 | 打刻は秒まで記録し、計算と表示では時刻ごとに秒を切り捨てる | クライアントに確認し、想定どおりでよいと回答を得たため（B11） |
| D32 | 基本設計書のルート表は、行を足さずに13画面の行に書く。同じパスの送信（打刻・修正申請・直接修正・承認の POST）は、その画面の行のメソッドに一緒に書く。パスの違うルート（ログアウト、`/`、転送用のルート、応用のルート）は、関係する画面の行の説明に書く。転送用のルート（D16）は、勤怠詳細（PG05・PG09）の行に書く。ほかをどの行に書くかは、基本設計書を埋めるときに決める | クライアントに確認し、ルートは応用を含めて13画面に収め、行は足せないと回答を得たため（B12）。アプリのルートは13画面のパスだけにはできない（ログアウトは FN013・FN017、`/` は提供 Blade のロゴのリンク先、転送用のルートは提供 Blade のリンク先・送信先（D16）、応用は FN052・FN057〜 でパスが決まっている）ので、基本設計書の書き方の決まりと読んだ |
| D33 | 一覧の休憩欄は、終わった休憩があればその合計を出す。なければ、退勤前は空欄、退勤後は `0:00` を出す | クライアントに確認し、休憩するときは休憩入を押すので考えなくてよいと回答を得たため（B13）。休憩を押さずに退勤した日の表示は回答では決まらないので、想定のまま（空欄を「まだ決まっていない」の意味だけにする）にした。休憩の打刻忘れは、修正申請・直接修正で直す |
| D34 | 管理者は、本人の修正申請も承認でき、本人の勤怠も直接修正できる | クライアントに確認し、想定どおりでよいと回答を得たため（B14） |
| D35 | Fortify のルートの自動登録は使わず（`Fortify::ignoreRoutes()`）、使うルートだけを `routes/web.php` に書く。処理は、Fortify のコントローラーをそのまま使う | 自動登録では、使わないパスワード確認のルート（`/user/confirm-password` など）が、`config/fortify.php` の設定にかかわらず登録され、開くと 500 になるため。要件にも画面設計にもないルートなので、画面を足すのではなく、登録しない |
| D36 | 提供 Blade・CSS の見た目が Figma と違うところ（余白、大きさ、列の位置、承認画面（PG13）の空の休憩の行の「〜」など）は、提供のままにする | 提供物は変更しないため（D14） |
| D37 | 環境は、環境構築手順のとおりに作っても動くようにする。`resources/` を提供リポジトリのもので上書きし、`vite.config.js` を手順 6 の内容に置き換えても、リポジトリの中身と変わらない状態を保つ | クライアントに確認し、環境構築は README ではなく要件の手順で行われるとの回答を得たため |
| D38 | メール認証が済むまでは、一般ユーザーの側の画面（PG03〜PG06・PG14 と転送用のルート）を開けず、メール認証誘導画面へ移す。管理者だけの画面（PG08〜PG11・PG13）では確かめない | 仕様（FN011）にあるのは、会員登録のあとと、未認証でログインしたときの誘導だけだが、Fortify は認証の前にログインした状態にするので、URL を直接開くと認証しないまま使えてしまうため。管理者は会員登録では作れず、ダミーデータの管理者は認証済みのため |
| D39 | `AttendanceRecordPolicy` の `before()` で管理者を通すのは、公開 API の `update`・`delete` だけにする | API 仕様書（AP06）には「管理者を全許可」とあるが、すべて通すと、`web` でログインした管理者が、ほかの人の勤怠の詳細と修正申請（PG05）を開けてしまい、D22 と合わなくなるため |
| D40 | CSV 出力（FN045）の中身は、スタッフ別勤怠一覧（PG11）と同じにする。列は「詳細」を除く日付・出勤・退勤・休憩・合計で、勤怠のない日も空欄の行で出す。文字コードは BOM 付き UTF-8、ファイル名は `attendance_ユーザーID_年-月.csv` にする | FN045 が出力するものを「勤怠一覧情報」としていて、基本要件で作った一覧を指すと読めるため（C1）。文字コードとファイル名は仕様にないので、Excel で文字化けせず、だれのどの月かが分かるように決めた |
| D41 | 公開 API の一覧には `breaks` を含めない。例にある `user_name` は返す | API 仕様書の「API Resource の構造」に、一覧では省略されるとあり、AP01 の例にもないため（C3）。AP01 の「実装方法」のとおりに `breaks` を読むと含まれてしまうが、返すものは説明と例に合わせる |
| D42 | 公開 API の詳細の `applications`（修正申請）は、`id`・`approval_status`・`new_date`・`new_clock_in`・`new_clock_out`・`comment`・`application_date` を返す。申請の休憩は含めない | 仕様は修正申請を含めることだけを決めていて、項目を決めていないため、提供 Blade と同じ名前で決めた（C4）。申請の休憩は、AP02 が読み込む関連に挙がっていない |

---

## 回答待ちの想定

クライアントに確認する項目。回答が来るまでは、このとおりに作る。回答が来たら、その行を「決定事項」に移す。番号は確認事項の通し番号（A は着手前に決めて「決定事項」に入れた項目、B は基本要件、C は応用要件の項目）。

今、回答待ちの項目はない。基本要件の確認事項（B1〜B14）は、すべて回答を得て「決定事項」に移した。応用要件の確認事項のうち C1・C3・C4 は、仕様を読み直し、クライアントに聞かずに決めた（D40〜D42）。
