---
name: fbp-passkey
description: Implement and maintain FBP administrator passkeys, inspect passkey registration counts and rates by server, handle password-login opt-out, API-issued one-time browser sessions for AI checks, and confirmed CLI-only emergency recovery.
---

# fbp-passkey

FBP管理ユーザーのパスキー認証・パスワード認証停止・全紛失時の復旧を扱う。サービス側の独立会員認証とは区別する。環境固有の接続・同期・リリースは対象環境の手順を使う。

## パスキーの登録状況を調べる

- 「パスキーの登録状況を調べて」「sv007のパスキー登録率」などの依頼では、ローカル環境の `~/scripts/passkey_status.sh sv007` を実行する。複数サーバーは `~/scripts/passkey_status.sh sv005 sv007`。対象指定がない場合は会話の現在の対象を使い、対象が不明ならサーバー名だけ確認する。他環境では同等の参照専用手順を使う。
- app別のアカウント数・登録数・登録率と最後の集計行を報告する。必要なら `--json` で結果を取得する。過去の数字を現在値として使わない。
- アカウント数は有効user（status=0、全type）、登録数は現在のuser_handleと一致する有効鍵を全RPで1件以上持つ人数。複数鍵は1人、アプリ間は別アカウントとして扱う。率は人数÷有効アカウント数で、集計行も合計件数から算出する。特定ホストでのログイン可否とは区別する。
- 参照のみで認証状態は変更しない。取得失敗は0件と解釈せず、成功分集計と未確認アプリを明示する。順次取得時点の参考値である。ローカル運用の詳細はscriptsの `docs/passkey-status.md` を参照する。

## 実装の位置とデータ

- フォームログインの共通化には `LoginProcessInterface` と `LoginController` を利用する。アプリ固有の認証は `_login_plugin/LoginProcess.php`、既存パスキーservice/repositoryとの接続は `LoginBackend` の派生クラスへ置く。独自user/fmt・パスキー・DSP・セッションガードを保持し、専用login.phpは薄い継承入口として残す。プラグイン化だけで独自認証を標準ワンタイムコード対応へ変更しない。契約と検証状況は [ログインプラグイン](../../../login-plugin.md) を参照。2026-12-05に標準版・FOCUS2・Waaの開発環境で検証し、同日通常配布先とFOCUS2共有17環境・Waaへ本番反映。全18環境のuser/fmt・既存認証状態保持、公開34入口、FOCUS2系16環境の実ID/Passwordと13環境の既存セッションを確認。個別の未確認事項は仕様と各アプリ履歴を参照。

- 共通実装はframeworkの `app/passkey`、`app/login`、`app/password_reset`。対象のクラス優先解決・配置・配布状況を確認し、他環境での検証履歴だけで対象環境への配置済みとは扱わない。
- 共通認証のパスキーは常時有効で、有効／無効フラグを持たない。旧設定のenabledも利用可否には使わない。RP設定はアプリの `classes/app/passkey/config.php`。環境の登録済みドメインから新規作成・ドメイン追加の工程で自動生成する。共通配置の `config.example.php` を参考にし、共通版利用時はアプリ側に `passkey.php` を置かない。認証付き `release_api::passkey_config` で設定だけを保存・GET読戻しできる。独自login/passkeyのアプリでは保存を拒否する。環境側の配布元にも設定を保持し、次回app配布で消えないようにする。更新時は既存RPホスト・信頼TLS peerを保持し、任意のHost／転送ヘッダーを設定元にしない。設定が未作成なら許可ドメインの自動配置を修復し、リクエストから許可を推測しない。
- 管理セッションのepoch照合は標準loginが選ばれるアプリにだけ適用する。独自login/user/password_resetを持つアプリの認証条件を共通版へ置換しない。
- 管理セッション確認は管理入口と保護DB/DSPの認証境界で実行し、画面権限判定 `authorize_management_access` から分離する。DSP内ではDBを読まない。検証結果は同一Controller・同一user_id/epoch・ログイン継続中に限り再利用し、未検証を許可しない。adminの認証保証とデータ固有の権限制限は区別する。
- 既存userの固定形式は変更しない。`passkey/identity` はuser_idと1対1で、user_handle、epoch、password_login_disabledを保持する。`passkey/user_passkey` はuserと1対多で、RP IDごとの資格情報を保持する。
- user_handleはユーザー再作成時の旧鍵流用を防ぎ、epochはセッション・remember-meの失効に使う。両方を認証時に最新値と照合する。
- ドメインごとにRP IDとoriginを検証する。パスキーは登録先RPの範囲で使い、パスワード認証停止はユーザー単位で全RPに適用する。
- 共通ログインで許可ホスト未登録の場合は、ログイン状態・Cookie作成前に専用の設定エラーを捕捉し、ログイン画面へホスト名付きの案内を表示する。不正なホスト値は表示しない。設定の自動許可や認証の迂回は行わない。2026-12-01に専用テスト環境で検証し、通常配布先へ本番反映。配布成功と配布元PHP一致を確認、本番で未登録ホストのログイン操作は未実施。
- 複数DBの判定・更新は [fbp-db](../fbp-db/SKILL.md) に従い、全参加DBを先に開いてから最新値を読む。独自flockを追加しない。

