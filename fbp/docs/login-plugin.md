# ログインプラグイン

2026-12-05: 標準版・FOCUS2・Waaの開発環境で検証後、利用者の指示によりframework f65f667を通常配布先へ、FOCUS2 r1171を共有17環境、Waa r151を1環境へ本番反映。コードのみ配布し、独自user/fmt・実ユーザー情報・鍵・DB定義・メール書式の配布前後一致を確認。

## 配置と契約

アプリ固有のフォーム認証は `classes/app/_login_plugin/LoginProcess.php` に置く。このファイルで `AppLoginProcess` を定義し、`fbp/interface/LoginProcessInterface.php` の次の契約を実装する。

```php
interface LoginProcessInterface {
    public function authenticate(Controller $ctl, string $loginId, string $password): ?array;
    public function backend(): LoginBackend;
}
```

共通 `LoginController::check` がID・パスワードの型、空欄、長さを検査して呼び出す。`authenticate` は照会・パスワード検証・必要な既存形式の更新を行い、成功時はユーザー配列、認証失敗時はnullを返す。DB/DSP/設定の障害は例外のまま伝える。session・Cookie作成、画面表示、redirectは共通Controllerが担当する。認証方式・ユーザーID・権限をPOSTから受け取って成功扱いにしない。

`DefaultLoginProcess` を継承すれば標準のstatus=0照会・パスワード照合・旧平文からハッシュへの更新を利用できる。`backend()` は既存のservice/config/repositoryへ接続する `LoginBackend` を返す。アプリはこれを継承し、クラス名と固有条件だけを指定する。FOCUS2はtype=2、remember-meのuser_id照合、初回変更中のMaster委譲拒否などを保持。Waaは認証用DSP・IP制限・status=1・管理者例外・remember-me不使用・言語選択を保持する。

プラグインの選択はサーバー上の固定ファイルだけで行う。標準loginは未配置なら共通処理を使う。専用loginの薄い入口が明示したプラグインは必須とし、欠落時は拒否する。存在するファイルの実装不正も拒否する。別ファイルで定義済みの同名クラスを誤採用しない。リクエストでファイルやクラスを選択しない。

## 共通化した範囲

- `LoginController`: パスキーUIの準備、フォーム認証・失敗応答、最新ユーザーとidentityの確認、ログイン完了、Cookie/remember-me、登録案内、OAuth復帰、ログアウト、管理委譲の受信画面、登録再開。
- `login::login_ok` の既存呼出し契約は維持。パスキー・管理委譲・標準ワンタイムコードも共通の完了処理を呼ぶ。管理委譲/ワンタイムコードは既存のサーバー内grantが必要で、最長30分・remember-meなし。
- FOCUS2の初期Master作成と標準版の初期設定ウィザードはそれぞれのlogin入口に残す。Waaへ標準ウィザードを公開しない。

## 維持する境界

- アプリの `user.php` と `user/fmt/user.fmt` は変更しない。DBアクセスは従来の `db('user', 'user')` を使い、アプリ側userクラスと定義が優先される。独自項目を標準fmtへ移行しない。
- パスキー関連クラス、専用repository、セッションガード、業務DSPは現在の配置を維持する。共通backendは既存クラスへ接続する。
- FOCUS2/Waaの `login.php` は共通 `LoginController` を継承する薄い入口として残す。これは既存テンプレート・ロゴ・短期券fmtの解決先と、Controllerによる専用セッション検証の選択を保つため。login.phpを削除する場合は、この選択処理を別途変更・検証する必要がある。
- 標準ワンタイムコードの独自認証・guard拒否条件は変更しない。プラグイン導入によって自動対応にはしない。
- 参加FFMを既存repositoryで先に開き、完了直前にユーザー・identityを再確認する。DSPの呼出し元channelを内部login生成で変更しない。

## 検証

専用検証アプリの `tests/passkey/login-plugin.php` は3種類の実Controller/FFMを隔離データで実行し、フォーム成功・配列入力/長大入力/誤認証・停止ユーザー拒否・プラグイン不正/欠落拒否・独自項目とfmt保持を確認する。既存の各アプリ `security.php` / `admin-session.php` / `tests/managed-login/security.php` で署名・全種別/status・パスワード停止・失効セッション・短期grant/期限を確認。標準ワンタイムコード26項目、共通52・FOCUS2 40・Waa 39項目の管理委譲も成功。

`tests/passkey/direct-login-browser.cjs` で共通・FOCUS2・Waaの署名付きブラウザーログイン、失敗と再試行、CSRF/Origin拒否を確認。検証では実利用者のデータ、鍵、メールを操作しない。

本番では全18環境のuser 626件・identity 423件・鍵394件のファイル内容とuserクラス/fmtが配布前後で一致。公開34入口のフォーム・誤認証・パスキー開始/キャンセル/再試行・不正CSRF拒否・再発行画面への遷移を確認。FOCUS2系16環境で実ID/Passwordログイン、既存鍵がある13環境で配布前からのセッション継続・新規ログイン後のユーザー一覧一致を確認。未登録3環境は配布前と同じ登録案内で停止した。harvestは台帳の認証情報が一致せず実ログイン未実施。Waaは更新前から認証後にloginへ戻る状態があり、実ログイン完了は未確認。実利用者の鍵による本番署名認証、鍵の追加/削除、メール送信は実施していない。

2026-12-17開発変更（本番未反映）: 共通LoginControllerはremember認証を受け付けず、永続Cookieを発行しない。backendのremember関連プロパティは旧プラグインの互換メタデータであり認証に使用しない。共通セッションの期限はシステム設定management_session_minutes（0・未設定は480分）による。
