---
name: fbp-passkey
description: Implement and maintain FBP administrator passkeys, password-login opt-out, API-issued one-time browser sessions for AI checks in test or production, and confirmed CLI-only emergency recovery when all administrator passkeys are lost.
---

# fbp-passkey

FBP管理ユーザーのパスキー認証・パスワード認証停止・全紛失時の復旧を扱う。サービス側の独立会員認証とは区別する。環境固有の接続・同期・リリースは対象環境の手順を使う。

## 実装の位置とデータ

- 共通実装はframeworkの `app/passkey`、`app/login`、`app/password_reset`。対象のクラス優先解決・配置・配布状況を確認し、他環境での検証履歴だけで対象環境への配置済みとは扱わない。
- 共通認証のパスキーは常時有効で、有効／無効フラグを持たない。旧設定のenabledも利用可否には使わない。RP設定はアプリの `classes/app/passkey/config.php`。環境の登録済みドメインから新規作成・ドメイン追加の工程で自動生成する。共通配置の `config.example.php` を参考にし、共通版利用時はアプリ側に `passkey.php` を置かない。認証付き `release_api::passkey_config` で設定だけを保存・GET読戻しできる。独自login/passkeyのアプリでは保存を拒否する。環境側の配布元にも設定を保持し、次回app配布で消えないようにする。更新時は既存RPホスト・信頼TLS peerを保持し、任意のHost／転送ヘッダーを設定元にしない。設定が未作成なら許可ドメインの自動配置を修復し、リクエストから許可を推測しない。
- 管理セッションのepoch照合は標準loginが選ばれるアプリにだけ適用する。独自login/user/password_resetを持つアプリの認証条件を共通版へ置換しない。
- 管理セッション確認は管理入口と保護DB/DSPの認証境界で実行し、画面権限判定 `authorize_management_access` から分離する。DSP内ではDBを読まない。検証結果は同一Controller・同一user_id/epoch・ログイン継続中に限り再利用し、未検証を許可しない。adminの認証保証とデータ固有の権限制限は区別する。
- 既存userの固定形式は変更しない。`passkey/identity` はuser_idと1対1で、user_handle、epoch、password_login_disabledを保持する。`passkey/user_passkey` はuserと1対多で、RP IDごとの資格情報を保持する。
- user_handleはユーザー再作成時の旧鍵流用を防ぎ、epochはセッション・remember-meの失効に使う。両方を認証時に最新値と照合する。
- ドメインごとにRP IDとoriginを検証する。パスキーは登録先RPの範囲で使い、パスワード認証停止はユーザー単位で全RPに適用する。
- 複数DBの判定・更新は [fbp-db](../fbp-db/SKILL.md) に従い、全参加DBを先に開いてから最新値を読む。独自flockを追加しない。

## 標準URLと独自ドメイン

- 案内・文書では、アプリ作成時に用意されるURLを「標準URL」、後から追加する利用者所有のドメインを「独自ドメイン」と呼ぶ。標準URLを「旧URL」と呼ばない。独自ドメインの追加後も標準URLを残す運用とする。
- パスキーは登録先ホストごとのRPに紐づく。標準URLで登録した鍵は標準URLで継続利用し、独自ドメインでは別途登録する。許可ホストの追加だけで登録済みパスキーが移るとは案内しない。
- 当面は手動運用。パスワード併用中なら独自ドメインでログインして登録する。パスワード停止済みで独自ドメインの鍵がない場合、管理画面は標準URLの既存パスキーで利用する。独自ドメインでの認証も必要になったら、個別に移行方法を検討する。
- パスワード停止は全RP共通で、既存の「他の端末にパスキーを設定する」も発行元RP限定。標準URLから独自ドメインへ登録権限を引き継ぐ導線は未実装。案内だけで実アカウントの停止解除・鍵失効・CLI復旧を実行しない。
- 独自ドメイン追加は環境の専用設定工程でRP設定まで同期する。台帳のdomain欄の手編集だけではRP同期されない。詳細・経緯は [共通化計画と運用記録](../../../passkey-framework-plan.md) を参照する。

## 管理画面への登録必須条件

- 共通認証のID/Passwordログインでは現在RPとuser_handleに一致する有効鍵がなければ登録へ進む。既存の認証済みセッションとremember-meでは管理画面・業務データを読み込める状態を維持し、左メニューの表示時だけ未登録を強制モーダルで案内する。共通版の管理入口・保護DBではユーザー有効性・epoch・権限を確認し、未登録だけでは拒否しない。設定未作成・不正RPを登録済みとは扱わない。独自認証のFOCUS2・Waaは専用ガードを維持する。
- 新規ユーザーの初回パスワード変更画面は表示せず、通常のパスワードログイン後、未登録なら直接パスキー登録へ進む。ログイン時に照合したパスワードによる本人確認を、ユーザー・epoch・RP・originに紐づく5分・登録1回限りのセッション情報で引き継ぐ。登録画面で現在のパスワードを再入力させない。期限切れはCSRF付きPOSTでログアウト・自動ログインCookieを解除して再ログインへ進む。remember-meや短期運用ログインはこの登録権限を持たない。
- 登録成功時だけ初回変更フラグを解除する。既存パスワードとパスワード併用設定は維持する。既存鍵による追加登録・鍵削除の再認証、別端末登録の確認コード、ユーザー有効性・epoch・権限の認証条件は維持する。古いforce_page入口はパスキー登録へ転送する。2026-11-28に共通framework通常配布先、FOCUS2全17環境、Waaへ本番反映済み。
- onetimecode/managed_masterは既存の短期運用セッションを維持し、この登録必須判定から除外する。発行権限・期限・鍵管理時の実パスキー再認証は緩和しない。独自認証アプリは対応する専用ガードで実装し、共通版へ置換しない。
- 2026-11-28に共通frameworkの通常配布先、FOCUS2の全17環境、Waaへ本番配布済み。検証は専用検証アプリと各アプリのtests/passkey/admin-session.php・隔離ブラウザー試験を使う。個別環境での本人の登録操作まで確認済みとは扱わない。