## 標準URLと独自ドメイン

- 案内・文書では、アプリ作成時に用意されるURLを「標準URL」、後から追加する利用者所有のドメインを「独自ドメイン」と呼ぶ。標準URLを「旧URL」と呼ばない。独自ドメインの追加後も標準URLを残す運用とする。
- パスキーは登録先ホストごとのRPに紐づく。標準URLで登録した鍵は標準URLで継続利用し、独自ドメインでは別途登録する。許可ホストの追加だけで登録済みパスキーが移るとは案内しない。
- パスワード併用中なら独自ドメインでログインして登録できる。メール経由の追加登録は下記の新しい共通導線を使う（共通版・FOCUS2・Waaで本番反映済み）。未配布環境や登録メールがない場合は、標準URLの既存パスキーで管理画面を利用する。
- パスワード停止は全RP共通で、既存の「他の端末にパスキーを設定する」も発行元RP限定。標準URLから独自ドメインへ登録権限を引き継ぐ導線は未実装。案内だけで実アカウントの停止解除・鍵失効・CLI復旧を実行しない。
- 独自ドメイン追加は環境の専用設定工程でRP設定まで同期する。台帳のdomain欄の手編集だけではRP同期されない。詳細・経緯は [共通化計画と運用記録](../../../passkey-framework-plan.md) を参照する。

## 管理画面への登録必須条件

- 共通認証のID/Passwordログインでは現在RPとuser_handleに一致する有効鍵がなければ登録へ進む。既存の認証済みセッションとremember-meでは管理画面・業務データを読み込める状態を維持し、左メニュー項目のクリック時だけ未登録を強制モーダルで案内する。共通版の管理入口・保護DBではユーザー有効性・epoch・権限を確認し、未登録だけでは拒否しない。設定未作成・不正RPを登録済みとは扱わない。独自認証のFOCUS2・Waaは専用ガードを維持する。
- 新規ユーザーの初回パスワード変更画面は表示せず、通常のパスワードログイン後、未登録なら直接パスキー登録へ進む。現在RPに有効鍵がない通常の認証済みセッション（password/remember/passkey）では、直近の本人確認や5分の確認期限を要求せず、登録操作へ直接進む。ユーザー有効性・epoch・CSRF・RP・origin・WebAuthn検証は必須とし、短期運用ログインとパスワード認証停止中にはこの経路を許可しない。既存鍵がある場合の追加登録の認証は維持する。通常セッションでの鍵削除はCSRF・所有者確認と明示的な削除確認だけで行い、パスワードを再入力させず、セッションとepochを維持する。ログイン状態自体が無効な場合だけ再ログインへ戻す。
- 登録成功時だけ初回変更フラグを解除する。既存パスワードとパスワード併用設定は維持する。既存鍵による追加登録の再認証、別端末登録の確認コード、ユーザー有効性・epoch・権限の認証条件は維持する。古いforce_page入口はパスキー登録へ転送する。2026-11-28に共通framework通常配布先、FOCUS2全17環境、Waaへ本番反映済み。
- onetimecode/managed_masterは既存の短期運用セッションを維持し、この登録必須判定から除外する。発行権限・期限・鍵管理時の実パスキー再認証は緩和しない。独自認証アプリは対応する専用ガードで実装し、共通版へ置換しない。
- 2026-11-28に共通frameworkの通常配布先、FOCUS2の全17環境、Waaへ本番配布済み。検証は専用検証アプリと各アプリのtests/passkey/admin-session.php・隔離ブラウザー試験を使う。個別環境での本人の登録操作まで確認済みとは扱わない。

## 明示的なパスキーログイン開始

- 標準ログイン画面とFOCUS2・Waaのボタンは、それぞれの `passkey::api` の `login_start` へOrigin/CSRF付きPOSTし、既存認証・自動ログインCookieの解除後に新しいCSRFと認証optionsを受け取る。同じ画面から `navigator.credentials.get()` と `login_verify` を実行する。キャンセル時は同じ画面に留まり、新しいCSRFで再試行する。登録済み鍵・パスワード・OAuth復帰先は変更しない。
- 共通ボタンは `Templates/_passkey_login_button.tpl`。アプリ側の対応APIと共通frameworkを一緒に配置する。旧 `passkey::page?view=login`、匿名のパスキー画面、登録完了後のログアウトは `login::page` へ戻す。認証済みの登録・鍵管理、URL復旧・他端末登録は専用画面を維持する。旧 `login::passkey_start` は互換用にCSRF付きPOSTでログアウトして通常ログイン画面へ戻す。
- ログイン画面を開くだけでは解除せず、セッション切れ後のCookieによる自動ログインを維持する。GETやCSRF不一致で解除しない。認証をキャンセルするとログアウト状態のままになる。

