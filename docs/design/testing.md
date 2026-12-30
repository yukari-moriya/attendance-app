# テスト

[目次に戻る](README.md)

テストケース一覧の ID 1〜15（15 項目・62 件）を、PHPUnit の Feature テストで書く。このほかに、テストケース一覧にないテストとして、押せない打刻（D17）を4件、ほかのユーザーの勤怠の詳細を開けないこと（2件）と修正申請を送れないこと（1件）（D22）を3件、ログインする側で画面を分けること（D22・D24・D26）を5件、出勤・退勤の片方だけが空欄のときの文言（D18）を2件、休憩の重なり（D21）を2件、提供 Blade の送信先からの転送（D16）を2件、エラーのあとも入力した値が残ることを2件、未認証のログインと認証メールの再送（FN011・FN012）を2件、未認証で一般ユーザーの側の画面を開けないこと（D38）を1件、CSV 出力（FN045）を3件、ダミーデータとレポートの予測値が合うことを1件、公開 API の絞り込み・検証・管理者の権限を7件書く。ID 16〜20（応用要件）も、その機能を作る Issue で書く（D11）。テストの一覧は、機能ごとの設計と一緒にこの文書へ足す。

## テストの方針

### 書く時期

- 機能を作る Issue で、その機能のテストを書く（D11）。Issue ごとに `sail artisan test` で全部のテストを回し、前の Issue のテストも通ることを確かめる。
- あとの Issue で作る画面を使うテストは、その画面を作る Issue で書く。

| テスト | 使う画面 | 書く時期 |
|---|---|---|
| ID 6〜8 の、勤怠一覧画面で確かめる3件（`testShowsClockInTimeOnAttendanceList`・`testShowsBreakTimeOnAttendanceList`・`testShowsClockOutTimeOnAttendanceList`） | PG04 | 一般ユーザーの勤怠一覧を作るとき |
| ID 11 の、管理者の画面を使う2件（`testCreatesCorrectionRequest`・`testShowsAllApprovedRequests`） | PG12・PG13 | 管理者の申請一覧・承認を作るとき |
| ログインする側の、申請一覧を使う1件（`testShowsCorrectionRequestListOfLoggedInSide`） | PG12 | 管理者の申請一覧・承認を作るとき |

- 全テストに共通の準備（`tests/TestCase.php` の `setUp()`、`phpunit.xml`）は、最初にテストを書く Issue（認証）で行う。それより前の Issue は、テストがないので回さない。

### 実行環境

- Laravel 10 に入っている PHPUnit 10 を使い、パッケージは追加しない（D1）。画面は、ブラウザを動かさずに、リクエストを送って返ってきた HTML で確かめる。
- `sail artisan test` で実行する。1つのファイルだけなら `sail artisan test --filter=ClockInTest`。
- DB は、Sail の MySQL の `testing` データベースを使う（`phpunit.xml` の `DB_DATABASE=testing`。Sail が MySQL の初回起動時に作る）。開発用の `laravel` データベースには触れない。
- テストごとに `RefreshDatabase` で DB を空にし、要るデータをファクトリーで作る。シーダーは使わない（値がばらつき、期待値を書けないため）。ただし、値が決まっている `AttendanceReportSeeder` は、レポートの予測値と合うことを確かめるために使う（ID 20）。
- `tests/TestCase.php` の `setUp()` で、全テストに共通の準備をする。
  - `withoutVite()`: Vite のビルド結果（`public/build`。Git に入れない）がなくても、画面を返せるようにする。
  - `travelTo()`: 今の日時を止める（次の「今の日時」）。
- `tests/TestCase.php` には、申請一覧のタブを分ける補助メソッドも置く（「確かめ方」）。
- `phpunit.xml` から Unit のテストスイートを消す。Unit テストは書かないので、`tests/Unit/ExampleTest.php` を消すと（D12）フォルダーが空になり、Git に残らない。PHPUnit 10 は、テストスイートのフォルダーがないとエラーで止まる。
- `preventLazyLoading()`（D13）はテストでも有効なので、先読みを忘れるとテストが例外で失敗する。
- 提出の前に、すべてのテストが通ることを確かめる。

### 今の日時

- 全テストで、今の日時を 2026年12月16日(水) 9:00:00 に止める。実行した日によって「今日」「今月」が変わり、期待値がずれないようにするため。月の途中の平日にし、翌月が年をまたぐ（2027年1月）ようにした。
- 打刻の時刻を変えたいテスト（休憩の時間など）は、`travelTo()` で時刻を進めてから送る。
- `travelTo()` で止まるのは、`now()`・`today()` が返す `Illuminate\Support\Carbon` だけで、`CarbonImmutable::now()` は止まらない（Carbon 2 の仕様）。そのため、アプリでは今の日時を `now()`・`today()` で取る（[rules.md](rules.md) の「日付の区切り」）。

### テストデータ

ファクトリーは決まった値にする（[database.md](database.md) の「シーディング」）。

| ファクトリー | 値 |
|---|---|
| `UserFactory` | 名前・メールアドレスは Faker、パスワードは `password`（Laravel の初期状態のまま）、`admin_status` は false。`admin()` で管理者にする |
| `AttendanceRecordFactory` | 今日（2026-12-16）、出勤 09:00:00、退勤 18:00:00、備考 NULL |
| `BreakTimeFactory` | 12:00:00〜13:00:00 |
| `CorrectionRequestFactory` | 出勤 09:00:00、退勤 18:00:00、備考「電車遅延のため」、承認待ち |
| `CorrectionRequestBreakFactory` | 12:00:00〜13:00:00 |

