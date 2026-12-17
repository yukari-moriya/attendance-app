# coachtech 勤怠管理アプリ 設計書

- 仕様の原本: 仕様スプレッドシート（プロジェクト概要・機能要件・画面設計・開発プロセス・環境構築手順・テストケース一覧）、Figma、コーディング規約（Notion）、提供 Blade。本設計書だけで実装できるよう、必要な内容はすべてこのフォルダに書く。
- 本書と原本が食い違うときは原本に従う。ただし「決定事項」に書いた項目は本書を優先する。
- 仕様の不明点はクライアントに確認中。回答が来るまでは「回答待ちの想定」のとおりに作る。

## 目次

| ファイル | 内容 | 読む場面 |
|---|---|---|
| [README.md](README.md) | 概要、対象範囲、技術スタック、モジュール構成、決定事項、回答待ちの想定 | 最初に全体をつかむとき |
| [development.md](development.md) | 開発環境と初期構築、コーディング規約、Git 運用、提出物 | 環境構築・コミット・提出のとき |
| [screens.md](screens.md) | ルーティング、画面遷移図、操作確認表、画面ごとの処理、認証と権限 | コントローラーとルートを書くとき、ブラウザで確かめるとき |
| [rules.md](rules.md) | 打刻ステータスと打刻、時間の計算、日付の区切り、一覧に出す範囲、修正申請の流れ | 打刻・一覧・申請・承認の処理を書くとき |
| [validation.md](validation.md) | 入力チェックとエラーメッセージ、日本語化、エラー時の動作 | FormRequest を書くとき |
| [database.md](database.md) | ER 図、テーブル定義、CRUD 表、モデル、シーディング | マイグレーション・モデル・シーダーを書くとき |
| [testing.md](testing.md) | テストの方針、テスト一覧 | テストを書くとき |

公開 API の設計（api.md）は、応用要件に着手するときに足す（D2）。

---

## 概要

### システム

一般ユーザーが出勤・休憩・退勤を打刻し、自分の勤怠を確かめて修正を申請する画面と、管理者が全スタッフの勤怠を確かめて修正し、修正申請を承認する管理画面からなる Web アプリケーション。応用要件として、メール認証、CSV 出力、マイ勤怠レポート、公開 API を持つ。

- やること: 設計、コーディング（バックエンド）、テスト。納品は GitHub のリポジトリ共有。
- 提出物: アプリ、README、基本設計書・テーブル仕様書・ER 図。

### アーキテクチャ