## 認証共通部品と失敗診断

- `PasskeyApi` traitは共通版・FOCUS2・WaaのHTTP処理を担当し、`passkeyService`・`deliverTransfer`・`notifyRegistration`を各アプリが提供する。復旧対応とログアウト時の認証条件は明示的なポリシーメソッドで維持する。`PasskeyServiceOperations` traitはチャレンジ・CSRF・Origin・レート制限・署名検証を共有し、アプリのrepository・ユーザー検証・セッション失効処理を利用する。`PasskeyPage`は現行登録／復旧ポリシーを実装する共通版とFOCUS2の表示データを共有する。Waaの登録画面・認証ガードは固有条件を維持する。
- `_passkey_diagnostics.tpl`はログイン、登録、パスキー本人確認の段階と経過時間を採取し、確認番号を表示する。サーバーの`passkey_diagnostic`ログと同じ番号で照合する。クライアント報告は信頼できる認証証跡ではない。認証UIの表示有無はWebAuthnの例外だけでは判別できず、`authentication_ui=unknown`とする。NotAllowedErrorをキャンセルやタイムアウトに断定しない。
- 診断POSTは同じOrigin/CSRFとレート制限で保護し、列挙値・型・長さ・範囲を制限する。秘密値・資格情報・署名・例外本文・URLをログへ追加しない。通信待機は20秒、診断送信は5秒。ブラウザー認証のタイムアウトは既存optionsを使い、自動再試行しない。verify通信の失敗は登録・認証の完了不明として扱う。
- 変更はテスト検証済み。本番配置では共通frameworkの新部品を先に配布してからアプリ側を更新する。回帰確認は共通版・各アプリの`tests/passkey/security.php`、共通の`direct-login-browser.cjs`と`diagnostics.php`を使用する。

## ID/Password併用と既存の停止状態

- パスキーログイン後の「ID/Passwordのログインを停止しますか？」画面は廃止し、認証成功後は既存の遷移先へ直接進む。併用中はそのまま併用を続ける。現在のpassword_login_disabledを一括変更しない。
- 既存の停止済みユーザーは停止を維持し、ID/Password、remember-me、パスワード再設定URLによるパスワード認証への復帰を拒否する。登録済みメールへのパスキー再設定URLは停止中も許可し、新パスキーの登録後も停止を維持する。追加登録のパスキー再認証と、各RP最後の鍵の削除拒否は維持する。通常セッションの鍵削除は確認だけで行う。
- 古い選択画面URLは管理画面または保存済みの遷移先へ転送する。旧APIのcontinueだけを短期の本人確認済み状態に限定して受け付け、新規disableは拒否する。通常ログイン時に選択状態を発行しない。

## 管理者の全パスキー紛失時

サーバーへのアクセス権を持つ運用者が、専用PHPをCLIで実行して復旧する。Webから解除するためのファイル設置方式やuser.dat削除を復旧手順にしない。復旧コマンドの実行は認証状態を変更するため、実装・文書化の依頼だけで実アカウントをリセットしない。

共通版の入口は `fbp/app/passkey/reset-admin-cli.php`（先行アプリ版は `classes/app/passkey/reset-admin-cli.php`）。配布されたアプリのルートで次のように実行する。IDは対象の有効な管理者のものを指定し、1を一般的な固定値として扱わない。

```sh
php fbp/app/passkey/reset-admin-cli.php <admin-user-id>
```

### 必須動作

1. PHP_SAPIがcli以外なら、bootstrap・DBアクセスより前に403で拒否する。処理本体もCLI限定とし、通常のWeb関数呼出し・通常のapp_callから実行できないようにする。
2. 対象環境、管理者ID、変更内容を表示し、完全一致の `YES` 入力を求める。小文字、空白付き、空入力、EOFは変更せず中止する。確認待ちの間はDBを開かない。
3. userを残し、現在のパスワード、権限、有効状態を維持する。有効な管理者であることをロック取得後に再確認する。パスワードを忘れた場合の再発行は別手順とする。
4. identityのepochとuser_handleを更新し、旧セッション・Cookie・旧ハンドルの鍵を無効化する。全RPの既存パスキーを失効させ、発行済みパスワード再設定トークンを消去する。その後でpassword_login_disabledを0へ戻す。
5. DSPの例外はCLIチャネル、専用クラス・関数、YES確認済みのプロセス内状態に限定する。POST・GET・環境変数だけで確認済み状態を作らない。通常のCLIへ一律の許可を与えない。
6. 秘密を含めず実行と対象IDをサーバーログへ記録する。処理未完了・異常時は非0で終了する。CLIラッパーがJSONの内側の失敗を終了コード0にしてしまう場合も検出する。

