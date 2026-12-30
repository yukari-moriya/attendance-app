# 入力チェック

[目次に戻る](README.md)

入力の検証は FormRequest で行う（機能要件の「使用技術：formrequest」）。エラーメッセージは機能要件の文言のとおりにし、機能要件にないものは D18・D21 のとおりにする。

## FormRequest の一覧

| FormRequest | 使う送信 | 使い方 |
|---|---|---|
| `RegisterRequest` | PG01 会員登録 | Fortify の `CreateNewUser` で、`app(RegisterRequest::class)` で取り出す。取り出すときに、FormRequest の検証が走る（D5）。ユーザーは、`validated()` の値で作る |
| `LoginRequest` | PG02・PG07 ログイン | Fortify の `LoginRequest` を継承する。`FortifyServiceProvider` で Fortify の `LoginRequest` と差し替える（D5） |
| `StampRequest` | PG03 打刻 | `StampController@store` の引数で受け取る |
| `AttendanceDetailRequest` | PG05 修正申請、PG09 直接修正 | 2つの送信で同じ検証を使う（FN029 と FN039 は同じ内容）。コントローラーの引数で受け取る |
| `StaffAttendanceExportRequest` | PG11 CSV 出力（応用） | `Admin\StaffAttendanceController@exportMonthly` の引数で受け取る |
| `Api\V1\IndexAttendanceRecordRequest`、`StoreAttendanceRecordRequest`、`UpdateAttendanceRecordRequest` | 公開 API の一覧・登録・更新（応用） | `Api\V1\AttendanceRecordController` の引数で受け取る（FN065） |

- 仕様で決まっている文言は、各 FormRequest の `messages()` に書く。
- `authorize()` は `true` を返す。役割はミドルウェアで、本人の勤怠かどうかは `AttendanceRecordPolicy` で確かめる（[screens.md](screens.md) の「認証と権限」）。

## 会員登録（RegisterRequest）

| 項目 | フォームの名前 | ルール | エラーメッセージ |
|---|---|---|---|
| お名前 | `name` | `required`、`string`、`max:255` | お名前を入力してください<br>お名前は255文字以内で入力してください |
| メールアドレス | `email` | `required`、`string`、`email`、`max:255`、`unique:users,email` | メールアドレスを入力してください<br>メールアドレスはメール形式で入力してください<br>メールアドレスは255文字以内で入力してください<br>このメールアドレスは既に登録されています |
| パスワード | `password` | `required`、`string`、`min:8` | パスワードを入力してください<br>パスワードは8文字以上で入力してください |
| 確認用パスワード | `password_confirmation` | `required_with:password`、`same:password` | パスワードと一致しません |

- FN003 の文言（未入力、メール形式、8文字以上、一致しない）は、そのまま使う。
- 255文字の上限と、登録済みのメールアドレスは、FN003 に文言がない。DB のカラムの長さと、`users.email` の UNIQUE に合わせて足し、文言は FN003 の書き方にそろえる。
- 一致しないときのメッセージは、確認用パスワードの欄に出す（FN003「確認用パスワードの入力規則違反の場合」）。そのため、パスワード側の `confirmed` ではなく、確認用パスワード側の `same:password` で確かめる。確認用パスワードが空のときも出るように、`required_with:password` を付ける。

## ログイン（LoginRequest）

PG02 と PG07 で同じ検証を使う（FN009 と FN016 は同じ内容）。

| 項目 | フォームの名前 | ルール | エラーメッセージ |
|---|---|---|---|
| メールアドレス | `email` | `required`、`string` | メールアドレスを入力してください |
| パスワード | `password` | `required`、`string` | パスワードを入力してください |

- メールアドレスかパスワードが合わないときと、管理者のログイン画面に一般ユーザーがログインしようとしたとき（D22）は、「ログイン情報が登録されていません」をメールアドレスの欄に出す。Fortify が出す文言なので、`lang/ja/auth.php` の `failed` に書く。
- メール形式は確かめない。FN009 に形式のメッセージがないため。形式が違うメールアドレスは、合わないメールアドレスとして「ログイン情報が登録されていません」になる。