打刻ステータスは、今日の勤怠と休憩をファクトリーで作って用意する（[rules.md](rules.md) の「打刻ステータス」）。

| ステータス | 用意の仕方 |
|---|---|
| 勤務外 | 今日の勤怠を作らない |
| 出勤中 | 今日の勤怠を、退勤なし（`clock_out_at` が NULL）で作る |
| 休憩中 | 出勤中の勤怠に、終わっていない休憩（`ended_at` が NULL）を足す |
| 退勤済 | 今日の勤怠を作る（9:00〜18:00） |

- テストケース一覧の手順のうち、「出勤の処理を行う」「保存処理をする」などの操作は、ルートに送信して行う。「ステータスが出勤中のユーザー」「勤怠情報が登録されたユーザー」などの前提は、ファクトリーで作る。
- 勤怠の修正の送信（ID 11・13）は、正しい入力（出勤 09:00、退勤 18:00、休憩 12:00〜13:00、備考「電車遅延のため」）の一部だけを変えて送る。
- 管理者の画面のテストは、`actingAs($admin, 'admin')` で `admin` ガードにログインする（D7）。ガードを渡さないと `web` でログインしたことになり、管理者の画面は 403 になる。

### 確かめ方

| 確かめること | 書き方 |
|---|---|
| バリデーションメッセージ | `assertSessionHasErrors(['欄の名前' => '文言'])`。どの欄に、どの文言が出るかを両方確かめる。メッセージが画面に出ることは、操作確認表（[screens.md](screens.md)）で確かめる |
| 画面に出る文言・値 | `assertSee()` |
| 一覧の1行 | `assertSeeInOrder()` に、行の日付（日次一覧では名前）と、各欄の値を左から順に渡す |
| ボタンがあるか | ボタンが送る値（`value="clock_in"` など）を、`assertSee()`・`assertDontSee()` の第2引数を `false` にして、HTML のまま探す。「出勤」の文字で探すと、「出勤中」にも当たるため |
| 「前月」「詳細」などを押す | 画面にそのリンク先の URL があることを `assertSee()` で確かめてから、その URL を開く。「詳細」は転送用のルート（D16）を通るので、`followingRedirects()` で転送先まで開く |
| どのタブに出るか | 画面の HTML を、承認済みのタブの中身（`id="content2"`。[screens.md](screens.md) の「提供 Blade の名前との対応」）の位置で前後に分け、前を承認待ちのタブ、後を承認済みのタブとして、`assertStringContainsString()`・`assertStringNotContainsString()` で申請を探す。2つのタブは同じ HTML に入っていて、区切らないとどちらのタブに出たか分からないため。分ける処理は `tests/TestCase.php` の `splitCorrectionRequestTabs()` にまとめ、ID 11・15 で使う。申請は、申請ごとに違う備考（申請理由）にして見分ける |
| DB に保存されたか | `assertDatabaseHas()`・`assertDatabaseMissing()` |

- 送信は、`from()` で送った画面を指定する。検証に失敗したときの戻り先を、画面から送ったときと同じにするため。

### 名前の付け方

- ファイルは、テストケース一覧の ID ごとに1つ作る。管理者の画面のテストは `tests/Feature/Admin/` に置く（コントローラーと同じ分け方）。
- メソッド名は `test` で始め、確かめることを続けてキャメルケースで書く（コーディング規約）。`test` は、PHPUnit がテストを見つけるための決まり。Laravel の雛形のスネークケース（`test_the_application_returns_...`）は使わない。Pint がスネークケースに直さないよう、`pint.json` で設定する（[development.md](development.md) の「PHP のフォーマットと構造」）。

### テストケース一覧の読み替え

テストケース一覧の誤記は、機能要件に合わせて読み替えて書く。回答待ちの想定が変わったら、テストも直す。

| ID | テストケース一覧 | テストで確かめること | 根拠 |
|---|---|---|---|
| 6〜8 | ステータス「勤務中」、「勤務ボタン」 | 「出勤中」、出勤ボタン | D19（FN019・FN020） |
| 9・14 | 「翌月」を押すと「表示月の前月の情報が表示される」（テスト内容） | 翌月の情報が出る（期待挙動のとおり） | D19 |
| 11 | 「出勤時間が不適切な値です」 | 「出勤時間もしくは退勤時間が不適切な値です」 | D18（FN029） |
| 7 | 休憩時刻を勤怠一覧画面で確認する | 勤怠一覧の休憩の合計で確かめる | D20 |

## テスト一覧

日付と時刻は、止めた今の日時（2026年12月16日(水) 9:00）を前提にする。画面の番号は [screens.md](screens.md) のとおり。

### ID 1 認証機能（一般ユーザー）