FFMは複数DBの一括ロールバックを提供しない。失効を先に行い、認証再開を最後にする。途中失敗ではエラーを確認して再実行できる構造にする。復旧後はID／Passwordでログインし、パスキーを再登録してからパスワード認証を停止する。

## 検証

- 実アカウントを使わず、隔離した実FFMデータでユーザー・パスワード保持、全RPの鍵失効、epoch・handle更新、停止解除、トークン消去を確認する。
- 実際の専用CLIでYES成功、NO・EOF中止、存在しないID・管理者以外の拒否、異常時の非0終了を確認する。
- HTTPの直接アクセス拒否と、通常のapp_callからの拒否を確認する。DSP ONで実CLIチャネルを使い、admin固定のモックだけで許可判定を済ませない。
- 通常ログイン・署名検証・旧セッション拒否の既存テストを使って回帰を確認する。CLI確認は [fbp-cli](../fbp-cli/SKILL.md)、DSP変更は [fbp-dsp](../fbp-dsp/SKILL.md) に従う。

## AIによる管理画面確認

- 共通login/user/passkey/password_reset構成では `login_api::issue_onetimecode` の認証済みPOSTで対象 `user_id` を毎回指定し、ブラウザ用コードを発行できる。ユーザー固定ではない。署名対象のクエリにuser_idとランダム32桁hexのrequest_idを含める。本文のユーザーIDを認可判断に使わない。
- ブラウザで返却された `login_url` を開き、CSRF付きフォームへ `code` を入力する。コードは60秒・一度限り、セッションは最長30分・remember-meなし。パスキー認証とは区別し、鍵管理にはパスキー再認証が必要。
- 固定 `login/fmt/onetimecode.fmt` とFFMを使い、DB管理への定義登録は不要。汎用DB APIではコード領域へアクセスできない。独自認証クラス・追加認証ガードは専用対応まで拒否する。アクセス制御だけの `app_management_access_guard` は、public static `supports_onetimecode_login()` が厳密なtrueを返し、public `authorize()` を備える場合に限りワンタイムコードへ連携できる。対象ユーザーの既存権限・制限・停止判定がログイン後も適用されることを隔離データと対象画面で検証してから宣言する。宣言なし・false・例外では拒否し、二段階認証／セッションガードは宣言にかかわらず拒否する。管理アプリ起点ログインの独自ガード拒否は維持する。修正版frameworkの配置が前提であり、テスト検証だけで本番対応済みと扱わない。既存API資格情報が指定ユーザーへのログイン権限を持つ設計なので、資格情報と発行コードをログやdocsへ保存しない。
- 設計・検証履歴は [ワンタイムコードログイン](../../../onetimecode-login.md)。検証資産は専用検証アプリのtests/passkey/onetimecode*.phpとonetimecode-browser.cjs。

## 登録通知メールの失敗時

- 登録成功後の通知メール送信失敗は画面に表示せず、通常の登録完了画面を表示する。メールの送信試行・失敗時のサーバーログは維持する。共通版の別端末登録ではメールを要求せず、ダイアログ表示時にCSRF付きPOSTで登録URLと4桁の確認コードを発行して同じ画面に表示する。コードをURLやコピー内容に含めない。短期運用ログイン（onetimecode、managed_master）は発行不可。

## 共通版の検証資産

専用検証アプリのtests/passkeyにsecurity.php、config.php、cli-recovery.php、notification.php、browser.cjs、password-policy-browser.cjsを置く。実行はruntime側を対象にし、署名・CLI・HTTP fixtureは新規の隔離作業領域を使う。テスト用資格情報と実データを本番へ移さない。通常ログイン用の既存Cookie・セッションを独自互換処理で新epochへ引き継がない。

## 管理アプリ起点のマスターログイン

共通認証に`managed_master`を追加。既存HMAC・本文ハッシュで受信準備APIを呼び、管理アプリが発行した許可を受信先が固定の照会先へ確認した後、60秒・1回限りの券を発行する。通常APIキーだけでの発行は不可。受信先の同一Originフォームから通常管理セッションへ接続し、remember-meなし・鍵管理は実パスキーで再認証する。2026-12-22本番反映済み：共通版・FOCUS2・Waaの委譲セッションは受信先のmanagement_session_minutes（0・未設定480分）に統一し、ログイン時からの絶対期限とする。既存onetimecodeは最長30分、変更前の委譲セッションは元の期限を保持する。

本番のマスターログイン先は台帳Domainを優先し、未設定の場合のみ標準URLを使う。独自ドメインは発行側enabled_targets・受信側allowed_base_urls・既存RPの明示設定をすべて必要とする。照会・券・Originは操作先URLに固定し、別入口への流用を拒否する。共通版・FOCUS2・Waaと設定ツールでテスト検証済み。2026-12-03に共通frameworkとFOCUS2共有17環境・Waa1環境へ本番コードを配布。同日、管理アプリも反映し、台帳上の独自ドメイン付き既存27アカウントの追加許可を補完。設定保持と標準URL等を含む56入口のHTTPS対応判定を確認した。本人の本番ボタン操作は未確認。以後の設定状況は設定ツールと最新台帳から個別確認する。