- Traditional Web（SSR）構成。Blade テンプレートとセッション認証（Cookie）で動かす。
- 画面のルートは `routes/web.php` に置く。一般ユーザーと管理者は同じ `users` テーブル・同じ `web` ガードを使い、管理者フラグ `is_admin` で区別する（D7）。
- Blade テンプレートと CSS（`resources/`）は完成品として提供されている（提供リポジトリの basic ブランチ）。画面を新しく作ることはしない。パスは画面設計に、名前と書き方はコーディング規約に合わせて直す。見た目は変えない（D14・D15）。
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
| コントローラー | `app/Http/Controllers/HomeController.php` | `/` を役割ごとの最初の画面へ移す | 新規 |
| | `StampController.php` | 打刻画面と打刻 | 新規 |
| | `AttendanceRecordController.php` | 一般ユーザーの月次一覧と勤怠詳細 | 新規 |
| | `CorrectionRequestController.php` | 申請一覧（一般・管理者共通のパス）と修正申請 | 新規 |
| | `Admin/AttendanceRecordController.php` | 日次勤怠一覧、勤怠詳細、直接修正 | 新規 |
| | `Admin/StaffController.php` | スタッフ一覧 | 新規 |
| | `Admin/StaffAttendanceController.php` | スタッフ別の月次一覧 | 新規 |
| | `Admin/CorrectionApprovalController.php` | 承認画面と承認 | 新規 |
| FormRequest | `app/Http/Requests/RegisterRequest.php`、`LoginRequest.php`、`StampRequest.php`、`AttendanceDetailRequest.php` | [validation.md](validation.md) | 新規 |
| ミドルウェア | `app/Http/Middleware/EnsureUserRole.php` | `role:admin` / `role:staff`。権限のない画面を 403 にする | 新規 |
| | `Authenticate.php` | 未ログインのときの移動先を、`admin/*` なら `/admin/login` にする | 変更 |
| | `RedirectIfAuthenticated.php` | ログイン済みでログイン画面を開いたら、役割ごとの最初の画面へ移す | 変更 |
| | `app/Http/Kernel.php` | `role` の別名を登録する | 変更 |
| Policy | `app/Policies/AttendanceRecordPolicy.php` | 本人の勤怠かどうかを確かめる（`view`・`requestCorrection`）。応用で `update`・`delete` を足す（FN067） | 新規 |
| モデル | `app/Models/AttendanceRecord.php`、`BreakTime.php`、`CorrectionRequest.php`、`CorrectionRequestBreak.php` | [database.md](database.md) の「モデル」 | 新規 |
| | `app/Models/User.php` | `is_admin`、打刻ステータス（`attendanceStatus()`）、リレーション | 変更 |
| ビュー | `resources/views/` の提供 Blade、`resources/css/` の提供 CSS | パスを画面設計に、名前と書き方をコーディング規約に合わせて直す。見た目は変えない（D14・D15） | 変更 |
| Fortify | `app/Actions/Fortify/CreateNewUser.php` | `RegisterRequest` を使って検証し、ユーザーを作る（D5） | 生成後に変更 |
| | `app/Http/Responses/LoginResponse.php`、`LogoutResponse.php` | ログイン後・ログアウト後の移動先を役割で分ける | 新規 |
| プロバイダー | `app/Providers/FortifyServiceProvider.php` | ビューの指定、`LoginRequest` の差し替え、ログイン画面ごとの権限確認（D6）、レスポンスの差し替え | 生成後に変更 |
| | `app/Providers/AppServiceProvider.php` | `preventLazyLoading()`（D13） | 変更 |
| | `app/Providers/RouteServiceProvider.php` | `HOME = '/attendance'` | 変更 |
| 設定 | `config/fortify.php` | 使う機能だけにする（[screens.md](screens.md) の「認証と権限」） | 生成後に変更 |
| | `config/app.php` | タイムゾーン `Asia/Tokyo`、言語 `ja`、Faker の言語 `ja_JP` | 変更 |
| DB | マイグレーション（users を変更、4つ新規）、ファクトリー、シーダー | [database.md](database.md) | 新規・変更 |
| 言語 | `lang/ja/auth.php`、`lang/ja/validation.php`、`lang/ja.json` | [validation.md](validation.md) の「日本語化」 | 新規 |
| 環境 | `.env.example` | Sail の値（`DB_HOST=mysql` など）に合わせ、README の手順どおりにコピーして、そのまま使えるようにする | 変更 |
| | `vite.config.js`、`compose.yaml` | 初期構築で変更済み | — |
| 文書 | `README.md` | 環境構築手順、ログイン情報（[development.md](development.md) の「提出物」） | 変更 |
| テスト | `tests/Feature/` の各ファイル | [testing.md](testing.md) の「テスト一覧」 | 新規 |
| | `tests/TestCase.php` | 全テストに共通の準備（`withoutVite()`、今の日時を止める）と、申請一覧のタブを分ける補助メソッド | 変更 |
| | `phpunit.xml` | Unit のテストスイートを消す | 変更 |
| 削除 | Fortify が生成する使わない Action とその登録、2段階認証用マイグレーション、`tests/Unit/ExampleTest.php`、`tests/Feature/ExampleTest.php`、`resources/views/welcome.blade.php`、Laravel の初期状態にある使わないファイル（`BroadcastServiceProvider`、`TrustHosts`、`routes/channels.php`）とコメントアウトしたコード（D12） | | 削除 |

