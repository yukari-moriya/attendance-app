# 開発の進め方

[目次に戻る](README.md)

開発環境、初期構築、コーディング規約、Git の運用、応用要件に着手するときの注意、提出物をまとめる。

## 開発環境

| 項目 | 内容 |
|---|---|
| 必要なもの | Docker（Docker Desktop など）と Git。Windows では WSL2 の中で作業する |
| 起動 | Laravel Sail。コマンドは `./vendor/bin/sail` で動かす。この文書では `sail` と書く（エイリアス `alias sail='[ -f sail ] && bash sail \|\| bash vendor/bin/sail'`） |
| コンテナ | `laravel.test`（PHP 8.2）、`mysql`（MySQL 8.4）、`mailpit`、`phpmyadmin` |
| URL | アプリ http://localhost 、phpMyAdmin http://localhost:8080 、Mailpit http://localhost:8025 |
| DB | 開発用は `laravel`、テスト用は `testing`（[testing.md](testing.md) の「実行環境」） |

バージョンは README の「技術スタック」に書く。

## 初期構築

### 済んでいること

環境構築手順の 1〜6 は、リポジトリの最初のコミットで済んでいる。

- Laravel 10（導入時点で 10.50.5）を作り、Sail（mysql・mailpit、PHP 8.2）を入れ、`compose.yaml` に phpMyAdmin を足した。
- 提供リポジトリの basic ブランチから `resources/` と `public/images/` を取り込み、`vite.config.js` を環境構築手順 6 のとおりにした。どちらも、そのあとも同じ中身に保つ（D14・D37）。

### 初期設定で行うこと

| 対象 | 内容 |
|---|---|
| `public/` | Laravel の初期ファイル（`index.php`、`.htaccess`、`favicon.ico`、`robots.txt`）が抜けているので、Laravel 10 の初期状態から戻す。`index.php` がないと、ブラウザで画面を開けない |
| `config/app.php` | `timezone` は `Asia/Tokyo`、`locale` は `ja`、`faker_locale` は `ja_JP` にする。`fallback_locale` は `en` のままにする（日本語のファイルにない文言は、英語で出す） |
| `.env.example` | DB の値を環境構築手順 4 と同じにする（`DB_HOST=mysql`、`DB_USERNAME=sail`、`DB_PASSWORD=password`）。メールの値（`MAIL_HOST=mailpit`、`MAIL_PORT=1025`）は今のままでよい。`APP_NAME` は、認証メールの差出人・見出し・署名に出るので、応用のメール認証で `"coachtech 勤怠管理アプリ"` にする |
| `AppServiceProvider` | `Model::preventLazyLoading(! app()->isProduction())` を足す（D13） |
| `lang/` | 日本語のファイルを足す（[validation.md](validation.md) の「日本語化」）。英語のファイルは出さない（`lang:publish` はしない）。日本語のファイルにない文言は、Laravel 本体の英語のファイルから出る |
| 使わないファイル | README の「モジュール構成」の「削除」の行のとおり消す（D12）。`welcome` を返す `/` のルートと、`vite.config.js` のコメントアウトした行（レポートの CSS）も消す。`resources/` のファイルは消さない（D14） |
| Fortify | `sail composer require laravel/fortify` で足す（D1）。設定は [screens.md](screens.md) の「認証と権限」のとおり |

## コーディング規約

コーディング規約（Notion）の内容と、このプロジェクトでの当てはめ方。提供物（`resources/`）には当てはめず、提供されたまま使う（D14）。

### PHP のフォーマットと構造

- インデントは 4 スペースにする。
- 関連するコードのまとまりの間に、空行を入れる。
- 1つのファイルには、1つの目的や機能のコードだけを書く。
- クラスは 200 行以内、関数は 80 行以内にする。
- 整形は Laravel Pint（Laravel 10 に入っている）で行う。初期設定（`laravel` プリセット）を使い、`pint.json` で、テストのメソッド名のルール（`php_unit_method_casing`）だけをキャメルケースに変える。プリセットのままだと、テストのメソッド名がスネークケースに直され、命名の規約（メソッドはキャメルケース）と合わないため。