実配置の設定がない場合は無効。本番配布済みとは扱わない。管理アプリ側は通常ログインしたマスターのみ発行でき、一時認証からの再委譲は禁止。AI確認用onetimecodeとは別経路として維持する。

実装・設定と境界条件は[管理アプリ起点ログイン](../../../managed-master-login-design.md)、検証はapp-fwtestのtests/managed-loginを参照する。URLやログへ券を出さず、固定の許可・券領域を通常DB APIから開放しない。

アクセス制御だけのapp_management_access_guardは、supports_onetimecode_login()が厳密なtrueかつauthorize()を備え、管理委譲後も既存権限が維持される検証を行った配置に限り、専用配備設定integrated_access_guard=trueでマスターログインへ明示的に連携できる。設定なし・falseは拒否する。独自login/user/passkey/password_reset、追加認証・セッションガードの拒否、発行元の通常マスター認証、再委譲禁止は維持する。

## 再設定URLから直接パスキー登録する選択動作

- 共通ユーザー管理のCSV追加は、各ユーザーの登録メールへ専用 `passkey_token_page` のパスキー登録URLとログインURLを送る。URLは3日有効。本文はパスキー登録・画面を開いてから30分以内・登録後のパスキーログインを案内し、ID／初期パスワードを送らない。アプリの `token_enrollment.php` 選択に依存しない。手動追加は引き続きURL表示・コピーのみ。旧招待／復旧メールの `token_page` の選択動作は維持する。検証は専用検証アプリのtests/user/csv-passkey-mail.phpと既存の登録URL検証を使う。
- 共通ユーザー管理の「パスキー再設定」は、メールアドレス入力やメール作成を挟まず、専用 `password_reset::passkey_token_page` の再設定URLを発行する。表示は `fbp-dialog` のURL表示・コピーのテンプレートを使う。有効期間は3日、再発行で旧URLは無効。無効ユーザーには発行しない。パスワード認証停止中もパスキー再設定URLは発行でき、登録後も停止状態を維持する。URL閲覧だけで旧鍵・セッションを失効させない。
- 初めてのサイトへ届いた登録URLはwindowID Cookieがない状態で検証する。登録用grantを保存してHTTPリダイレクトする前に、Controllerが選んだ正規のwindow IDをアプリ範囲のSecure・SameSite=Lax・セッションCookieへ保存する。windowIDは既存JavaScriptが読むためHttpOnlyにせず、PHP認証セッションCookieとは区別する。描画後のJavaScriptだけにCookie確立を任せると、リダイレクト先でgrantを見失う。専用検証アプリのtests/passkey/reset-first-visit-browser.cjsは実FBP入口でCookieなし→登録→パスキーログイン→URL再利用拒否を確認する。
- 既存の招待・メールURL `token_page` は、アプリの `classes/app/password_reset/token_enrollment.php` が厳密なtrueを返す配置で直接登録になる。独自認証・ユーザーDSPとの互換性を確認してから選択する。未配置では既存の再設定動作を維持する。専用 `passkey_token_page` は共通認証向けのパスキー登録入口で、この設定に依存しない。
- 有効な再設定URLのGETは登録専用の30分の情報（URL自体の残存期限が短ければそちら）を保持してトークンなしURLへ転送するだけで、ログイン・URL消費・旧鍵失効を行わない。登録専用情報はユーザー、トークンハッシュ、epoch、RP、originと既存のuser_handleへ束縛する。通常の鍵管理・ログインには流用しない。リンク再表示では未完了challengeを破棄する。
- WebAuthn作成の検証後にのみ、URL消費→既存鍵・epoch・user_handle・ログイン状態を保持→新鍵追加を行う。全参加FFMを先に開き、排他中にURLと本人状態を再判定する。中途失敗は安全側へ倒す。パスワードは変更せず、登録完了後は実パスキーログインを行う。パスワード停止中もパスキー登録専用のURL復旧を許可する。パスワード認証の停止解除は行わない。
- app-soshikikaikakuで選択。専用検証アプリのtests/passkey/reset-enrollment-security.phpとreset-enrollment-browser.cjsで、未認証・不正証明・期限/登録先/本人状態・再使用・同時実行・既存鍵保持と失効・実ログインを検証する。

### 登録画面の30分期限と復旧メールAPI

- FOCUS2はアプリ所有のpasskey_recovery_apiを使い、共通OnetimecodeServiceを読み込まない。自動メールは有効なMember/DNA・一意の登録済みメールに限定し、パスワード認証停止中も対象として、専用DSP内部スコープで復旧URLを発行する。Masterは認証済みMasterの管理画面から再設定URLを発行できる。メールAPIのMaster自動復旧とは区別する。3種別のボタン表示、MasterのURL登録・ログイン、API/DSP境界はアプリのtests/passkeyで検証する。

