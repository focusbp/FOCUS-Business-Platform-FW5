# FOCUS2・Waaのlogin共通化の検討

最新状況（2026-12-05）: 利用者の実装指示に基づき、フォーム認証プラグインと共通LoginControllerを実装し、開発環境で検証。アプリ側login.phpはテンプレート・専用セッションガードの解決を保つ薄い入口として残した。独自user・fmt・業務データとWaaのstatusは維持。同日、利用者の指示で通常配布先とFOCUS2共有17環境・Waaへ本番反映し、データ保持・公開認証動作・FOCUS2の実ログインを確認。以下の12-03記録と12-05設計案は検討経緯であり、実装の契約は [ログインプラグイン](login-plugin.md) を参照する。

2026-12-03。利用者からアプリ固有loginの削除・標準loginへの集約を検討する依頼。Waaのstatusが逆ならデータ変更で合わせてよいという許可も受領した。今回は調査・移行案までで、loginの削除や業務データ移行は実施していない。

その後、FOCUS2独自user.fmtのデータ保全について利用者から強い懸念が示された。現段階では独自login・userクラス・fmt・実データを維持し、login共通化とWaaのstatus移行は実行へ進めない方針を提示した。先の移行許可だけを根拠に着手しない。

Controller::db('user','user')はuserクラスの解決先からfmtを選ぶ。loginだけの変更で標準fmtになるわけではないが、独自userクラスまで削除・標準化すると標準fmtが選ばれ、FFMが既存datを新fmtへ自動形式変換し、独自項目が保持されなくなる可能性がある。共通認証の検証はこの経路を含めて必要で、「statusが同じ」だけではデータ安全性を保証できない。再発行メールの共通化はuserのfmtを変更せず独立して扱う。

## 結論

共通化は可能。ただしアプリ側login.phpの削除だけでは成立しない。標準login・passkeyサービス・セッション検証・認証APIが、同じアプリ固有の認証アダプターを使う構造を先に用意する。認証の画面・HTTP処理・セッション確立をframeworkへ集約し、ユーザーの有効判定・DBアクセス権限・業務連携だけをアプリ側へ残す方式を推奨する。

## 現在の相違

| 項目 | 標準 | FOCUS2 | Waa |
| --- | --- | --- | --- |
| ユーザー種別 | Master=0、User=1 | Master=0、Member=1、DNA=2 | 管理者=0、施設=1、出品者=2 |
| 有効状態 | status=0 | status=0 | 施設・出品者はstatus=1。管理者は種別による例外あり |
| 認証用DBアクセス | 標準repository・DSP経路 | Focus2 repository・専用DSP | WaaDspScopeによる用途限定の照会・更新 |
| 自動ログイン | remember-meを利用 | 既存remember-meを維持 | 旧Cookieを消去しremember-meを使わない |
| 短期運用ログイン | 標準のgrantと期限 | Focus2独自grant・Master条件 | Waa独自grant・Master条件 |
| 未登録時の扱い | remember-me復帰は管理画面へ進みメニューで案内 | アプリの登録ガードを維持 | アプリの登録ガードを維持 |
| その他 | OAuth・サポートSSO復帰、初期設定ウィザード | OAuth復帰、従来の初期Master作成 | 業務ユーザーの承認と権限制限 |

標準PasskeyRepositoryのuser()はtype=0/1・status=0を前提とするため、DNAや出品者の単純置換は不可。Controllerもloginのファイル所在で標準セッション検証／独自ガードを切り替えており、login.php削除だけで認証境界まで変わる。OnetimecodeServiceは独自user/passkey/password_resetを持つアプリを拒否するので、login削除だけで対応済みにはならない。

## Waaのstatus移行案

施設・出品者のuserレコードは、有効1→0、承認待ち0→1、却下2→2とすれば、0=有効・非0=ログイン不可の標準に合わせつつ承認状態を保持できる。管理者は現在statusにかかわらず種別で有効になる実装なので、施設・出品者の置換をそのまま適用せず、現行の有効性を保持する個別の移行条件が必要。

