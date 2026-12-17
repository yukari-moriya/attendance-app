<?php

return [
    'after' => ':attributeは:dateより後の時刻を入力してください',
    'date_format' => ':attributeは:formatの形式で入力してください',
    'email' => ':attributeはメール形式で入力してください',
    'in' => '選択された:attributeは正しくありません',
    'max' => [
        'string' => ':attributeは:max文字以内で入力してください',
    ],
    'min' => [
        'string' => ':attributeは:min文字以上で入力してください',
    ],
    'required' => ':attributeを入力してください',
    'required_with' => ':valuesを入力するときは、:attributeも入力してください',
    'same' => ':attributeと:otherが一致しません',
    'string' => ':attributeは文字列で入力してください',
    'unique' => 'この:attributeは既に登録されています',

    'attributes' => [
        'name' => 'お名前',
        'email' => 'メールアドレス',
        'password' => 'パスワード',
        'password_confirmation' => '確認用パスワード',
        'action' => '打刻の種類',
        'clock_in_at' => '出勤時間',
        'clock_out_at' => '退勤時間',
        'breaks.*.started_at' => '休憩開始時間',
        'breaks.*.ended_at' => '休憩終了時間',
        'comment' => '備考',
    ],
];