`tests/Feature/RegisterTest.php`。PG01 から会員登録を送る。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 名前が未入力 | `testShowsErrorWhenNameIsEmpty` | 名前を空にして送る | `name` に「お名前を入力してください」 |
| メールアドレスが未入力 | `testShowsErrorWhenEmailIsEmpty` | メールアドレスを空にして送る | `email` に「メールアドレスを入力してください」 |
| パスワードが8文字未満 | `testShowsErrorWhenPasswordIsTooShort` | パスワードと確認用を7文字にして送る | `password` に「パスワードは8文字以上で入力してください」 |
| パスワードが一致しない | `testShowsErrorWhenPasswordConfirmationDoesNotMatch` | 確認用だけ違う値にして送る | `password_confirmation` に「パスワードと一致しません」 |
| パスワードが未入力 | `testShowsErrorWhenPasswordIsEmpty` | パスワードを空にして送る | `password` に「パスワードを入力してください」 |
| 正しく入力すると保存される | `testRegistersUser` | すべて入力して送る | users に名前とメールアドレスが保存され、`admin_status` が false |

### ID 2 ログイン認証機能（一般ユーザー）

`tests/Feature/LoginTest.php`。一般ユーザーを作り、PG02 からログインを送る。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| メールアドレスが未入力 | `testShowsErrorWhenEmailIsEmpty` | メールアドレスを空にして送る | `email` に「メールアドレスを入力してください」 |
| パスワードが未入力 | `testShowsErrorWhenPasswordIsEmpty` | パスワードを空にして送る | `password` に「パスワードを入力してください」 |
| 登録内容と一致しない | `testShowsErrorWhenCredentialsDoNotMatch` | 登録していないメールアドレスで送る | `email` に「ログイン情報が登録されていません」。ログインしていない（`assertGuest()`） |

### ID 3 ログイン認証機能（管理者）

`tests/Feature/Admin/LoginTest.php`。管理者を作り、PG07 からログインを送る。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| メールアドレスが未入力 | `testShowsErrorWhenEmailIsEmpty` | メールアドレスを空にして送る | `email` に「メールアドレスを入力してください」 |
| パスワードが未入力 | `testShowsErrorWhenPasswordIsEmpty` | パスワードを空にして送る | `password` に「パスワードを入力してください」 |
| 登録内容と一致しない | `testShowsErrorWhenCredentialsDoNotMatch` | 登録していないメールアドレスで送る | `email` に「ログイン情報が登録されていません」。ログインしていない（`assertGuest()`） |

### ID 4 日時取得機能

`tests/Feature/CurrentDateTimeTest.php`。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 現在の日時が UI と同じ形式で出る | `testShowsCurrentDateTime` | 一般ユーザーで PG03 を開く | 「2026年12月16日(水)」と「09:00」が出る（[screens.md](screens.md) の「表示の形式」） |

### ID 5 ステータス確認機能

`tests/Feature/AttendanceStatusTest.php`。それぞれのステータスを用意し、PG03 を開く。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 勤務外 | `testShowsOffDutyStatus` | 勤務外 | 「勤務外」が出る |
| 出勤中 | `testShowsWorkingStatus` | 出勤中 | 「出勤中」が出る |
| 休憩中 | `testShowsOnBreakStatus` | 休憩中 | 「休憩中」が出る |
| 退勤済 | `testShowsClockedOutStatus` | 退勤済 | 「退勤済」が出る |

### ID 6 出勤機能

`tests/Feature/ClockInTest.php`。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 出勤ボタンが正しく機能する | `testClockInChangesStatusToWorking` | 勤務外で PG03 を開き、出勤を送る | 出勤ボタンが出る。送ったあとの PG03 に「出勤中」が出る |
| 出勤は一日一回のみ | `testHidesClockInButtonAfterClockOut` | 退勤済で PG03 を開く | 出勤ボタンが出ない |
| 出勤時刻が勤怠一覧画面で確認できる | `testShowsClockInTimeOnAttendanceList` | 勤務外で出勤を送り、PG04 を開く | 12/16(水) の行の出勤が 09:00 |

### ID 7 休憩機能

`tests/Feature/BreakTest.php`。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 休憩ボタンが正しく機能する | `testStartBreakChangesStatusToOnBreak` | 出勤中で PG03 を開き、休憩入を送る | 休憩入ボタンが出る。送ったあとの PG03 に「休憩中」が出る |
| 休憩は一日に何回でもできる | `testShowsStartBreakButtonAfterBreak` | 出勤中で休憩入・休憩戻を送り、PG03 を開く | 休憩入ボタンが出る |
| 休憩戻ボタンが正しく機能する | `testEndBreakChangesStatusToWorking` | 出勤中で休憩入を送り、PG03 を開いてから休憩戻を送る | 休憩戻ボタンが出る。送ったあとの PG03 に「出勤中」が出る |
| 休憩戻は一日に何回でもできる | `testShowsEndBreakButtonOnSecondBreak` | 出勤中で休憩入・休憩戻・休憩入を送り、PG03 を開く | 休憩戻ボタンが出る |
| 休憩時刻が勤怠一覧画面で確認できる | `testShowsBreakTimeOnAttendanceList` | 出勤中（9:00 に出勤）で、12:00 に休憩入、13:00 に休憩戻を送り、PG04 を開く | 12/16(水) の行の出勤が 09:00、休憩が 1:00（D20） |

### ID 8 退勤機能