- 対象はuser.statusのみ。他の注文・決済・公開状態などのstatusは変更しない。
- データだけでなく、承認待ちの新規登録、承認・却下・検索・表示ラベル、WaaPasskeyRepository::eligible、WaaUserPolicyと認証用DSPスコープ、セッション検証を同時に移行する。
- アカウントの有効性・管理者数・種別別件数を移行前後で照合する。原本を保全し、二度実行しても0/1が再反転しない一回限りの移行を用意する。移行中の登録・承認更新を止め、戻し方を確定してから切り替える。
- 状態コードを揃えても、DNA／施設／出品者のtype=2、独自DSP、短期ログイン・セッションガードの相違は残る。status変更だけでlogin共通化が完了するとは扱わない。

## 推奨する移行順

1. 標準の認証アダプターを導入し、既存標準アプリの動作を変えずにfactory経由へ置換する。アプリの固定PHPから選択し、HTTP入力で認証方式を選ばせない。
2. FOCUS2のuser/status/type判定、repository、管理者短期ログイン、OAuth復帰、remember-me条件をアダプターへ移す。login.php以外にもあるpasskey・password_reset・user・DSPの契約を維持する。
3. Waaのstatus移行と用途限定DSPをアダプターへ反映する。remember-meは明示的に無効のまま保持する。
4. Controllerのセッション検証、管理ログインAPI、パスキー認証後のlogin_ok呼出し、テンプレート解決を同じアダプターへ接続する。旧loginディレクトリ内の短期ログインヘルパー・設定・テンプレートは移動先を決める。
5. 全役割のログイン・拒否条件・パスキー登録と復旧・既存鍵と停止状態保持・旧セッション拒否・短期ログインと委譲禁止・OAuth復帰を確認した後、アプリ側login.phpを削除する。

個別の独自user管理画面や業務DSPまで削除する計画ではない。認証共通化と業務アカウント管理の共通化は別の範囲として進める。

## 2026-12-05 フォーム受信プラグイン案の追加検討

状態: ソース調査・設計案。Interfaceや実行コードの追加、同期、データ変更、配布は未実施。

利用者から、`LoginProcessInterface.php` を用意し、フォームからのデータ受取りを各アプリで実装してloginの大部分を共通化できないか検討する依頼を受けた。実現可能。ただし「POST値の取り出し」だけを差し替えても、現在の認証差分は吸収できない。差替え点を「入力を受けて、アプリ固有の照会・認証を行い、認証結果を返す部分」とすれば有用になる。ログイン完了側にも、既存のアプリ固有認証サービスへの接続が必要。

### 確認した共通部分と差分

| 処理 | 方針・現行の根拠 |
| --- | --- |
| ID・パスワードのフォーム | 既に `PasswordLoginPage` と共通 `password.tpl` を利用。checkの入力検査、失敗時のID保持・パスワード消去、通常POST/Ajaxの応答を共通化できる。Waaの言語選択は表示設定として保持 |
| ユーザー照会・認証 | 標準とFOCUS2はstatus=0で照会し、平文パスワード成功時にハッシュへ更新。FOCUS2はtype=2も許可。Waaは用途限定DSP、IP制限、type=0の例外とstatus=1の有効判定があり、平文成功時のハッシュ更新は現在行っていない。既存repository/DSPを呼ぶ実装を各アプリへ残す |
| ログイン完了 | 最新ユーザー/identityの再確認、session更新、epoch・認証方式の記録、Cookie処理、登録案内、遷移という流れは共通。具体的なservice、期限キー、remember-me、登録ガード、OAuth復帰の違いを接続部へ分離 |
| パスキー・管理委譲 | `PasskeyApi::api` の認証成功はフォームのcheckを通らず `login_ok` を直接呼ぶ。managed_masterも直接呼ぶため、フォームプラグインだけでは完了処理は共通にならない。成功後は同じ共通完了処理へ接続する |
| 初期Master作成 | 標準は多段設定ウィザード、FOCUS2は従来の作成フロー、Waaのloginには作成入口がない。通常ログインから分離し、既存の処理・公開範囲を保持する |
| セッション検証 | `Controller_class::verify_management_session` と `management_session_bootstrap_active` はloginの配置に依存。アプリ側login.phpを外す前に、明示的に選択した認証backendで検証経路を決める必要がある。専用セッションガードも維持する |

### 推奨するインターフェース境界

`fbp/interface/LoginProcessInterface.php` に以下の最小契約を置く案とする。以下の型・メソッドは提案であり未実装。

```php
interface LoginProcessInterface {
    public function authenticate(
        Controller $ctl,
        LoginInput $input
    ): LoginResult;
}
```