- 再発行・復旧メールの正本はframeworkの `app/passkey/Templates/recovery_mail.json` と `enrollment_mail.json`。PasskeyMailが件名・本文・登録/再設定URL・login/pageのURLを生成し、sensitive指定で送る。email_formatを本番で自動作成しない。再設定URLも追加登録とし、既存鍵・ログイン状態は保持する。パスワード再設定や確認付きCLIの失効動作とは分離する。
- PasskeyRecoveryMailに署名済み受付後の一意照合・receipt・回数制限・送信結果の共通処理を集約。FOCUS2はユーザー種別・DSPスコープのアダプターだけを保持する。従来のpasskey_recovery_api入口とreceipt領域は互換維持し、既存受付を再送しない。旧クライアントのmailは形式検査のみ行い、実際のメールはframeworkの固定テンプレートで生成する。mail省略にも対応。
- ローカルworkerの旧テンプレートパスはframeworkの正本への参照。未更新の受信APIとの互換のためmailと展開済みlogin URLを渡す経路を残すが、更新済み受信側では採用しない。共通化は2026-12-03に3サービスの隔離DSP/FFM・ブラウザーと既存workerでテスト済み。同日に共通framework部分を通常配布先へ本番反映。続けてFOCUS2のアプリ所有アダプターを共有17環境へ本番反映済み。

- 登録専用のログイン証明、追加登録の確認証明、再設定URLからの登録、別端末の確認コード入力後の登録猶予は1800秒。再設定URLの3日・別端末URLの24時間の発行期限と、WebAuthn操作の120秒は別。鍵削除等の共通確認証明は従来の300秒を維持する。最初の鍵を通常セッションから登録する既存の例外は維持する。
- 共通認証向け`passkey_recovery_api::send`はPOSTとHMAC、署名クエリのbody_sha256を検証し、登録済みメールが一意に一致する有効ユーザーにだけパスキー専用URLを送る。氏名で本人判定せず、メール書換え・認証停止解除・URL返却はしない。無効ユーザー・複数一致・未対応の独自認証や独自ガードは自動復旧せず管理者対応。ID/Passwordの停止だけを理由にパスキー復旧を拒否しない。要求先ホストも対象環境の登録ホストだけに限定する。
- request_keyの固定receiptで二重送信を防ぐ。送信中・SMTP結果不明を自動再送しない。送信時点では旧鍵・セッションを失効させず、URLでの登録完了時も既存鍵・セッションを保持して追加する。隔離メール捕捉と実署名APIの不一致・再実行・本文改変拒否を検証。2026-11-30に共通通常配布先と相談受付アプリへ本番反映し、本番APIの不一致・再実行・本文改変拒否、画面の30分設定と受付案内を確認。実利用者へのメール送信は未実施。

## 左メニューの登録必須モーダル

一時的なアプリ単位の除外には、アプリ固定ファイル `classes/app/passkey/menu_enrollment.php` で厳密な `false` を返す。画面・DBに設定項目は作らない。未配置またはfalse以外の戻り値は従来どおり登録要求を有効にする。メニュー生成とmenu_statusの両方で使用し、menu_statusではCSRF・origin・有効ユーザー・epochの確認後にのみ通過させる。パスキーログイン、通常ID/Passwordログイン後の登録、既存鍵・停止状態・SSO認証は変更しない。復帰はこの固定ファイルを削除して管理画面を再読込みする。app-smallで一時除外を選択し、隔離実FFMとSSOブラウザーでテスト検証済み。2026-11-30にapp-smallとその稼働環境のframeworkを本番反映し、app-smallだけメニュー確認属性が外れることと、同環境の別アプリでは既定の確認属性が残ることを確認した。他環境は対応frameworkの配布が必要。

共通認証では左メニュー全体のJavaScriptクリックイベントを1か所で受け、menu_statusへCSRF・window付きAjaxで現在RP・現在user_handleの有効鍵を確認する。未登録なら元の項目操作を止めて標準モーダルを表示し、登録済みなら元のクリックを1回だけ実行する。メニューアイコンの開閉や管理画面の読み込みだけではモーダルを出さない。各項目への個別実装は不要。管理画面・保護DBは有効な認証セッションと権限で読み込みを許可し、未登録だけを理由に登録専用画面へ転送しない。remember-meの復帰も管理画面へ進め、モーダルの登録ボタンから未登録RPの最初の鍵をそのまま登録できる。通常のパスワードログインから登録へ進む経路は維持する。独自認証と短期運用ログインの例外を維持する。モーダルは閉じる・Esc・背景操作なしで登録・設定相談へ案内する。