`tests/Feature/ClockOutTest.php`。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 退勤ボタンが正しく機能する | `testClockOutChangesStatusToClockedOut` | 出勤中で PG03 を開き、退勤を送る | 退勤ボタンが出る。送ったあとの PG03 に「退勤済」が出る |
| 退勤時刻が勤怠一覧画面で確認できる | `testShowsClockOutTimeOnAttendanceList` | 勤務外で、9:00 に出勤、18:00 に退勤を送り、PG04 を開く | 12/16(水) の行が、出勤 09:00、退勤 18:00、休憩 0:00、合計 9:00（D33） |

### ID 9 勤怠一覧情報取得機能（一般ユーザー）

`tests/Feature/AttendanceListTest.php`。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 自分の勤怠情報が全て出る | `testShowsAllOwnAttendanceRecords` | 自分の 12/1・12/2 の勤怠（休憩 12:00〜13:00）と、ほかのユーザーの 12/3 の勤怠（10:00〜19:00）を作り、PG04 を開く | 12/01(火)・12/02(水) の行が、09:00・18:00・1:00・8:00。ほかのユーザーの 10:00・19:00 は出ない |
| 現在の月が出る | `testShowsCurrentMonth` | PG04 を開く | 「2026/12」が出る |
| 「前月」で前月が出る | `testShowsPreviousMonth` | 11/16 の勤怠を作り、PG04 の「前月」のリンク先を開く | `?date=2026-11` のリンクがある。開くと「2026/11」が出て、11/16(月) の行の出勤が 09:00 |
| 「翌月」で翌月が出る | `testShowsNextMonth` | PG04 の「翌月」のリンク先を開く | `?date=2027-01` のリンクがある。開くと「2027/01」が出て、01/01(金)〜01/31(日) の行がある（D19） |
| 「詳細」で勤怠詳細に移る | `testOpensAttendanceDetailFromDetailLink` | 12/16 の勤怠を作り、PG04 の「詳細」のリンク先を開く | `/attendance/{勤怠の ID}` のリンクがある。開くと PG05 に移り、「12月16日」が出る |

### ID 10 勤怠詳細情報取得機能（一般ユーザー）

`tests/Feature/AttendanceDetailTest.php`。12/16 の勤怠（9:00〜18:00、休憩 12:00〜13:00）を作り、PG05 を開く。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 名前がログインユーザー | `testShowsUserName` | — | ログインユーザーの名前が出る |
| 日付が選んだ日 | `testShowsSelectedDate` | — | 「2026年」「12月16日」が出る |
| 出勤・退勤が打刻と一致 | `testShowsClockInAndClockOutTimes` | — | 出勤・退勤の欄が 09:00・18:00 |
| 休憩が打刻と一致 | `testShowsBreakTimes` | — | 休憩の欄が 12:00・13:00 |

### ID 11 勤怠詳細情報修正機能（一般ユーザー）

`tests/Feature/CorrectionRequestTest.php`。一般ユーザーの 12/16 の勤怠（9:00〜18:00、休憩 12:00〜13:00）を作り、PG05 から修正申請を送る。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 出勤が退勤より後 | `testShowsErrorWhenClockInIsAfterClockOut` | 出勤を 19:00 にして送る | `new_clock_out` に「出勤時間もしくは退勤時間が不適切な値です」（D18） |
| 休憩開始が退勤より後 | `testShowsErrorWhenBreakStartIsAfterClockOut` | 休憩を 19:00〜19:30 にして送る | `new_break_in.0` に「休憩時間が不適切な値です」 |
| 休憩終了が退勤より後 | `testShowsErrorWhenBreakEndIsAfterClockOut` | 休憩を 17:00〜19:00 にして送る | `new_break_out.0` に「休憩時間もしくは退勤時間が不適切な値です」 |
| 備考が未入力 | `testShowsErrorWhenCommentIsEmpty` | 備考を空にして送る | `comment` に「備考を記入してください」 |
| 修正申請が実行される | `testCreatesCorrectionRequest` | 出勤を 10:00 にして送り、管理者で PG13 と PG12 を開く | 承認待ちの申請ができる。PG13 に 10:00 と備考が、PG12 に名前と備考が出る |
| 承認待ちに自分の申請が全て出る | `testShowsAllOwnPendingRequests` | 12/15 と 12/16 の勤怠に違う備考で申請を送り、ほかのユーザーの承認待ちの申請も作って、PG06 を開く | 承認待ちのタブに自分の2件が出て、承認済みのタブには出ない。ほかのユーザーの申請は出ない |
| 承認済みに承認された申請が全て出る | `testShowsAllApprovedRequests` | 12/15 と 12/16 の勤怠に違う備考で申請を送り、管理者で2件とも承認を送ってから、PG06 を開く | 承認済みのタブに2件が出て、承認待ちのタブには出ない |
| 「詳細」で勤怠詳細に移る | `testOpensAttendanceDetailFromRequestList` | 申請を送り、PG06 の「詳細」のリンク先を開く | `/application/{申請の ID}` のリンクがある。開くとその勤怠の PG05 に移り、「承認待ちのため修正できません」が出る（D14） |

### ID 12 勤怠一覧情報取得機能（管理者）