## 打刻（StampRequest）

| 項目 | フォームの名前 | ルール |
|---|---|---|
| 打刻の種類 | `action` | `required`、`in:` 今のステータスで押せる打刻 |

| 今のステータス | 押せる打刻 |
|---|---|
| 勤務外 | `clock_in` |
| 出勤中 | `clock_out`、`break_in` |
| 休憩中 | `break_out` |
| 退勤済 | なし |

- 押せない打刻は、何も記録せずに打刻画面へ戻す。打刻画面にはエラーを出す場所がないので、メッセージは書かない（D17）。

## 勤怠の修正（AttendanceDetailRequest）

| 項目 | フォームの名前 | ルール | エラーメッセージ |
|---|---|---|---|
| 出勤 | `new_clock_in` | `required`、`date_format:H:i` | 出勤時間が不適切な値です |
| 退勤 | `new_clock_out` | `required`、`date_format:H:i` | 退勤時間が不適切な値です |
| 休憩（開始） | `new_break_in.*` | `required_with:new_break_out.*`、`date_format:H:i` | 休憩時間が不適切な値です |
| 休憩（終了） | `new_break_out.*` | `required_with:new_break_in.*`、`date_format:H:i`、`after:new_break_in.*` | 休憩時間が不適切な値です |
| 備考 | `comment` | `required`、`string`、`max:255` | 備考を記入してください<br>備考は255文字以内で入力してください |

出勤と退勤の前後を比べる検証と、出勤・退勤と休憩を比べる検証は、`withValidator()` の `after()` で行う。上の表のルールで、比べる時刻にエラーがないときだけ確かめる。

| 確かめること | エラーを付ける欄 | エラーメッセージ | 根拠 |
|---|---|---|---|
| 出勤が退勤より後（同じ時刻を含む） | `new_clock_out` | 出勤時間もしくは退勤時間が不適切な値です | FN029-1・FN039-1 |
| 休憩開始が出勤より前、または退勤より後 | `new_break_in.*` | 休憩時間が不適切な値です | FN029-2・FN039-2 |
| 休憩終了が退勤より後 | `new_break_out.*` | 休憩時間もしくは退勤時間が不適切な値です | FN029-3・FN039-3 |
| 休憩どうしが重なる（開始の順に並べて、前の休憩の終了より前に始まる） | 後の休憩の `new_break_in.*` | 休憩時間が不適切な値です | D21 |

- 出勤・退勤の文言は、おかしい欄に合わせて変える（D18）。前後が逆のときは FN029・FN039 のとおりにし、テストケース一覧 ID11 の「出勤時間が不適切な値です」は FN029 に読み替える。
- 出勤と退勤の前後は、`after:new_clock_in` のルールでは比べない。出勤の形式が違うだけで、退勤にも前後のエラーが付くため。
- 時刻は `HH:MM`（`09:00`）で受け取る。休憩の形式違いと、開始・終了の片方だけの入力は「休憩時間が不適切な値です」にする（D21）。
- 開始・終了とも空欄の休憩の行は、検証の前に `prepareForValidation()` で取り除く（FN026・D29）。取り除くときに行の番号を詰めない。エラーを、送った行と同じ行に出すため。
- 検証を通った値は、`AttendanceDetailRequest` のメソッドで、カラムの名前にして返す。`attendanceAttributes()` は `clock_in_at`・`clock_out_at`・`comment` を、`breakRows()` は `started_at`・`ended_at` の組の配列を返す（D15）。
- 備考の255文字の上限は、FN029・FN039 に文言がない。DB のカラムの長さに合わせて足す。

## CSV 出力（StaffAttendanceExportRequest）

| 項目 | フォームの名前 | ルール |
|---|---|---|
| ユーザー | `user_id` | `required`、`integer`、`exists:users,id` |
| 年月 | `year_month` | `required`、`date_format:Y-m` |