応用要件で足すファイルは、応用に着手するときにこの表へ足す。

### 依存の向き

- コントローラーは FormRequest・Policy・モデルを使う。モデルはコントローラー・FormRequest・Policy を知らない。
- 業務ルール（打刻の可否、時間の計算、申請の承認）はモデルに置く（D10）。
- ビューに渡すのは、モデル・コレクション・配列だけにする。

---

## 決定事項

仕様に書かれていないこと、仕様どうしが矛盾していたこと、仕様から変えたことについての決定。D1〜D13 は 2026-12-15、D14〜D17 は 2026-12-16 に決定（D11 は 2026-12-16 に変更）。

| No | 決定 | 理由 |
|---|---|---|
| D1 | Fortify（`laravel/fortify`）を追加する。それ以外のパッケージは追加しない | 開発プロセスは「指定の技術スタック以外のパッケージを追加しない」としているが、Fortify は機能要件が指定している技術のため、対象外とした（A2） |
| D2 | 応用要件は基本要件の完成後に着手する | 基本要件を仕上げてから応用要件に進める進め方にしたため。機能要件の「基本要件実装後に着手」にも合う |
| D3 | 休憩のモデル名は `BreakTime` にし、テーブル名は仕様どおり `breaks` にする | `break` は PHP の予約語で、クラス名に使えないため |
| D4 | 打刻ステータス（勤務外・出勤中・休憩中・退勤済）は DB に保存せず、当日の勤怠と休憩から求める | 保存すると勤怠と食い違うおそれがあるため。日付が変われば自然に「勤務外」に戻る |
| D5 | 会員登録の検証は `RegisterRequest` に書き、Fortify の `CreateNewUser` から使う。ログインの検証は、Fortify の `LoginRequest` を継承したクラスに差し替える | 「Fortify を使う」と「検証は FormRequest」の両方を満たすため |
| D6 | 管理者ログイン（`/admin/login`）にも Fortify のログイン処理を使い、ログイン画面ごとに通す権限を分ける | ログイン処理を2つ書かずに、Fortify を使う要件を満たすため |
| D7 | 一般ユーザーと管理者は、同じ `users` テーブル・同じ `web` ガードで扱い、管理者フラグ `is_admin` で区別する。画面の権限は `role` ミドルウェアで確かめる | ダミーデータの仕様が、`users` テーブルのフラグ（仕様での名前は `admin_status`）で管理者を表しているため。名前は規約に合わせて変える（D15） |
| D8 | 修正申請は、対象日と申請日時のカラムを持たない。対象日は勤怠の日付（`worked_on`）を、申請日時は申請の `created_at` を使う | 日付は修正できない仕様で、同じ値を二重に持たないため。提供 Blade の `new_date`・`application_date` は、この2つを直接使う形に直す（D15） |
| D9 | 承認状態は DB に `pending` / `approved` で保存し、画面には「承認待ち」「承認済み」と出す | 値を定数で扱い、表示の文言と分けるため。提供 Blade の、日本語の文字による比較は、定数を使う比較に直す（D15） |
| D10 | 業務ルールはモデルに置き、サービスクラスは作らない。月次一覧の組み立て（一般の一覧・スタッフ別一覧・CSV で共用）と、勤怠詳細の組み立て（一般・管理者の詳細で共用）もモデルに置く | コントローラーは受け取って返すだけにするため |
| D11 | テストケース一覧の ID 1〜15 のテストは、基本機能をすべて作ったあとにまとめて書く。ID 16〜20 をいつ書くかは、応用要件に着手するときに決める | ロードマップの順に進めるため。開発プロセスではテストは応用要件だが、ロードマップでは ID 1〜15 のテストを基本要件に含め、基本機能を作り終えたあとに書く |
| D12 | 使わないファイルとコメントアウトしたコードを消す（モジュール構成の「削除」の行） | 規約の「デッドコードの削除」に合わせるため。`welcome.blade.php` は Laravel の初期ファイルで、提供物ではない |
| D13 | `preventLazyLoading()` を有効にする | N+1 の原因になる先読み忘れに、開発中に例外で気づけるようにするため |
| D14 | 画面設計（Figma を含む）と機能要件を正とし、提供 Blade がそれと違うところは Blade を直す（リンク先・送信先、承認待ちのメッセージ、退勤後のヘッダー） | 提供 Blade の書き換えは禁止されていないため |
| D15 | コーディング規約を守る。提供 Blade・CSS と、仕様や Blade が決めている名前も規約に合わせて直す（`admin_status` → `is_admin`、時刻は `_at`・日付は `_on` で終える、修正申請の呼び名は correction request にそろえる、など）。新旧の名前の対応は [database.md](database.md) と [screens.md](screens.md) に書く。例外は、Laravel・Fortify が決めている名前（`rules()`・`messages()` など）と、応用の公開 API で仕様が決めている名前だけ | 納品後の保守・運用はクライアント側で行うため |
| D16 | 勤怠詳細の URL は画面設計どおり、一般ユーザーは `/attendance/detail/{id}`、管理者は `/admin/attendance/{id}` に分ける | クライアントに確認し、画面設計どおりと回答を得たため（A1）。提供 Blade はどちらも `/attendance/{id}` を使っているので、D14 のとおり直す |
| D17 | 今のステータスで押せない打刻、承認待ちの申請がある勤怠への修正申請、承認済みの申請への承認は、何も変えずに元の画面へ戻し、メッセージは出さない | 画面には送れるボタンとフォームしか出ず、起きるのは二重送信や古い画面からの送信だけのため。打刻画面にはメッセージを出す場所がなく、戻った画面が今の状態を示すため |

