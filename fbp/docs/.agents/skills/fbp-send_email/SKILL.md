---
name: fbp-send_email
description: Configure email_format templates and implement prepared-format email sending flows.
---

# fbp-send_email

受信（POP／IMAP・処理済み確定・削除）は [fbp-receive-mail](../fbp-receive-mail/SKILL.md) を使う。

## trigger conditions
- テンプレートメール送信を実装する
- `email_format` の追加・編集や置換検証が必要
- `send_mail_prepared_format` を扱う

## workflow
1. `email_format` を作成または更新。
2. 置換キーを検証。
3. 送信処理から `send_mail_prepared_format` を呼び出す。
4. テストサーバーでは実送信せず、メールログで件名・本文・宛先を確認。

## Cc・Bcc

送信4メソッドの最終引数 `$options` で `cc` と `bcc` を指定する。各値はメールアドレス文字列またはその配列。複数の場合は配列を使う。未指定なら省略する。

```php
$ctl->send_mail_prepared_format($to, 'reservation', null, '', null, [
    'cc' => 'office@example.com',
    'bcc' => ['archive@example.com', 'audit@example.com'],
    'sensitive' => true,
    'throw_on_error' => true,
]);
$ctl->send_mail_text($to, $subject, $body, null, true, ['cc' => $office]);
```

- `send_mail`、`send_mail_text`、`send_mail_string` は `$throw_on_error` の次に `$options` を渡す。
- `$to` は文字列ならTo、配列なら従来通り全件Bcc。Ccは他の受信者にも見える。非公開の宛先はBccだけに指定する。
- コピー指定時は全宛先を検証し、不正なアドレスは送信前に `InvalidArgumentException` とする。前後の空白を除き、大文字小文字を区別せずTo、Bcc、Ccの優先順で重複を除く。
- 非公開テストログには従来の `to` と `recipient_type` に加え、実際のコピー先を `cc` と `bcc` の配列で記録する。

## attachments
- 添付ファイルは従来どおり保存パス文字列で指定できる。この場合、メール上の添付名は保存ファイル名（例: `upload_file_17`）になる。
- メール上の添付ファイル名を指定したい場合は、添付指定を `["path" => "<saved_path>", "name" => "<download_name>"]` にする。複数添付ではこの配列を並べる。
- 添付名指定のコード例は必要時に [references/prepared-attachments.md](references/prepared-attachments.md) を読む。
- `path` は `classes/data/upload/` 配下の保存パスを指定する。絶対パスやURLは渡さない。

## constraints
- `$ctl->testserver()` が真の場合、`send_mail`・`send_mail_text`・`send_mail_string`・`send_mail_prepared_format` はSMTPへ接続せず、展開済みのメール内容をJSONに保存する。送信を許可する例外オプションはない。通常の戻り値nullを維持し、送信後のアプリ処理は続く。テンプレートの検証・展開は通常どおり行う。
- SMTP設定の「メールログディレクトリ（テストサーバー用）」は `smtp_test_mail_log_dir`。絶対パスで指定、未設定は `classes/log/mail_log`。本番判定時はこの値を使用せず、通常の送信を行う。環境別settingのため通常のアプリrelease対象データに含めない。
- 1通1JSON、UTC日時と乱数のファイル名。status=suppressed_testserver、sent=false、from/to、BCC区分、subject/body、添付メタデータ、sensitive、呼出クラスを記録。SMTP認証情報と添付本体は保存しない。sensitiveの本文もローカルの非公開ログには保存するが、従来どおりブラウザーのconsoleには表示しない。
- ログはディレクトリ0700・ファイル0600で作成し、HTTPアクセスを禁止する。原則としてWeb公開領域外を指定する。AIによる検証用に読む場合も本文中の個人情報・確認コードを回答やリポジトリへ転記しない。保存失敗は例外にし、SMTP送信へ切り替えない。
- 設定画面のテストメール操作もテストサーバーではログ保存だけ行い、未送信と表示する。PHPのmail()やアプリ独自SMTPなどControllerを通らない処理はこの制御の対象外。
- 本文や件名で日付/日時/年月を PHP 直書きする場合は `$ctl->create_ValueFormatter()` を使う。HTML helper の代替としては使わない。