### 命名

| 対象 | 表記 | 例 |
|---|---|---|
| 変数・関数・メソッド | キャメルケース | `$userName`、`calculateTotalScore()` |
| クラス | パスカルケース | `UserAccount` |
| 定数 | 大文字のスネークケース | `MAX_ATTEMPTS` |
| ファイル（モデル・コントローラー・FormRequest・シーダー） | パスカルケース | `AttendanceRecord.php` |
| ファイル（マイグレーション） | スネークケース | `create_attendance_records_table` |

共通事項:

- 正しい英単語と文法を使う（`registUser` ではなく `registerUser`）。ローマ字は使わない。
- 省略しない（`errMsg` ではなく `errorMessage`）。
- 同じ言葉は同じ意味で使う。
- 重ねて書かない（`Resource::$resourceName` ではなく `Resource::$name`）。

変数・プロパティ:

- 名詞で終わる名詞句にする。配列とコレクションは複数形にする。
- 真偽値は `is`・`can` で始め、肯定形にする（`isNotActive` ではなく `isActive`）。
- 日時は `At`、日付は `On` で終える（`clockInAt`、`workedOn`）。
- 形容詞は名詞の前に置く（`deletedPlayers`）。
- 表示するかは `show` ＋名詞、有効かは名詞＋ `Enabled`、あるかは名詞＋ `Exists`、含むかは `has`・`contains` ＋名詞にする。

関数・メソッド:

- 動詞で始め、動詞＋目的語にする（`sortCategories()`）。名前で、していることをすべて表す。
- 変換は `to` ＋名詞にする（`toMinutes()`）。
- 状態を変えるものは、動詞＋目的語＋形容詞にする（`setReceiptPrinted()`）。
- 受け手を主語・目的語として読めるようにする（`$user->activate()`、`$user1->isEqualTo($user2)`）。引数は目的語として読めるようにする（`$user->takePartIn($tour)`）。
- 副作用のない取得は、プロパティのような名前でよい（`fullName()`）。リレーション（`user()`、`breaks()`）もこれに当たる。

規約の例外（D15）:

- Laravel・Fortify が決めている名前（`rules()`、`messages()`、`$fillable`、`password_confirmation` など）
- PHPUnit がテストを見つけるための、メソッド名の先頭の `test`（[testing.md](testing.md) の「名前の付け方」）
- 仕様が決めている名前（`admin_status`、応用の公開 API の名前）
- 提供 Blade が使う名前（変数、配列のキー、アクセサ、フォームの項目名。[screens.md](screens.md)・[database.md](database.md) の「提供 Blade の名前との対応」）

### コードのクリーンさ

- アーリーリターン: 条件を満たさない場合やエラーを先に確かめて返し、ネストを減らす。
- マジックナンバーを避ける: 意味のある数字や文字列は定数にする（打刻ステータス・承認状態の値など）。
- デッドコードを消す: 使っていない変数・関数・クラス・ファイルと、コメントアウトしたコードを残さない（D12）。使っていないクラスを `use` しない。
- YAGNI: 今必要でない機能を足さない。
- コメントは、コードを読んでも分からない理由だけに書く。処理をなぞるだけのコメントは書かない（次の PHPDoc は除く）。
- 型宣言: すべてのメソッドに、引数と戻り値の型を書く。親クラスやインターフェースの引数に型がないときは `mixed` にし、実際の型は PHPDoc に書く。
- PHPDoc: 主要なメソッドに、処理内容・引数・戻り値を日本語で書く。
  - 書く: コントローラーのアクション、Policy、モデルと FormRequest に自分で足した処理（打刻、時間の計算、承認、Blade に渡す配列の組み立てなど）
  - 書かない: リレーション、提供 Blade が読む名前のためのアクセサ、数行の private メソッド