---

## 回答待ちの想定

クライアントに確認中の項目。回答が来るまでは、このとおりに作る。回答が来たら、その行を「決定事項」に移す。番号はクライアントに送った確認事項の番号。

| 確認事項 | 想定 |
|---|---|
| B1 誤記 | 出勤・退勤のエラー文言は「出勤時間もしくは退勤時間が不適切な値です」、ステータスは「出勤中」とする。テストケース一覧の「翌月」のテスト（ID 9・14）は、翌月の情報が出ることを確かめる |
| B2 一覧の休憩時刻 | 一覧では休憩の合計時間で確かめ、休憩ごとの時刻は詳細で確かめる |
| B3 日付の区切り | 勤怠は出勤した日の記録とし、0時を過ぎたら翌日の「勤務外」から始める。日付をまたぐ勤務は対象外 |
| B4 記録がない日 | 修正申請はできない |
| B5 決まっていないエラー | 時刻は `HH:MM`。出勤・退勤の不正は「出勤時間もしくは退勤時間が不適切な値です」、休憩の不正は「休憩時間が不適切な値です」 |
| B6 休憩の取り消し | 開始・終了とも空欄の休憩は削除として扱う |
| B7 申請の運用 | 却下はない。承認後は再申請できる。管理者は承認待ちでも直接修正でき、申請は承認待ちのまま残る。直接修正は申請一覧に出さない。申請一覧の「詳細」は勤怠詳細を開き、承認済みの申請では今の勤怠を出す |
| B8 ログインと権限 | ログイン画面ごとに対象の権限だけを通す。権限のない画面は 403。`/` は役割ごとの最初の画面へ移す |
| B9 管理者自身の勤怠 | 画面には一般ユーザーだけを出す |
| B10 日次一覧の行 | その日の勤怠記録があるスタッフだけを出す |
| B11 時間の端数 | 打刻は秒まで記録し、計算と表示では時刻ごとに秒を切り捨てる |
| B12 基本設計書のルート | 実装したルートをすべて書く |
| B13 一覧の休憩欄 | 終わった休憩があれば合計を出す。なければ、退勤前は空欄、退勤後は `0:00` |

応用に関する確認事項（C1〜C4）は、応用に着手するときにこの表へ足す。