直近本人確認の追加画面は未登録の通常ユーザーには表示しない。ログイン状態自体が失われた場合はエラーだけで止めず、registration_startのCSRF確認POSTから再ログインへ戻す。この復帰POSTは認証を解除するだけで、新しいログインが必要。CSRF期限切れやGETでは認証を変更せず、新しい確認フォームを表示する。PHPセッション消失・古いepochでの再読込と実WebAuthn登録の再開を専用検証アプリで確認する。2026-11-29に共通frameworkの全通常配布先へ本番反映し、代表本番で再読込・メニュー表示・remember-meから追加確認なしの登録画面への移動を確認済み。

## 登録済みパスキーの確認のみでの削除

通常のpassword/remember/passkeyセッションでは、削除確認後にconfirmed=1とCSRFを付けてrevokeを呼ぶ。所有者・ユーザー有効性・epoch・Origin・CSRFを検証し、削除対象だけを失効させる。ログアウト、identity/epochの変更、他の鍵の一括失効はしない。追加登録の認証とパスワードログイン停止時の各RP最後の鍵の保護を維持する。短期運用ログインは明示確認フラグだけで削除できず、従来の実パスキー確認を必要とする。管理ダイアログと独立管理ページの両方で通常ユーザーへパスワード入力を出さない。

### 設定相談リンクのコンテキスト

共通の相談リンクはPasskeyConfigの実利用先app_codeと画面種別screenを渡す。共有配布元のproject_release_codeを代用しない。login、registration、registration_prompt、recovery_registration、transfer_registrationを区別し、登録トークンやメールアドレスをURLに含めない。相談アプリの台帳照合・環境候補の確認はアプリ側の責務で、リンクの値は本人確認や送信許可には使わない。

### パスキー専用ユーザーのメール復旧（2026-12-03）

- ID/Passwordの停止とパスキー復旧を分離する。共通版とFOCUS2でメール送信・URL照合・登録専用grantから停止フラグの拒否条件を除く。発行時は既存鍵・セッションを保持し、登録成功時だけURL消費・新鍵追加を行い、全RP旧鍵と旧セッションを保持する。パスワードと停止フラグは維持する。
- FOCUS2のメールAPIは引き続きMember/DNAのみ。メール発行URLを旧パスワード変更メソッドへ流用しない。Master自身の復旧は従来の認証済みMaster発行URLまたは確認付きCLIで扱う。
- 検証は共通版・FOCUS2のrecovery-mail.php、停止モードの実WebAuthn登録とログイン、URL再使用拒否を使用。2026-12-03に共通frameworkの通常配布先とFOCUS2全17環境へ本番反映済み。配布元とFOCUS2全環境の変更対象コードの一致を確認。実利用者へのメール送信は行っていない。

### ログイン画面からのパスキー登録URL再発行（2026-12-03、共通framework本番反映済み）

- 共通版・FOCUS2・Waaの「IDとパスワードでログイン」に並べて「パスキー登録URL再発行」を表示。メール入力→送信完了→メールのURLから追加登録する。共通画面・送信・チケット検証はPasskeyMailEnrollment/Repository/Pageへ集約し、各アプリの有効ユーザー判定とDSPを維持する。FOCUS2は利用者指定でMember/DNAのみ、Masterは対象外。
- 未入力・形式不正・未登録・有効ユーザーのメール重複はエラー。登録済みの宛先だけへ現在の許可済みRP/origin用URLを送る。IP/セッション/宛先の回数制限、Origin/CSRF付きPOST、sensitiveメールを使う。SMTP結果不明を成功扱い・自動再送しない。
- passkey/mail_enrollmentの固定チケットは3日有効、開いた後のセッションgrantは30分。トークンはURLフラグメントとPOSTだけで渡し、保存はハッシュのみ。新規発行で同じユーザーの以前のメール追加登録URLと開き済みgrantを全RPで無効にする。管理者発行と署名付きメールAPIも同じ領域を使用する。
- この経路は既存の全RP鍵・epoch・user_handle・通常ログインセッション・パスワード・ID/Password停止状態を保持し、WebAuthn検証成功時だけチケット消費→新鍵追加を行う。通常ログイン・鍵管理・旧鍵失効の権限には使わない。不要な旧鍵は本人が既存の管理画面から削除する。旧形式のパスキーURLも追加登録として扱う。確認付きCLIの紛失復旧とは区別する。
- 検証資産はapp-fwtest tests/passkey/mail-enrollment.phpとmail-enrollment-browser.cjs。3サービスの実FFM/DSP・旧鍵の署名認証・競合1件のみ・再発行/期限/RP/状態変更/UV/再使用拒否・メール送信失敗と制限、仮想WebAuthnによるメール入力から追加登録完了までを確認。2026-12-03に共通framework部分を通常配布先へ本番反映し、配布元の実行ファイル一致と代表本番のログインリンク→メール入力画面を確認。同日にFOCUS2共有17環境・Waa1環境のアプリ側変更も本番反映済み。実利用者へのメール送信は未実施。

- メール再発行画面は共通CSSのsection固定幅を画面内で幅100%へ上書きし、専用bodyクラスで最小幅を解除する。PC・320/390pxの横はみ出しと既存バリデーションを検証し、2026-12-03に共通frameworkへ本番反映済み。