- `LoginInput` は共通側が型・長さを検査したフォーム入力。今回必要なID/passwordを持ち、HTTP配列やobjectを文字列へ強制変換しない。認証方式・user_id・admin権限をPOSTから採用しない。秘密をログや失敗結果へ含めない。
- `LoginResult` は認証成功したユーザーIDまたは通常の認証失敗を返す。入力不備・認証失敗と、DB/DSP/設定障害を区別し、後者を握りつぶさない。最終的なユーザー・identityは完了側が同じアプリbackendから再読込する。
- 標準の `DefaultLoginProcess`、アプリの `Focus2LoginProcess` / `WaaLoginProcess` を実装する。各実装は既存repositoryと照会スコープを再利用し、有効性・パスワード停止・重複ID・旧形式パスワードの扱いを保持する。
- プラグインはsessionやCookieを作らず、画面表示・redirectもしない。共通の `login::check` が結果を受け、成功なら共通完了処理、失敗なら共通フォーム再表示を行う。将来追加認証を扱う場合は、成功に偽装せず保留を表現する契約を別途設計する。

`LoginProcessInterface` 一つへ全認証機能を押し込まず、別の `LoginBackendInterface` で既存service/repositoryに接続する案を推奨する。backendの責務は、最新ユーザー・identityの取得、セッション更新/破棄、認証方式ごとのCookie方針・登録条件・遷移条件、継続セッション検証。標準・FOCUS2・Waaの実装を用意し、共通のloginはアプリ名を条件分岐しない。正確なメソッド分割は実装段階で既存サービスの契約に合わせて確定する。

フォームの失敗応答、通常ログイン、パスキー、管理委譲は共通の進行処理を使い、backendは業務上の相違だけを返す構造にする。任意の `afterLogin()` へセッション確立全体を移す方式ではコピーが残るため、これを共通化の完了条件にはしない。認証成功からsession確立までに新しいFFM DBを開いてロックを解放しないよう、参加DBの事前オープンと最新値の確認を接続契約へ含める。

### 選択と互換性

- アプリの固定PHP設定でprocess/backendの組合せを一度だけ解決する。例として `classes/app/login_process/` に実装と固定登録をまとめ、標準設定がなければ共通実装を使う。存在する登録が不正な場合は拒否し、標準実装へフォールバックしない。リクエストのクラス名・パスから読み込まない。
- process、完了処理、Controllerのセッション検証が同じbackendを使う。フォームだけがWaa、セッション検証だけが標準という組合せを作らない。DSPのController/channel束縛は維持する。
- 独自 `user.php` / `user.fmt`、業務項目、実データはそのまま使う。Waaのstatus値もbackendで吸収でき、今回の共通化にデータ移行は不要。以前のstatus移行案を前提条件から外せる。
- テンプレート・ロゴの解決先をloginクラスの配置と分離する。アプリの見た目・言語・既存URLを保持できるようにしてから、アプリ側login.phpを削除する。
- `OnetimecodeService::requireStandardLogin` はlogin/user/passkey/password_resetの配置と独自guardを検査している。共通loginになったことを理由にこの制限を緩めない。AI用コードログインの対応追加は別の連携・検証として扱う。管理委譲も既存の専用grantと30分期限、Master条件を維持する。

### 段階導入と確認

1. 標準loginのcheckをprocess経由にし、共通表示・失敗応答と完了処理を整理する。既存標準アプリに追加設定を要求しない。
2. backend選択を共通完了処理とControllerへ接続する。FOCUS2を先行し、既存独自userとDSPを使ったまま共通loginへ移す。Waaも専用DSP・status・remember-me不使用を保持して移す。
3. パスキー・管理委譲の成功経路を同じ完了処理へ統合し、初期作成・テンプレート・ロゴの移動先を確認してから重複login.phpを削除する。
4. 隔離データで全種別の成功/停止/誤入力/重複ID/パスワード停止、旧形式パスワード、POST/Ajax失敗、OAuth、remember-me、RP別登録、管理委譲grant/期限/再委譲禁止を確認する。ログイン直後だけでなく次の管理リクエストとDSP境界でも検証する。userの独自項目・鍵・epochを移行前後で照合する。

大部分の共通化を目指す場合はこの二層案を推奨する。フォーム認証のprocess導入だけを先行することも可能だが、その時点では `login_ok` とセッションガードの重複解消は未完了として扱う。
