<?php

return [
    'required' => ':attributeは必須項目です。',
    'email'            => ':attributeは有効なメールアドレス形式で入力してください。',
    'string'           => ':attributeには文字列を指定してください。',
    'current_password' => 'パスワードが正しくありません。',
    'min'              => [
        'string' => ':attributeは:min文字以上で入力してください。',
    ],
    'max'              => [
        'string' => ':attributeは:max文字以下で入力してください。',
    ],
    'confirmed'        => ':attributeが確認用の入力と一致しません。',
    'unique'           => 'この:attributeは既に登録されています。',

    'attributes' => [
        'name'                  => 'ユーザー名',
        'email'                 => 'メールアドレス',
        'password'              => 'パスワード',
        'password_confirmation' => 'パスワード（確認用）',
    ],

];