### 再設定・別端末も追加登録へ統一（2026-12-03、本番反映済み）

- 利用者指定で再設定URLの全失効を廃止。PasskeyEnrollmentのregisterOptions/registerを共通版・FOCUS2・Waaで使い、既存鍵・epoch・user_handle・ログイン状態・パスワード停止設定を保持する。別端末登録も同じ追加処理を使う。登録完了のログイン画面リンクはログアウトを呼ばない。
- 管理画面発行・匿名メール再発行・署名付きメールAPIはPasskeyMailEnrollmentの共通発行を使い、mail_enrollmentへissued_byを追加。0は既存のメール対象条件、正のIDは認証済み管理者の発行とし、利用時も有効な管理者か確認する。Master・メールなしの対象への管理者発行を許可し、FOCUS2のメールはMember/DNAのみを維持する。3日・grant30分・Origin/CSRF・UV・RP・上限10鍵・一回使用を維持。
- メールと管理者URLの再発行は同一ユーザーの旧チケットと旧形式URL・開いたgrantを無効化する。別端末の確認コード・24時間の有効期間・一回使用は別途維持する。既存mail_enrollmentはissued_by=0として形式更新し保持する。
- 旧passkey_token_page/token_enrollmentの有効URLは追加登録として互換維持。以前の実装でnew_handleを持つ開いたgrantは再度元URLを開く必要がある。通常のパスワード再設定・ユーザー削除・確認付きCLI復旧の失効動作は変更しない。
- app-fwtest tests/passkey/mail-enrollment.phpのadditiveモードで3対象の管理者DSP・Master/メールなし・別端末・旧形式URL・旧鍵実署名・最新URL・形式更新を確認。メール再発行の競合・実ブラウザーと共通/FOCUS2 recovery-mail.phpも使用する。

- 共通コードc4ed9d6を通常配布先3台へ、FOCUS2 r1165を共有17環境、Waa r147を1環境へ本番反映。全release成功・正常終了、配布元4,248通常ファイル一致、全18環境と独自ドメインの公開画面・登録API、代表4入口のリンク操作を確認。実利用者へのメール送信・鍵の変更は未実施。

### 同じ保存先への再登録（2026-12-03、本番反映済み）

- PasskeyEnrollmentはexcludeCredentialsを空にし、同じ保存先への再登録も許可する。サーバーの表示名は重複可能。新しいcredential IDは別レコードとして追加し、既存の有効キー・epoch・user_handle・セッションは保持する。同一RP/credential IDの重複は拒否し、別の公開鍵への上書きを許可しない。10件上限と本人確認・一回券は維持する。
- [WebAuthnのuser handle仕様](https://www.w3.org/TR/webauthn-3/#user-handle)では、同じRP/user_handleに対するdiscoverable credentialは保存先側で置き換わる場合がある。サーバーの旧レコード保持と端末側の旧秘密鍵保持を混同しない。表示名やuser_handleの変更で既存キーを一括失効させない。
- mail-enrollment-browser.cjsで3対象の同一仮想認証器による2回登録・同名の別ID2件・旧サーバーキー有効保持を確認。mail-enrollment.phpでは有効な別attestationを使った同一credential ID登録も拒否し、旧キーが変更されないことを確認する。

- 共通framework f67e703を通常配布先3台へ本番反映済み。3配布元の通常ファイル4,248件一致と全18アプリ環境・独自ドメインの公開画面/登録APIを確認。既存の共通traitを参照するためFOCUS2・Waaの追加アプリ配布は不要。

## 管理セッションの有効時間（2026-12-17、開発検証・通常配布先4台へ本番反映済み）

- 共通LoginControllerの30日remember-me発行・復帰を廃止。既存Cookieはログイン画面・認証成功時に削除し、remember認証は拒否する。ID補完用のlogin_id永続Cookieも廃止。過去のremember-meに関する記述は旧仕様の記録。
- システム設定のmanagement_session_minutesは0・未設定で480分。正の整数ならその分数をログイン時からの絶対期限として扱い、操作で延長しない。既存セッションは変更後の初回確認から開始。設定はセッション側キャッシュを使うため他の既存セッションへの設定変更の即時反映は保証しない。
- PHPのセッション保存期間とOSの定期削除が参照する保持期間も、管理セッションの設定時間以上にする。アプリの期限設定だけではPHPの保存期間は延びない。2026-12-22に本番の24分保持が残っていた2台を8時間へ修正し、Web実効値と削除処理の参照設定を確認。
- 共通管理入口・保護DBとPasskeyServiceの本人確認で期限切れを拒否し認証を破棄する。onetimecodeは最長30分。managed_masterは2026-12-22に受信先の設定時間へ統一し、本番反映済み。FOCUS2・Waaは委譲セッションの期限だけ専用ガードへ反映し、通常の独自認証や公開側ポータルは従来の契約を維持する。