`tests/Feature/Admin/AttendanceListTest.php`。管理者でログインする。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| その日の全ユーザーの勤怠が正確に出る | `testShowsAllUsersAttendanceOfTheDay` | 一般ユーザー A（9:00〜18:00、休憩 12:00〜13:00）、一般ユーザー B（10:00〜19:00、休憩なし）、管理者（9:00〜18:00、休憩なし）の順にユーザーを作って今日の勤怠を作り、今日の勤怠がない一般ユーザー C も作って、PG08 を開く | A の行が 09:00・18:00・1:00・8:00、B の行が 10:00・19:00・0:00・9:00、管理者の行が 09:00・18:00・0:00・9:00 で、この順に出る（D25）。C は出ない（D23） |
| 現在の日付が出る | `testShowsToday` | PG08 を開く | 「2026年12月16日の勤怠」と「2026/12/16」が出る |
| 「前日」で前日が出る | `testShowsPreviousDay` | 一般ユーザーの 12/15 の勤怠を作り、PG08 の「前日」のリンク先を開く | `?date=2026-12-15` のリンクがある。開くと「2026/12/15」が出て、その勤怠の行がある |
| 「翌日」で翌日が出る | `testShowsNextDay` | 一般ユーザーの 12/17 の勤怠を作り、PG08 の「翌日」のリンク先を開く | `?date=2026-12-17` のリンクがある。開くと「2026/12/17」が出て、その勤怠の行がある |

### ID 13 勤怠詳細情報取得・修正機能（管理者）

`tests/Feature/Admin/AttendanceDetailTest.php`。管理者でログインする。一般ユーザーの 12/16 の勤怠（9:00〜18:00、休憩 12:00〜13:00）を作り、PG09 を開く・PG09 から直接修正を送る。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 選んだ勤怠が出る | `testShowsSelectedAttendanceRecord` | PG09 を開く | 名前、「2026年」「12月16日」、09:00・18:00、12:00・13:00 が出る |
| 出勤が退勤より後 | `testShowsErrorWhenClockInIsAfterClockOut` | 出勤を 19:00 にして送る | `new_clock_out` に「出勤時間もしくは退勤時間が不適切な値です」 |
| 休憩開始が退勤より後 | `testShowsErrorWhenBreakStartIsAfterClockOut` | 休憩を 19:00〜19:30 にして送る | `new_break_in.0` に「休憩時間が不適切な値です」 |
| 休憩終了が退勤より後 | `testShowsErrorWhenBreakEndIsAfterClockOut` | 休憩を 17:00〜19:00 にして送る | `new_break_out.0` に「休憩時間もしくは退勤時間が不適切な値です」 |
| 備考が未入力 | `testShowsErrorWhenCommentIsEmpty` | 備考を空にして送る | `comment` に「備考を記入してください」 |

### ID 14 ユーザー情報取得機能（管理者）

`tests/Feature/Admin/StaffTest.php`。管理者でログインする。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 全一般ユーザーの氏名とメールアドレスが出る | `testShowsAllStaffNamesAndEmails` | 一般ユーザーを2人作り、PG10 を開く | 2人と、ログインしている管理者の名前とメールアドレスが、ユーザー ID の順に出る（D25） |
| ユーザーの勤怠情報が正しく出る | `testShowsStaffAttendanceRecords` | 一般ユーザーの 12/1・12/2 の勤怠（休憩 12:00〜13:00）と、ほかの一般ユーザーの 12/3 の勤怠（10:00〜19:00）を作り、PG11 を開く | 12/01(火)・12/02(水) の行が、09:00・18:00・1:00・8:00。ほかのユーザーの 10:00・19:00 は出ない |
| 「前月」で前月が出る | `testShowsPreviousMonth` | 一般ユーザーの 11/16 の勤怠を作り、PG11 の「前月」のリンク先を開く | `?date=2026-11` のリンクがある。開くと「2026/11」が出て、11/16(月) の行の出勤が 09:00 |
| 「翌月」で翌月が出る | `testShowsNextMonth` | PG11 の「翌月」のリンク先を開く | `?date=2027-01` のリンクがある。開くと「2027/01」が出て、01/01(金)〜01/31(日) の行がある（D19） |
| 「詳細」で勤怠詳細に移る | `testOpensAttendanceDetailFromDetailLink` | 一般ユーザーの 12/16 の勤怠を作り、PG11 の「詳細」のリンク先を開く | `/attendance/{勤怠の ID}` のリンクがある。開くと PG09 に移り、名前と「12月16日」が出る |

### ID 15 勤怠情報修正機能（管理者）

`tests/Feature/Admin/CorrectionApprovalTest.php`。管理者でログインする。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 承認待ちの申請が全て出る | `testShowsAllPendingRequests` | 一般ユーザーと、ログインしている管理者のそれぞれに、承認済みの申請（12/15 の勤怠）と承認待ちの申請（12/16 の勤怠）を、違う備考で作り、PG12 を開く | 承認待ちのタブに2人の承認待ちの申請が出て、承認済みの申請は出ない（D25） |
| 承認済みの申請が全て出る | `testShowsAllApprovedRequests` | 上と同じ申請を作り、PG12 を開く | 承認済みのタブに2人の承認済みの申請が出て、承認待ちの申請は出ない（D25） |
| 申請の内容が正しく出る | `testShowsCorrectionRequestDetail` | 12/16 の勤怠（9:00〜18:00、休憩 12:00〜13:00）に、申請（10:00〜19:00、休憩 13:00〜14:00）を作り、PG13 を開く | 名前、「12月16日」、10:00・19:00、13:00・14:00、備考が出る |
| 承認が正しく行われる | `testApprovesCorrectionRequest` | 上と同じ申請を作り、PG13 から承認を送る | 申請が承認済みになる。勤怠が 10:00〜19:00、休憩が 13:00〜14:00、備考が申請の備考に変わり、もとの休憩（12:00〜13:00）は消える |