- どちらも画面の隠し項目なので、ボタンから送る限りエラーにならない。値を書き換えて送ったときは、CSV を返さずに PG11 へ戻す。提供 Blade にはメッセージを出す場所がないので、文言は決めない。
- 月の形式が正しくないとき、月次一覧のように今月に置き換えることはしない。違う月のファイルを、気づかずに渡してしまうため。

## 公開 API（応用）

失敗したときは 422 と JSON を返す（[api.md](api.md) の「エラー」）。

**登録・更新**（`StoreAttendanceRecordRequest`・`UpdateAttendanceRecordRequest`。文言は FN060）

| 項目 | ルール | エラーメッセージ |
|---|---|---|
| `date` | `required` | 勤怠日は必須です。 |
| | `date_format:Y-m-d` | 勤怠日は YYYY-MM-DD 形式で指定してください。 |
| | `unique`（ユーザー × `worked_on`） | この日付の勤怠は既に登録されています。 |
| `clock_in` | `required` | 出勤時刻は必須です。 |
| | `date_format:H:i:s` | 出勤時刻は HH:MM:SS 形式で指定してください。 |
| `clock_out` | `nullable`、`date_format:H:i:s` | 退勤時刻は HH:MM:SS 形式で指定してください。 |
| | 出勤より後 | 退勤時刻は出勤時刻より後の時刻を指定してください。 |
| `comment` | `nullable`、`string`、`max:255` | 備考は 255 文字以内で入力してください。 |

- 更新では、`date`・`clock_in` に `sometimes` を付け、送られた項目だけを検証する（FN061）。重複の確認は、更新する勤怠を除き、その勤怠のユーザーの中で行う。管理者がほかの人の勤怠を更新するときも、正しく確かめられるようにするため。
- 出勤と退勤の前後は、形式のエラーがないときだけ確かめ、エラーは `clock_out` に付ける。更新で片方だけが送られたときは、もう片方は今の値を使う。出勤だけが送られたときの動きは仕様に書かれていないが、前後が逆の勤怠を保存すると、画面の合計が正しく出なくなるので、同じように断る（こちらで決めた）。
- 更新では、今ある休憩が、更新したあとの出勤から退勤までに収まるかも確かめる（こちらで決めた）。収まらないと、勤務時間がマイナスになり得るため。文言は画面と同じにする。

| 確かめること | エラーを付ける項目 | エラーメッセージ |
|---|---|---|
| 休憩開始が出勤より前 | `clock_in` | 休憩時間が不適切な値です |
| 休憩の開始か終了が退勤より後 | `clock_out` | 休憩時間もしくは退勤時間が不適切な値です |

- 検証を通った値は、FormRequest のメソッドで、カラムの名前（`worked_on`・`clock_in_at`・`clock_out_at`・`comment`）にして返す（D15）。

**一覧**（`IndexAttendanceRecordRequest`。どれも `nullable`）。仕様に文言がないので、FN060 の書き方にそろえる。

| 項目 | ルール | エラーメッセージ |
|---|---|---|
| `user_id` | `integer` | ユーザー ID は整数で指定してください。 |
| `date` | `date_format:Y-m-d` | 日付は YYYY-MM-DD 形式で指定してください。 |
| `month` | `date_format:Y-m` | 月は YYYY-MM 形式で指定してください。 |
| `page` | `integer`、`min:1` | ページ番号は 1 以上の整数で指定してください。 |
| `per_page` | `integer`、`min:1`、`max:100` | 1ページあたりの件数は 1 から 100 までの整数で指定してください。 |

- いないユーザーの `user_id` は、エラーにせず、0件の一覧を返す。

## エラー時の動作