## 明示的なパスキーログイン開始

- 標準ログイン画面のボタンは `login::passkey_start` へCSRF付きPOSTし、同一アプリの既存認証・自動ログインCookieを解除して `passkey::page?view=login` へ進む。登録済み鍵・パスワード・OAuth復帰先は変更しない。
- ログイン画面を開くだけでは解除せず、セッション切れ後のCookieによる自動ログインを維持する。GETやCSRF不一致で解除しない。認証をキャンセルするとログアウト状態のままになる。

## ID/Password併用と既存の停止状態

- パスキーログイン後の「ID/Passwordのログインを停止しますか？」画面は廃止し、認証成功後は既存の遷移先へ直接進む。併用中はそのまま併用を続ける。現在のpassword_login_disabledを一括変更しない。
- 既存の停止済みユーザーは停止を維持し、ID/Password、remember-me、メールURLによる迂回を拒否する。追加登録・鍵削除のパスキー再認証と、各RP最後の鍵の削除拒否は維持する。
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

## 共通版の検証資産

専用検証アプリのtests/passkeyにsecurity.php、config.php、cli-recovery.php、notification.php、browser.cjs、password-policy-browser.cjsを置く。実行はruntime側を対象にし、署名・CLI・HTTP fixtureは新規の隔離作業領域を使う。テスト用資格情報と実データを本番へ移さない。通常ログイン用の既存Cookie・セッションを独自互換処理で新epochへ引き継がない。

## 管理アプリ起点のマスターログイン

共通認証に`managed_master`を追加。既存HMAC・本文ハッシュで受信準備APIを呼び、管理アプリが発行した許可を受信先が固定の照会先へ確認した後、60秒・1回限りの券を発行する。通常APIキーだけでの発行は不可。受信先の同一Originフォームから通常管理セッションへ接続し、最長30分・remember-meなし・鍵管理は実パスキーで再認証する。

実配置の設定がない場合は無効。本番配布済みとは扱わない。管理アプリ側は通常ログインしたマスターのみ発行でき、一時認証からの再委譲は禁止。AI確認用onetimecodeとは別経路として維持する。

実装・設定と境界条件は[管理アプリ起点ログイン](../../../managed-master-login-design.md)、検証はapp-fwtestのtests/managed-loginを参照する。URLやログへ券を出さず、固定の許可・券領域を通常DB APIから開放しない。

アクセス制御だけのapp_management_access_guardは、supports_onetimecode_login()が厳密なtrueかつauthorize()を備え、管理委譲後も既存権限が維持される検証を行った配置に限り、専用配備設定integrated_access_guard=trueでマスターログインへ明示的に連携できる。設定なし・falseは拒否する。独自login/user/passkey/password_reset、追加認証・セッションガードの拒否、発行元の通常マスター認証、再委譲禁止は維持する。

## 再設定URLから直接パスキー登録する選択動作

- アプリの `classes/app/password_reset/token_enrollment.php` が厳密なtrueを返す配置で有効。独自認証・ユーザーDSPとの互換性を確認してから選択する。未配置では既存の再設定動作を維持する。
- 有効な再設定URLのGETは登録専用の5分の情報を保持してトークンなしURLへ転送するだけで、ログイン・URL消費・旧鍵失効を行わない。登録専用情報はユーザー、トークンハッシュ、epoch、RP、originと生成予定のuser_handleへ束縛する。通常の鍵管理・ログインには流用しない。リンク再表示では未完了challengeを破棄する。
- WebAuthn作成の検証後にのみ、URL消費→旧鍵と旧セッションの失効→新鍵保存を行う。全参加FFMを先に開き、排他中にURLと本人状態を再判定する。中途失敗は安全側へ倒す。パスワードは変更せず、登録完了後は実パスキーログインを行う。パスワード停止中のURL復旧は禁止を維持。
- app-soshikikaikakuで選択。専用検証アプリのtests/passkey/reset-enrollment-security.phpとreset-enrollment-browser.cjsで、未認証・不正証明・期限/登録先/本人状態・再使用・同時実行・既存鍵保持と失効・実ログインを検証する。

## 左メニューの登録必須モーダル

共通認証ではshow_menu/show_left_sidemenuでメニューを表示するときに現在RP・現在user_handleの有効鍵を確認し、未登録なら標準モーダルで操作を遮断する。管理画面・保護DBは有効な認証セッションと権限で読み込みを許可し、未登録だけを理由に登録専用画面へ転送しない。remember-meの復帰も管理画面へ進めるが、登録権限は発行しない。通常のパスワードログインから登録へ進む経路は維持する。独自認証と短期運用ログインの例外を維持する。モーダルは閉じる・Esc・背景操作なしで登録・設定相談へ案内する。

登録中の認証切れはエラーだけで止めず、registration_startのCSRF確認POSTから再ログインへ戻す。このPOSTは認証を解除するだけで登録権限を発行しない。CSRF期限切れやGETでは認証を変更せず、新しい確認フォームを表示する。PHPセッション消失・古いepochでの再読込と実WebAuthn登録の再開を専用検証アプリで確認する。今回の改修は本番反映待ち。