### ID 16 メール認証機能（応用）

`tests/Feature/EmailVerificationTest.php`。メールは `Notification::fake()` で、送らずに確かめる。最後の3件は、テストケース一覧にないテスト。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 登録すると認証メールが送られる | `testSendsVerificationEmailOnRegister` | PG01 から会員登録を送る | 登録したユーザーに `VerifyEmail` が送られる |
| 「認証はこちらから」で認証サイトへ移る | `testShowsLinkToVerificationSite` | 未認証のユーザーでメール認証誘導画面を開く | リンク先が `http://localhost:8025`（Mailpit） |
| 認証を終えると勤怠登録画面へ移る | `testRedirectsToStampAfterVerification` | 未認証のユーザーで、署名付きの認証のリンクを開く | 認証済みになり、`/attendance` へ移る |
| 未認証でログインすると誘導画面へ移る（FN011） | `testRedirectsUnverifiedUserToNoticeOnLogin` | 未認証のユーザーで PG02 からログインし、転送先まで開く | メール認証誘導画面が出る |
| 認証メールを再送できる（FN012） | `testResendsVerificationEmail` | 未認証のユーザーで再送を送る | `VerifyEmail` が送られ、「認証メールを再送しました」が出る |
| 未認証では一般ユーザーの側の画面を開けない（D38） | `testRedirectsUnverifiedUserFromUserScreens` | 未認証のユーザーで、PG04・PG06・転送用のルート（`/attendance/{id}`）を開く | どれも `/email/verify` へ移る |

- ID 1 の `testRegistersUser` は、会員登録のあとの移動先を `/email/verify` にする（FN011 で移動先が変わるため）。

### ID 17 公開 API 読み取り系（応用）

`tests/Feature/Api/V1/AttendanceRecordReadTest.php`。ログインせずに送る。※はテストケース一覧にないテスト。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 一覧を取得できる | `testListsAttendanceRecords` | 勤怠と休憩を2件作り、一覧を開く | 200。`data` が日付の新しい順に2件で、値が [api.md](api.md) の形。`breaks`・`applications` はない。`meta` に `current_page`・`last_page`・`per_page`（20）・`total` がある |
| 詳細を取得できる | `testShowsAttendanceRecord` | 勤怠・休憩・修正申請を作り、詳細を開く | 200。`data` にユーザー（`id`・`name` だけ）・休憩・修正申請がある |
| ない ID は 404 | `testReturnsNotFoundForMissingRecord` | `/99999` を開く | 404 と `{"error": "勤怠情報が見つかりませんでした。"}` |
| ※ 絞り込みとページ | `testFiltersAndPaginates` | ユーザーと月の違う勤怠を作り、`user_id`・`date`・`month`・`per_page`・`page` を付けて開く | 条件に合う勤怠だけが、指定した件数で返る |
| ※ 正しくない絞り込み | `testRejectsInvalidFilters` | `month=2026-13`、`per_page=101` を送る | 422 と日本語のメッセージ |

### ID 18 公開 API 書き込み系（応用）

`tests/Feature/Api/V1/AttendanceRecordWriteTest.php`。`Sanctum::actingAs($user, ['*'])` で認証する。※はテストケース一覧にないテスト。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 登録できる | `testCreatesAttendanceRecord` | 正しい値を送る | 201。認証したユーザーの勤怠として保存される |
| 必須が欠けると 422 | `testRejectsMissingRequiredFields` | 空で送る | 422。`date` に「勤怠日は必須です。」、`clock_in` に「出勤時刻は必須です。」 |
| 更新できる | `testUpdatesAttendanceRecord` | 自分の勤怠と、ない ID に PUT を送る | 200 で値が変わる。ない ID は 404 |
| 削除できる | `testDeletesAttendanceRecord` | 自分の勤怠と、ない ID に DELETE を送る | 204 で、勤怠・休憩・修正申請が消える。ない ID は 404 |
| ※ 形式・重複・前後・長さの文言 | `testShowsValidationMessages` | 形式の違う日付・出勤・退勤、同じ日付、出勤より前の退勤、256文字の備考を、それぞれ送る | 422 と、それぞれの FN060 の文言 |
| ※ 送った項目だけ更新する | `testUpdatesOnlySentFields` | `comment` だけを PATCH で送る | 200。ほかの値は変わらない |
| ※ 今の値と前後が逆になる更新 | `testRejectsClockInAfterCurrentClockOut` | 9:00〜18:00 の勤怠に、`clock_in` 19:00:00 だけを送る | 422。`clock_out` に「退勤時刻は出勤時刻より後の時刻を指定してください。」。値は変わらない |
| ※ 休憩がはみ出す更新 | `testRejectsTimesOutsideExistingBreaks` | 休憩 12:00〜13:00 の勤怠に、`clock_out` 12:30:00 だけを送る | 422。`clock_out` に「休憩時間もしくは退勤時間が不適切な値です」 |

### ID 19 Sanctum 認証（応用）