- PHPDoc でクラスが 200 行を超えるときは、Blade 向けの変換（アクセサ、`toListRow()`、`toDetail()`）を `app/Models/Concerns/` のトレイトに分ける。
- ループは、`foreach` ではなく Collection のメソッド（`map`、`filter`、`groupBy` など）で書く。

### HTML・CSS

- 画面は、提供 Blade・CSS（`resources/`）をそのまま使い、変更しない（D14）。値の渡し方は、コントローラーとモデルを提供 Blade に合わせる（[screens.md](screens.md) の「Blade に渡す変数」）。
- 規約に合わないところが提供物にあっても、直さない。

## Git の運用

### ブランチ

- 設計書（`docs/`）、`CLAUDE.md`、`.claude/`（Claude Code の設定とスキル）の変更は、main に直接コミットする。
- 実装は、Issue ごとにブランチを作る。ブランチ名は `feature/<Issue番号>-<内容>`（`<内容>` は英小文字とハイフンで短く。例: `feature/3-initial-setup`）。
- 実装の途中で設計と違うことが必要になったら、先に設計書を直して main にコミットし、それからブランチで実装する。

### コミット

- メッセージは `<種類>: <何をしたか>` の形で、日本語で書く。必要なら、本文に箇条書きで中身を足す。

| 種類 | 使うとき |
|---|---|
| `feat` | 機能を足す |
| `fix` | 不具合を直す |
| `refactor` | 動きを変えずにコードを直す |
| `test` | テストを足す・直す |
| `docs` | 設計書・README を書く・直す |
| `chore` | 設定、パッケージ、使わないファイルの削除など |

- Issue の「やること」の1項目を、1コミットにするのを基本にする。
- Pint・ビルド・テストは、コミットごとではなく、Issue の最後のコミットのあとにまとめて通す。機能ごとに通っていることが大事で、途中のコミットは機能が半分しかできていないため。変えたものに応じて次を通す。
  - PHP を変えたとき: `sail bin pint`
  - Blade・CSS を変えたとき: `sail npm run build`
  - PHP・Blade を変えたとき（最初のテストを書いたあと）: `sail artisan test`
- 確認で直しが出たら、直しのコミットを足す。コミット済みのものは書き換えない。
- `.env` はコミットしない（`.gitignore` に入っている）。

### PR

- main へのマージは、GitHub の PR で行う。
- PR の本文は、概要・やったこと・確かめたことを書き、一番下に `Closes #<Issue番号>` を書く。マージすると Issue が閉じる。
- マージしたら、main を pull し、マージしたブランチをローカルと GitHub から消す。GitHub の自動削除は使わない（消すときに、消したことが分かるようにするため）。

## 応用要件に着手するとき

- 提供リポジトリの advanced ブランチは、basic ブランチに次の2つのファイルを足したもの。ほかの Blade・CSS・画像は basic と同じ。
  - `resources/views/reports/index.blade.php`
  - `resources/css/reports/index.css`
- 環境構築手順のとおり、advanced ブランチの `resources/` を上書きコピーする。取り込んだファイルは変更しない（D14）。
- 取り込んだら、`vite.config.js` に `resources/css/reports/index.css` を足す（環境構築手順 6 の内容と同じになる）。
- 取り込みは、応用の最初の Issue で行う。同じ Issue で、今のコードを上の「コードのクリーンさ」の型宣言・PHPDoc・ループの決まりにそろえ、先読みの漏れがないことと、Mailpit にメールが届くことを確かめる。シーダーのループは、user1 のデータを作る Issue で直す。
- 応用で足すほかのこと（ルート、画面、公開 API の設計書 `api.md`、user1 のダミーデータ、型宣言と PHPDoc）は、README の「対象範囲」のとおり。

## 提出物