- 検証に失敗したら、送った画面に戻り、エラーメッセージと、入力した値を出す。
- 提供 Blade の勤怠詳細（PG05・PG09）は、入力した値（`old()`）を使わず、渡された値をそのまま出す。Blade は変更できない（D14）ので、コントローラーで、渡す値を入力した値に置き換える（トレイト `RestoresDetailInput`）。
  - 休憩の行は、送った行をそのまま渡す。ただし、末尾の空の行は除く。提供 Blade が、いつも空の1行を足すため。途中の空の行は残す。行の番号がずれると、エラーが別の行に出るため。
  - 承認待ちの申請があるとき（読み取り専用）は、置き換えない。
- 出勤・退勤の行には、出勤と退勤のエラーメッセージを両方出す（提供 Blade のとおり。D18）。
- 休憩の各行には、開始と終了のエラーメッセージを両方出す（提供 Blade のとおり）。両方の欄にエラーがあると、同じ文言が2つ並ぶことがある。
- 打刻と承認の送信が通らなかったときは、メッセージを出さない（D17）。
- 403（権限がない）、404（ない）、419（画面を開いたままセッションが切れた）は、Laravel の標準のエラー画面を出す。文言は `lang/ja.json` で日本語にする。

## 日本語化

外部の翻訳パッケージは使わず、`lang/ja/` にメッセージファイルを手で置く（環境構築手順・開発プロセス）。

| ファイル | 中身 |
|---|---|
| `lang/ja/auth.php` | `failed`: ログイン情報が登録されていません<br>`throttle`: ログインの試行回数が多すぎます。:seconds 秒後にもう一度お試しください。 |
| `lang/ja/validation.php` | この文書で使うルール（`required`、`string`、`email`、`max`、`min`、`unique`、`same`、`required_with`、`date_format`、`after`、`in`）の、日本語の標準メッセージと、項目名（`attributes`）。`messages()` に書いていないルールで使われる |
| `lang/ja.json` | Laravel の標準のエラー画面と、Policy で断られたときの文言（`Forbidden`・`This action is unauthorized.`: この操作を実行する権限がありません。、`Not Found`: ページが見つかりません。、`Page Expired`: ページの有効期限が切れました。もう一度お試しください。）。権限の文言は、応用の FN067 とそろえる |

- `config/app.php` の `locale` を `ja` にする（README の「モジュール構成」）。
- メール認証（FN011・FN012）のメールは、Laravel の標準の通知（`VerifyEmail`）を使い、件名・本文・署名を `FortifyServiceProvider` の `VerifyEmail::toMailUsing()` で日本語にする。`lang/ja.json` の訳だけでは、標準のテンプレートが署名のあいさつの後ろに付ける半角の「,」が残るため。テンプレートに入っている定型文とエラー画面の文言は、`lang/ja.json` に足す。再送のメッセージ（認証メールを再送しました）は、`EmailVerificationNotificationSentResponse` に書く。

| 使うところ | 日本語 | 書くところ |
|---|---|---|
| メールの件名・ボタン | メールアドレスの認証 | `toMailUsing()` |
| メールの本文 | こんにちは。<br>下のボタンを押して、メールアドレスの認証を完了してください。<br>お心当たりがない場合は、このメールを破棄してください。 | `toMailUsing()` |
| メールの署名 | アプリ名（`config('app.name')`）だけを出す | `toMailUsing()` |
| メールの末尾の定型文（ボタンが押せないときの案内、著作権表示） | 同じ意味の日本語 | `lang/ja.json` |
| リンクの期限切れ・改ざん（403。`Invalid signature.`） | リンクが正しくないか、有効期限が切れています。認証メールを再送してください。 | `lang/ja.json` |
| 送りすぎ（429。`Too Many Requests`） | 操作の回数が多すぎます。しばらくしてからもう一度お試しください。 | `lang/ja.json` |

- 公開 API の文言は、上の「公開 API」のとおり FormRequest に書く。エラーが2つ以上あるとき、Laravel が `message` に付ける `(and :count more error)`・`(and :count more errors)` は、`lang/ja.json` で「（ほか :count 件のエラー）」にする。