`tests/Feature/Api/V1/SanctumAuthenticationTest.php`。※はテストケース一覧にないテスト。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 未認証の書き込みは 401 | `testRejectsUnauthenticatedWrites` | 認証せずに POST・PUT・DELETE を送る。`Accept` ヘッダーは付けない | どれも 401 と `{"message": "Unauthenticated."}` |
| 自分の勤怠を更新・削除できる | `testAllowsOwnerToUpdateAndDelete` | 自分の勤怠に PUT・DELETE を送る | 200・204 |
| ほかの人の勤怠は 403 | `testForbidsUpdatingAndDeletingOthersRecords` | ほかの人の勤怠に PUT・DELETE を送る | どちらも 403 と `{"error": "この操作を実行する権限がありません。"}` |
| ※ 管理者はほかの人の勤怠を更新・削除できる | `testAllowsAdminToUpdateAndDeleteOthersRecords` | 管理者で、ほかの人の勤怠に PUT・DELETE を送る | 200・204（FN067） |

### ID 20 マイ勤怠レポート機能（応用）

`tests/Feature/AttendanceReportTest.php`。値は、Blade に渡した変数（`assertViewHas()`）で確かめる。最後の1件は、テストケース一覧にないテスト。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| ゲストは開けない | `testRedirectsGuestToLogin` | ログインせずに `/attendance/report` を開く | `/login` へ移る |
| 統計が正しく計算される | `testCalculatesReport` | 次の表の勤怠（休憩 12:00〜13:00）を作り、PG14 を開く | `summary` は 2758・360・551 分。`monthlyTrend` は 2026-07〜2026-12 の6行で、11月が 480・0、12月が 2278・360、ほかは0。`anomalies` は遅刻2、早退1、長時間労働1 |
| 勤怠がなくても開ける | `testShowsZerosWithoutAttendanceRecords` | 勤怠のないユーザーで PG14 を開く | 200 が返る。`monthlyTrend` は6行で、値はすべて0 |
| ダミーデータが予測値と合う | `testSeededDataMatchesExpectedReport` | 今の日時を、未来の日付が一番多くなる月初（2026年12月1日）にして、`UserSeeder` と `AttendanceReportSeeder` を実行し、user1 で PG14 を開く | 744時間・10時間・8時間5分、遅刻2、早退1、長時間労働1。user1 の今日の勤怠はない |

`testCalculatesReport` の勤怠:

| 日 | 出勤〜退勤 | 確かめること |
|---|---|---|
| 6/30 | 9:00〜18:00 | 範囲の外なので、数えない |
| 11/16 | 9:00〜18:00 | 前の月の行に入る |
| 12/1 | 9:00:40〜18:00 | 秒を切り捨て、遅刻にしない |
| 12/2 | 9:01〜17:59 | 遅刻と早退に数え、残業を差し引かない |
| 12/3 | 8:00〜21:00 | 残業4時間、長時間労働 |
| 12/4 | 9:00〜20:00 | 残業2時間。ちょうど10時間は長時間労働にしない |
| 12/16 | 9:30〜（退勤なし。休憩もなし） | 遅刻だけに数え、労働時間と平均の日数に入れない |

### CSV 出力（FN045。応用）

`tests/Feature/Admin/StaffAttendanceExportTest.php`。テストケース一覧にないテスト。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 選んだ月の勤怠が CSV で出る | `testExportsMonthlyAttendanceRecords` | 一般ユーザーの 11/16・12/1 の勤怠（休憩 12:00〜13:00）と、ほかの一般ユーザーの 11/17 の勤怠（10:00〜19:00）を作り、管理者で `year_month=2026-11` を送る | ファイル名が `attendance_{ユーザーID}_2026-11.csv`。先頭が BOM で、見出し、11/16(月) の行（09:00・18:00・1:00・8:00）、勤怠のない日の空の行がある。11/17 の行は空で、12/01 の行はない |
| 正しくない月では出さない | `testRejectsInvalidMonth` | 管理者で、PG11 から `year_month=2026-13` を送る | PG11 に戻り、`year_month` のエラーになる |
| 一般ユーザーは出せない | `testForbidsUserFromExporting` | 一般ユーザーでログインして送る | 403 になる（D22） |

### 打刻の拒否（D17）

`tests/Feature/StampRejectionTest.php`。テストケース一覧にないテスト。一般ユーザーでそれぞれのステータスを用意し、PG03 から今のステータスで押せない打刻を送る。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 勤務外で押せない打刻 | `testRejectsStampsWhenOffDuty` | 勤務外で、退勤・休憩入・休憩戻を送る | どれも PG03 へ戻り、勤怠と休憩が変わらない |
| 出勤中で押せない打刻 | `testRejectsStampsWhenWorking` | 出勤中で、出勤・休憩戻を送る | どれも PG03 へ戻り、勤怠と休憩が変わらない |
| 休憩中で押せない打刻 | `testRejectsStampsWhenOnBreak` | 休憩中で、出勤・退勤・休憩入を送る | どれも PG03 へ戻り、勤怠と休憩が変わらない |
| 退勤済で押せない打刻 | `testRejectsStampsWhenClockedOut` | 退勤済で、出勤・退勤・休憩入・休憩戻を送る | どれも PG03 へ戻り、勤怠と休憩が変わらない |

### 勤怠詳細の権限（D22）

