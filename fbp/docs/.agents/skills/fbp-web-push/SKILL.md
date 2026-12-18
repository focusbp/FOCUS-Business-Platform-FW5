---
name: fbp-web-push
description: Add Web Push notification opt-in, PWA metadata, queued delivery and subscription lifecycle to FBP management screens and public pages. Use for browser notifications, not LINE or in-app popups.
---

# FBP Webプッシュ通知とPWA

## 導入

- 対象の配布版に `Controller_class::web_push()` と `lib_ext/webpush/vendor/autoload.php` があるか確認する。通知には HTTPS、PHP 8.2 以上、curl、openssl、mbstring が必要。標準PNG生成には GD を使う。
- システム設定の「Webプッシュ通知」内で通知とPWAを個別に保存する。起動ページとPNG画像はアプリ相対パス。アイコン未指定時は標準画像になる。既存Service Workerと同一スコープでは自動置換しない。
- 設定と購読、キューは環境固有。通知初回有効化で「外部連携キー」にVAPID鍵が作られる。鍵を表示・再生成しない。URL変更・鍵紛失時は運用者に確認する。
- [fbp-cron](../fbp-cron/SKILL.md) で配信担当の `web_push::run` を定期実行に登録する。既存登録との重複に注意する。1回最大50件。通常送信は次の実行時に処理する。テスト送信のみ自身の登録端末に対してその場で配信を試みる。

## 登録

管理ユーザーには Smarty で `{web_push_button management=true}` を配置する。公開ページでは本人確認後にアプリ側で次の処理を行い、`{web_push_button}` を配置する。PWA情報もこのコンポーネントから出力される。

```php
$ctl->web_push()->bind('employee', (string)$verifiedEmployeeId);
```

- 本人IDはサーバーが確定する。フォームのIDを直接渡さない。種別 user は管理ユーザー専用。同じ購読先を別人へ自動移管しない。
- セッション終了・本人切替時は `unbind()` を呼ぶ。端末登録の解除は別操作。共用端末は本人が通知を停止してから切り替える。紛失時は管理画面から対象端末を解除し、退職時は `unregister_all('employee', $id)` を呼ぶ。
- iPhoneはホーム画面から起動してユーザー操作で通知を許可する。通知を拒否した場合は端末側の設定変更が必要。

管理者の `revoke` は指定端末の購読を解除し、`unregister_all` は対象者の全端末を解除する。どちらも対象者の既存公開セッションの通知操作を無効にする（全解除は登録0件でも有効）。他端末の有効購読は個別解除では維持する。本人の通知停止・配信先の期限切れはこの失効の対象外。旧版の公開セッションも再bindが必要。
- アプリの本人記憶は別管理。紛失対応では本人記憶をサーバー側で失効させ、`unregister_all` と組み合わせる。本人確認に使うDBと web_push の binding_versions、subscriptions を事前に開き、同じFFM排他中に最新状態を確認してから bind／解除する。古いCookieやセッションIDだけで再bindしない。通知登録は標準受付を使う。

## 配信と検証

```php
$push = $ctl->web_push();
$count = $push->send_many('employee', $recipientIds, [
    'title' => '受講のお願い',
    'body' => '今月の安全教育をご確認ください。',
    'url' => $ctl->get_APP_URL('public_pages', 'education'),
    'key' => 'education-reminder-' . date('Y-m'),
    'ttl' => 86400,
]);
```

- 単独は `send($type, $id, $message)`、予約は `schedule()` に同じ引数でメッセージへ `send_at` を追加。日時はアプリのタイムゾーンの日時文字列またはUNIX秒。有効期間 ttl は秒。戻り値は新規にキュー登録された端末数。
- 登録時点の有効端末が対象。未受講などの変わる条件は業務側の定期実行で判定してから登録する。同じ key は履歴の残る間、端末ごとに重複を抑止する。意図的な再送には異なる key を使う。
- 遷移先でも本人確認・閲覧権限を検証する。画面ロック中に見られる本文へ機密情報を書かない。配信受付、クリック、受講完了を区別する。
- Web Pushはブラウザーの配信サービスへ暗号化して送る。実送信は許可された検証端末に限定する。通知許可、受付状態、端末受信、解除を別々に記録する。履歴は完了後30日を過ぎると通常の配信処理で削除される。
- 実装は `lib/FbpWebPush.php` と `lib/WebPushTransport.php`。一時障害は最大4回試行、404・410は購読解除、処理中断で結果不明なら自動再送しない。配信処理はDBを閉じるので業務の排他処理内から直接呼ばない。
