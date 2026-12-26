# CLAUDE.md

coachtech 勤怠管理アプリ（Laravel 10、PHP 8.2、MySQL 8.4、Laravel Sail、Laravel Fortify）。

## 進め方

- 返答は日本語で書く。
- ファイルを書く・変える前に、中身か差分を見せて承認をもらう。コミットは承認のあとにする。
- push・PR の作成・マージは、ユーザーに言われたときだけ行う。PR は、本文を見せて承認をもらってから作る。
- Issue に着手するときは `start-issue` スキル、PR を出すときとマージのあとは `open-pr` スキルの手順で進める。
- 操作確認表（`docs/design/screens.md`）を動かして確かめるときは、`uat` スキルの手順で進める。
- Blade・CSS を変えた Issue は、最後のコミットのあとに、Playwright で画面を撮って見る（`uat` スキルの「見た目」）。
- Issue では、まず進め方の案だけを見せる。案の承認のあとは、コミットごとに「内容を見せる → 指示をもらう → 書く → 指示をもらう → コミットする」を、1つずつ止まりながら進める。承認1回で複数のコミットを作らない。
- Pint・ビルド・テストは、コミットごとには回さず、最後のコミットのあとにまとめて回す。
- `git push` の前には、フック（`.claude/settings.json`）が Pint とテストを回す。止められたら、通るまで直す。直したら、コミットする前に、どこを直したかを伝える。直しは新しいコミットにする。テストの期待値を変えて通すことはせず、設計と違うことが要るときは、直さずに相談する。
- 設計書（`docs/`）、`CLAUDE.md`、`.claude/` の変更は、main に直接コミットする。実装は Issue ごとにブランチを作り、PR にする（`docs/design/development.md` の「Git の運用」）。
- 実装は設計書のとおりに行う。設計と違うことが必要になったら、実装する前に相談する。決まったら設計書を先に直して、main にコミットする。
- 設計書に書かれていないことは、推奨を先頭に置いて質問する。設計書に答えがあることは聞かない。
- 仕様にないことを自分で決めたときは、仕様から出てくることと分けて、自分の判断だと伝える。
- 仕様の不明点は、README の「回答待ちの想定」に、仕様で分からないことと想定を書く。クライアントへの質問は、ユーザーがこの表をもとに書く。回答が来たら、その行を「決定事項」に移す。
- パッケージは追加しない（追加したのは Fortify だけ。D1）。日本語化も、`lang/` にファイルを手で置く。
- Figma は Claude からは開けない。画面の見た目を確かめたいときは、ユーザーにスクリーンショットをもらう。

## 設計書の索引

設計書は `docs/design/` にある。最初に `README.md` を読む（概要、モジュール構成、決定事項、回答待ちの想定）。仕様の原本と食い違うときは原本に従うが、決定事項は設計書を優先する。

| やること | 読む設計書 |
|---|---|
| Issue に着手する | Issue の「参照」、README の決定事項と回答待ちの想定、`database.md`・`screens.md` の「提供 Blade の名前との対応」、`development.md` の「コーディング規約」 |
| マイグレーション・モデル・ファクトリー・シーダー | `database.md`、`rules.md` |
| ルート・コントローラー・ミドルウェア・Policy | `screens.md`（ルーティング、認証と権限、画面ごとの処理） |
| 打刻・時間の計算・一覧・修正申請・承認 | `rules.md` |
| FormRequest・言語ファイル | `validation.md` |
| Blade・CSS | `screens.md`（Blade に渡す変数、表示の形式、提供 Blade の名前との対応）。提供 Blade・CSS は変更しない（D14） |
| テスト | `testing.md` |
| 公開 API | `api.md`、`validation.md` の「公開 API」 |
| 環境構築・コーディング規約・コミット・PR・提出 | `development.md` |
| ブラウザでの確認 | `screens.md` の操作確認表 |

## よく使うコマンド

`sail` は `./vendor/bin/sail` のエイリアス（`development.md` の「開発環境」）。

| コマンド | 使うとき |
|---|---|
| `sail up -d` | コンテナを起動する |
| `sail artisan migrate:fresh --seed` | DB を作り直し、ダミーデータを入れる |
| `sail artisan test` | テストを実行する |
| `sail bin pint` | PHP を整形する（確かめるだけなら `--test`） |
| `sail npm run dev` | 開発中に CSS を配信する |
| `sail npm run build` | CSS をビルドする |

## 間違えやすいこと

- 提供 Blade・CSS（`resources/`）は変更しない（D14）。環境構築手順では `resources/` と `vite.config.js` が上書きされるので、変えると動かなくなる（D37）。値の渡し方は、コントローラーとモデルを提供 Blade に合わせる。
- DB のカラム、モデル、メソッドの名前は、コーディング規約に合わせる（`clock_in_at` など。`admin_status` だけは仕様のまま）。提供 Blade が使う名前（`clock_in`、`$application` など）には、`database.md`・`screens.md` の「提供 Blade の名前との対応」のとおりに変換する（D15）。
- 今の日時は `now()`・`today()` で取る。`CarbonImmutable::now()` は、テストで日時を止められない（`rules.md` の「日付の区切り」）。
- テスト（テストケース一覧の ID 1〜15）は、その機能を作る Issue で書く。あとの Issue で作る画面を使うテストは、その画面を作る Issue で書く（D11、`testing.md` の「書く時期」）。
- テストケース一覧の誤記は、`testing.md` の「テストケース一覧の読み替え」のとおりに読む。
- 応用要件（★）は、基本要件をすべて作ってから着手する（D2）。advanced ブランチは、`resources/` を上書きして取り込む（`development.md` の「応用要件に着手するとき」）。