`tests/Feature/AttendanceDetailTest.php`（ID 10 と同じファイル）。テストケース一覧にないテスト。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| ほかのユーザーの勤怠詳細は開けない | `testForbidsOpeningOtherUsersAttendanceDetail` | 一般ユーザー A でログインし、一般ユーザー B の 12/16 の勤怠の PG05 を開く | 403 になる |
| 一般ユーザーの側の管理者も、ほかのユーザーの勤怠詳細は開けない | `testForbidsAdminOnUserSideOpeningOtherUsersAttendanceDetail` | 管理者で `web` にログインし、一般ユーザーの 12/16 の勤怠の PG05 を開く | 403 になる（D22・D24） |

### 修正申請の権限（D22）

`tests/Feature/CorrectionRequestTest.php`（ID 11 と同じファイル）。テストケース一覧にないテスト。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| ほかのユーザーの勤怠には修正申請を送れない | `testForbidsRequestingCorrectionOfOtherUsersAttendanceRecord` | 一般ユーザー A でログインし、一般ユーザー B の 12/16 の勤怠に、不正な入力（備考が空）で PG05 から修正申請を送る | 403 になる。correction_requests に何も保存されない |

### 出勤・退勤の片方だけが空欄のとき（D18）

`tests/Feature/CorrectionRequestTest.php`（ID 11 と同じファイル）。テストケース一覧にないテスト。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 出勤だけが空欄 | `testShowsErrorWhenOnlyClockInIsEmpty` | 出勤を空にして送る | `new_clock_in` に「出勤時間が不適切な値です」。`new_clock_out` にはエラーがない |
| 退勤だけが空欄 | `testShowsErrorWhenOnlyClockOutIsEmpty` | 退勤を空にして送る | `new_clock_out` に「退勤時間が不適切な値です」。`new_clock_in` にはエラーがない |

### 休憩の重なり（D21）

`tests/Feature/CorrectionRequestTest.php`（ID 11 と同じファイル）。テストケース一覧にないテスト。検証は管理者の直接修正と共通なので、一般ユーザーの側だけで確かめる。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 休憩どうしが重なる | `testShowsErrorWhenBreaksOverlap` | 休憩を 14:00〜14:10、12:00〜15:00、12:30〜12:45 の順で送る | `new_break_in.0` と `new_break_in.2` に「休憩時間が不適切な値です」。`new_break_in.1` にはエラーがない |
| 休憩が続いている | `testAllowsBackToBackBreaks` | 休憩を 12:00〜13:00、13:00〜13:15 の順で送る | エラーがなく、承認待ちの申請が保存される |

### 提供 Blade の送信先からの転送（D16）

`tests/Feature/AttendanceDetailRedirectTest.php`。テストケース一覧にないテスト。一般ユーザーの 12/16 の勤怠を作り、提供 Blade のフォームの送信先（`/attendance/{勤怠の ID}`）へ POST で送る。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 一般ユーザーの側では PG05 へ転送する | `testRedirectsToUserDetailOnUserSide` | `web` でログインして送る | PG05 のパスへ 307 で転送する |
| 管理者の側では PG09 へ転送する | `testRedirectsToAdminDetailOnAdminSide` | `admin` でログインして送る | PG09 のパスへ 307 で転送する |

### エラーのあとの入力した値

テストケース一覧にないテスト。12/16 の勤怠（9:00〜18:00、休憩 12:00〜13:00）を作る。

| テスト内容 | ファイル・メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| PG05 で入力した値が残る | `CorrectionRequestTest.php` の `testKeepsInputAfterError` | 出勤を 10:00、休憩を 12:00〜13:00 と空の1行、備考を空にして送り、PG05 に戻る | 出勤の欄が 10:00。休憩の行は、送った1行と空の1行だけで、増えていない |
| PG09 で入力した値が残る | `Admin/AttendanceDetailTest.php` の `testKeepsInputAfterError` | 上と同じ値を送り、PG09 に戻る | 上と同じ |

### ログインする側（D22・D24・D26）

`tests/Feature/AuthenticationGuardTest.php`。テストケース一覧にないテスト。管理者を作って使う。

| テスト内容 | メソッド | 準備・操作 | 確かめること |
|---|---|---|---|
| 管理者は一般ユーザーのログイン画面からログインできる | `testAdminLogsInFromUserLogin` | PG02 から管理者でログインを送る | PG03 に移る。`web` でログインしていて（`assertAuthenticatedAs($admin, 'web')`）、`admin` ではログインしていない（D24） |
| 一般ユーザーの側から管理者の画面は開けない | `testForbidsAdminScreensOnUserSide` | `web` でログインし、PG08 を開く | 403 になる（D22） |
| 管理者の側から一般ユーザーの画面は開けない | `testForbidsUserScreensOnAdminSide` | `admin` でログインし、PG03 を開く | 403 になる（D22） |
| ログインしたまま、もう一方のログイン画面は開けない | `testRedirectsLoginScreenToLoggedInSide` | `web` でログインして PG07 を開く。`admin` でログインして PG02 を開く | それぞれ PG03、PG08 へ移る（D26） |
| 申請一覧は、ログインしている側の画面になる | `testShowsCorrectionRequestListOfLoggedInSide` | 管理者と一般ユーザーに、違う備考で申請を1件ずつ作る。`web` と `admin` のそれぞれでログインして、申請一覧を開く | `web` では管理者の申請だけが出る（PG06）。`admin` では両方の申請が出る（PG12） |