| 提出物 | 内容 |
|---|---|
| アプリ | GitHub のリポジトリ（main ブランチ） |
| README.md | 次の「README に書くこと」 |
| 基本設計書・テーブル仕様書 | 仕様スプレッドシートのシートを、設計書（[screens.md](screens.md)・[database.md](database.md)・[validation.md](validation.md)）の内容で埋める |
| ER 図 | [database.md](database.md) の ER 図（mermaid）を、README にそのまま書く。テーブル仕様書には、表示した図のスクリーンショットを貼る。画像ファイルはリポジトリに置かない |

### README に書くこと

見出しは、開発プロセスの「README必要情報」に合わせ、最後に「使うときの注意」を足す。

| 見出し | 内容 |
|---|---|
| アプリケーション名 | coachtech 勤怠管理アプリ |
| 環境構築 | 次の「クローンからの手順」 |
| 使用技術（実行環境） | PHP 8.2、Laravel 10.x、Laravel Fortify 1.x、MySQL 8.4、Mailpit、Docker（Laravel Sail）、phpMyAdmin |
| ER 図 | [database.md](database.md) と同じ mermaid の ER 図 |
| URL | 開発環境 http://localhost/ 、phpMyAdmin http://localhost:8080/ 、Mailpit http://localhost:8025/ |
| ログイン情報 | 一般ユーザー: `user1@example.com` / `password`、`user2@example.com` / `password`<br>管理者: `user3@example.com` / `password`（管理者の画面は http://localhost/admin/login から、打刻などの一般ユーザーの画面は http://localhost/login からログインする。D24） |
| 使うときの注意 | ・勤怠詳細で入力する時刻は、半角の `09:00` の形にすること。`9:00` などはエラーになる（D21）<br>・一般ユーザーの画面と管理者の画面には、同時にはログインできない。もう一方を使うときは、ログアウトしてからログインし直す（D26） |
| 公開 API（応用） | エンドポイントの一覧、トークンの作り方、`curl` の例（[api.md](api.md)） |

### クローンからの手順

README の「環境構築」には、次の手順を書く。環境構築手順の 7 と同じコマンドで、クローンしたあとに要る手順（`.env` の作成と、`vendor/` を作るための `composer install`）を前に足したもの。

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

`sail up -d` のあと、MySQL は初回の準備に 20 秒ほどかかり、その前に `migrate --seed` を実行すると `Connection refused` で失敗する。README には、そのときは少し待ってから `migrate --seed` をもう一度実行することを書く（コマンドは環境構築手順の 7 と同じままにする）。

環境構築手順の 1〜6 の結果（Laravel・Sail・phpMyAdmin・`resources/`・`vite.config.js`）はリポジトリに入っている。そのため、クローンしたものに手順 5・6 をもう一度行っても、中身は変わらない（D37）。

### 提出前の確認

- [ ] `resources/` が、提供リポジトリのものと同じである（`diff -r` で差が出ない）。`vite.config.js` の内容が、環境構築手順 6 と同じである（D14・D37）
- [ ] 新しくクローンしたフォルダで、環境構築手順の 5・6（`resources/` の上書きと `vite.config.js` の置き換え）を行っても、すべての画面が開く
- [ ] 新しくクローンしたフォルダで、README の手順どおりにシーディングまで通り、ブラウザで一般ユーザーと管理者がログインできる
- [ ] `sail artisan test` がすべて通る
- [ ] `sail bin pint --test` が通る
- [ ] `sail npm run build` が通る
- [ ] マイグレーションが、[database.md](database.md) のテーブル定義・テーブル仕様書・ER 図と一致している。README の ER 図が database.md と同じである
- [ ] 基本設計書が、ルート・コントローラー・モデル・Blade・FormRequest と一致している
- [ ] 使っていない `use`・ファイル・コメントアウトしたコードが残っていない
- [ ] `composer.json` に増えたパッケージが `laravel/fortify` だけである（D1）
- [ ] `.env` がコミットされていない
- [ ] README に、一般ユーザーと管理者のログイン情報がある
