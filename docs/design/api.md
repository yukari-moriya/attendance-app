# 公開 API

[目次に戻る](README.md)

外部のアプリケーションが勤怠データを取得・操作するための JSON API（応用要件。FN057〜FN068、API 仕様書 AP01〜AP06）。検証のルールと文言は [validation.md](validation.md)、テストは [testing.md](testing.md) に書く。

## エンドポイント

パスは `/api/v1/attendance-records`。コントローラーは `App\Http\Controllers\Api\V1\AttendanceRecordController`（FN063）。

| メソッド | パスの続き | アクション | 認証・認可 | 成功したとき | ルート名 |
|---|---|---|---|---|---|
| GET | — | `index` | 不要 | 200 | `api.v1.attendance-records.index` |
| GET | `/{attendanceRecord}` | `show` | 不要 | 200 | `api.v1.attendance-records.show` |
| POST | — | `store` | `auth:sanctum` | 201 | `api.v1.attendance-records.store` |
| PUT・PATCH | `/{attendanceRecord}` | `update` | `auth:sanctum`、本人か管理者 | 200 | `api.v1.attendance-records.update` |
| DELETE | `/{attendanceRecord}` | `destroy` | `auth:sanctum`、本人か管理者 | 204（本文なし） | `api.v1.attendance-records.destroy` |

- ルートは `routes/api.php` に書く。書き込み系の3つは、`Route::middleware('auth:sanctum')->group()` で囲む。
- ID の部分には `whereNumber()` を付ける（[screens.md](screens.md) の「ルーティング」と同じ）。
- 回数制限は、Laravel の標準（1分に60回）のまま。

## アクションごとの処理

| アクション | 処理 |
|---|---|
| `index` | `IndexAttendanceRecordRequest` で検証する。`user`・`breaks` を先に読み、`user_id`・`date`・`month` で絞り込み、日付の新しい順（同じ日付は ID の大きい順）に、`per_page` 件ずつ返す。ページのリンクには、絞り込みの条件を引き継ぐ |
| `show` | `user`・`breaks`・`correctionRequests.attendanceRecord` を読んで返す。申請の対象日（`new_date`）は、申請の勤怠から読むため |
| `store` | `StoreAttendanceRecordRequest` で検証し、認証したユーザーの勤怠として作る。`user`・`breaks` を読んで返す |
| `update` | `UpdateAttendanceRecordRequest` で検証し、`$this->authorize('update', $attendanceRecord)` で確かめてから、送られた項目だけを書き換える。`user`・`breaks` を読んで返す |
| `destroy` | `$this->authorize('delete', $attendanceRecord)` で確かめてから消す。休憩と修正申請は、外部キーの `ON DELETE CASCADE` で一緒に消える |

- 休憩は、登録・更新の対象にしない（仕様の項目にない）。
- 承認待ちの申請がある勤怠も更新できる。申請は承認待ちのまま残る（管理者の直接修正と同じ。D30）。

## 返す項目

一覧と詳細で、同じ `AttendanceRecordResource` を使う（FN064）。

| 項目 | 元の値 | 形 | 一覧 | 詳細 | 登録・更新 |
|---|---|---|---|---|---|
| `id` | `id` | 1 | ○ | ○ | ○ |
| `user_id` | `user_id` | 1 | ○ | ○ | ○ |
| `user_name` | ユーザーの `name` | 山田 太郎 | ○ | ○ | ○ |
| `user` | `UserResource`（`id`・`name`） | | ○ | ○ | ○ |
| `date` | `worked_on` | 2026-05-01 | ○ | ○ | ○ |
| `clock_in` | `clock_in_at` | 09:00:00 | ○ | ○ | ○ |
| `clock_out` | `clock_out_at` | 18:00:00。退勤していなければ `null` | ○ | ○ | ○ |
| `total_time` | `total_time` | 08:00。退勤していなければ `null` | ○ | ○ | ○ |
| `total_break_time` | `total_break_time` | 01:00。画面で空にするときは `null` | ○ | ○ | ○ |
| `comment` | `comment` | なければ `null` | ○ | ○ | ○ |
| `breaks` | `AttendanceBreakResource`（`id`、`break_in`、`break_out`） | 12:00:00 | — | ○ | ○ |
| `applications` | `ApplicationResource`（次の表） | | — | ○ | — |

`ApplicationResource`（項目は確認事項 C4 の想定）:

| 項目 | 形 |
|---|---|
| `id` | 1 |
| `approval_status` | 承認待ち、承認済み |
| `new_date` | 2026-05-01 |
| `new_clock_in`、`new_clock_out` | 09:00:00 |
| `comment` | 電車遅延のため |
| `application_date` | 2026-05-02 |

- 名前は API 仕様書のとおりにし、DB のカラムの名前とは Resource と FormRequest で変換する（D15）。
- 時間は、API 仕様書の例に合わせて時を2桁にする（画面は `8:00`）。計算は画面と同じ（[rules.md](rules.md) の「時間の計算」）。
- `user`・`breaks`・`applications` は、`whenLoaded()` で、関連を読んだときだけ返す。
- 一覧では `breaks` を返さない（C3）。休憩の合計を計算するために `breaks` を読むので、`whenLoaded()` だけでは出てしまう。Resource で、一覧のルートのときは除く。
- 一覧には、Laravel のページネーションが `links` と `meta`（`current_page`、`last_page`、`per_page`、`total` など）を付ける（FN058）。

## エラー

| 状態 | いつ | 本文 |
|---|---|---|
| 401 | 認証していない、トークンが正しくない | `{"message": "Unauthenticated."}`（FN066） |
| 403 | 本人でも管理者でもない | `{"error": "この操作を実行する権限がありません。"}`（FN067） |
| 404 | ID の勤怠がない | `{"error": "勤怠情報が見つかりませんでした。"}`（FN059） |
| 422 | 検証に失敗した | `{"message": "…", "errors": {"date": ["勤怠日は必須です。"]}}`（FN060） |

- `app/Exceptions/Handler.php` で、パスが `api/*` のときだけ、この形にする（FN068）。画面の 403・404 は、今のエラー画面のまま（[validation.md](validation.md) の「エラー時の動作」）。
- `shouldReturnJson()` を上書きし、`api/*` ではいつも JSON を返す。標準のままだと、`Accept: application/json` のないリクエストが未認証のとき、ログイン画面へ転送されるため。
- Laravel は、`ModelNotFoundException` を `NotFoundHttpException` に、`AuthorizationException` を `AccessDeniedHttpException` に包んでから `renderable()` に渡す。そのため、包まれた元の例外（`getPrevious()`）を見て判定する。

## 認証と認可

- Sanctum のトークンを、`Authorization: Bearer <トークン>` で受け取る（AP06）。Sanctum のパッケージ、`HasApiTokens`、`personal_access_tokens` テーブルは、Laravel 10 の初期状態で入っているので、足さない。
- トークンを発行する API は、仕様にないので作らない。手で確かめるときは、`tinker` で作る。

```bash
sail artisan tinker --execute="echo App\Models\User::find(1)->createToken('check')->plainTextToken;"
```

- `AttendanceRecordPolicy` に `update`・`delete`（どちらも本人）と、管理者を通す `before()` を足す（FN067）。`before()` で通すのは `update`・`delete` だけにする（D39）。
- API 仕様書のエンドポイント一覧には、更新・削除が「本人のみ」とあるが、AP04〜AP06 と FN067 に合わせて「本人または管理者」とする。
