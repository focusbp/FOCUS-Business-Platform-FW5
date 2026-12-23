## 2026-12-23 画像APIのPHP 8.5互換性

- 利用者の削除指示により、OpenAiImageEditorのfinallyから非推奨のcurl_closeを除去し、オブジェクト解放へ変更。成功した画像応答や元のAPIエラーを後処理の例外で上書きしない。
- 専用検証アプリの厳格エラー設定で成功・HTTP 401/429/500・不正JSON・通信失敗の6ケースとハンドル解放を確認。既存の画像補完・失敗時の後片付け試験も成功。通信は模擬応答のみで、実API呼出し・費用発生なし。利用者承認により93fd077を通常4配布先へ本番反映し、全処理正常終了・対象ファイル一致・Apache稼働と報告元アプリの実行先一致を確認。Task 5570の本番生成失敗との直接一致は未確認で、受付解除・再生成は行っていない。コメント18717に確認結果と未確認事項を引き継ぎ、状態17から0へ戻して通常の事前チェックを再開。

## 2026-12-21 FFMのselect全件走査を高速化

- IDX候補がない場合に固定長レコードを末尾からまとめて読み、条件に合う行だけを全列展開する。公開APIと保存形式は維持。件数上限での終了時には次の逆順読み込み位置を復元する。
- 索引なし10万行、5列、7回の中央値で整数完全一致100件は336msから26ms、文字列完全一致1件は352msから65ms。末尾1件で終了する場合は約14µsから16µs。6条件の結果と順序が変更前と一致。
- 専用検証環境でブロック境界・カーソルの回帰試験、索引・過去版比較、異常系20件、DSP関連1,000件を確認。過去版比較は当時のFFMインターフェースを使用するよう修正。本番未反映。

## 2026-12-16 Webプッシュ通知とPWA

- FBP共通の通知登録・解除、配信キュー、予約、履歴、PWA設定を追加。[導入手順](.agents/skills/fbp-web-push/SKILL.md)を参照。個別アプリへの導入・本番配布は未実施。
- 専用検証環境のChromeでテスト通知を実受信。隔離データで再試行・購読失効・定期実行を確認。スマホ実機は未検証。

## 2026-12-15 メール送信のCc・Bcc指定

- Controllerの送信4メソッドにcc・bccオプションを追加。従来の配列宛先はBccのまま維持。コピー指定時は送信前に宛先を検証し、To、Bcc、Ccの順に重複を除外する。
- 隔離テストで52項目とローカルSMTP受信5通を確認。外部送信・本番配布は未実施。

## 2026-12-12 異なるプロジェクトのバックアップ復元

- 復元ZIPのプロジェクトコード不一致を拒否から確認画面の警告へ変更。バックアップ元・復元先コードと上書き注意を表示し、復元を続行できる。不正な種別・欠落したコード・不正JSONは拒否し、ユーザーデータと設定の既定保持を維持。
- 専用検証環境の隔離ZIPで一致／不一致の確認から復元、不正ファイル拒否、保持条件、警告と復元ボタンのテンプレート描画の22項目、PHP構文を確認。

## 2026-12-10 旧Smarty 4.3.1の撤去

- 利用者の指示で未使用の旧同梱版を削除し、cfb977fを通常配布先4台へ反映。89アプリで現行5.9.1のみを確認。互換性23項目と本番入口の疎通が成功。過去の検証スクリプト3本の旧参照は再利用前の追従事項として記録。[詳細](dependency-security-update.md)。

## 2026-12-10 依存ライブラリのセキュリティー更新

- Smarty 5.9.1、PHPMailer 7.5.0、Parsedown 1.8.0へ更新し、日付プラグインと構造化Markdownを適合。互換性・メール・表示検証が成功。承認後fef1c98を通常配布先4台へ本番反映し、89アプリの配置版一致と対象アプリの公開・ログイン入口を確認。[検証範囲](dependency-security-update.md)参照。

## 2026-12-09 標準画面の一覧表示準備

- standard_screen_classのprepare_listで検索・認可後のメイン一覧に関連情報の表示専用列を追加できるようにした。行構成・既存値の変更と項目名の重複を拒否し、未設定時は従来の描画を維持する。子一覧・カレンダー・Excel一覧は対象外。専用検証アプリの一覧拡張テストで確認。利用アプリの対象サーバーへ本番配布し、実際の管理一覧の列表示を確認。

## 2026-12-09 銀行APIの期限超過・更新不可時の削除

- 期限超過したaccess tokenの現用DB上書き削除とCLI専用の無通信cleanupを追加。更新のHTTP 400/invalid_grantではaccess/refreshを消去し、一時障害・設定エラー・タイムアウトではrefreshを保持する。FFMの削除印に依存せず、並行cleanupと更新が最新grantを破壊しないことを隔離実FFMで検証。
- 公開OAuth仕様にrefresh期限がなく、利用者にも追加資料は未到着。access期限からrefresh期限を推測しない。全トークンの期限削除完了・Sec-37充足とは扱わず、銀行への期限確認を残す。[仕様](gmo-aozora.md)参照。
- 330ec9cを対象本番へ反映し、変更2ファイルの編集元一致と公開画面・管理APIの正常を確認。既存アプリのcron定義とは別に10分間隔のCLIジョブを設置し、app_checkで内側の成功を含めた手動実行を確認。今回は削除対象0件で、銀行実通信・振込試験は実施していない。

## 2026-12-09 銀行APIの暗号化保管

- Client Secret・sunabar・OAuthトークンをAES-256-GCMで保存し、サーバー環境設定から外部鍵ファイルを参照する実装を追加。鍵・パス・改ざん・環境/項目差で失敗すると銀行通信しない。既定パスや平文利用へのフォールバックはない。固定fmtの保存領域を拡張し、設定画面・連携設定APIとCLI限定移行を対応。
- 専用検証アプリの実FFM・模擬HTTPで、旧形式移行・暗号文・鍵更新・拒否・二重送信防止・並行実行を検証。設定APIの実DSPでも最大長・空欄保持・削除を確認。対象本番へ947d40fを反映し、外部鍵配置・open_basedirの限定許可・定期処理の環境設定・CLI暗号化/復号と許可外拒否を確認。本番の対象秘密値は未登録0件。期限超過時削除、本番OAuth実接続と旧バックアップ調査は別の残件。[仕様](gmo-aozora.md)参照。

## 2026-12-03 Smartyの改行表示ルールをSkillへ追加

- アプリ側に残っていた`escape|nl2br nofilter`による未エスケープ出力を受け、テキスト表示の共通参照を追加し、公開ページ・Original Screen・ダイアログの各Skillから案内。文字保持は`escape:"force"|nl2br nofilter`、既存brの改行化はpublic_text、Markdownは安全モードを使い分ける。対応範囲リストも参照先を更新。
- 通常escapeが自動エスケープ有効時に省略される生成コードと、force指定による保持を確認。3 Skillの形式検査と差分検査が成功。ドキュメントのみの変更で、共通framework実装・本番配布は変更していない。

## 2026-12-02 PHP 8.5厳密設定での管理ログイン・サポートSSO通信

- ManagedLoginHttpとProjectSupportSsoClientのcurl_closeをfinallyでのオブジェクト解放へ変更。PHP 8.5で非推奨となった呼出しが、厳密エラー設定のアプリで通信成功後に例外化して認証を中断していた。署名・許可照会・単回券・CSRF・ユーザー確認は変更しない。
- 専用テスト環境から実HTTPSのcapabilityと署名付きSSO checkで、修正前の両非推奨例外と修正後の成功を確認。管理委譲の既存38項目も成功。報告元の本番サポート失敗をブラウザーで再現済み。既存修正を含む06dd4a3の通常配布後、報告元と管理アプリの本番コード全3,235ファイルが最新ソースと一致することを確認。本番管理メニューからサポートへの認証往復と再読込みが成功した。通常マスターによる委譲ボタンの実操作は未確認。

## 2026-12-02 公開URL・テストメール変更の本番リリース

- 利用者の承認により5654fedを通常の共通配布先全3サーバーへ反映。標準配布と82環境の設定ファイル再生成が正常終了。公開URL Format、ノート内部名の禁止リスト、テスト時のメール抑止・ログ保存を含む。
- 既存5アプリの本番フォーム表示、nakadaの管理ログイン表示、6アプリの管理入口と共通JavaScriptの一致を確認。nakadaは本番RewriteのQSAと共通PHPの一致を読み戻し確認し、別途アプリリリースは行っていない。本番のフォーム投稿・実メール送信は未実施。pitdesignの独自ルーティングとサイト移行は引き続きテスト段階。

## 2026-12-01 既存6アプリのフォーム回帰確認

- メール抑止とURL Format反映後、既存5アプリの公開フォーム投稿・保存・完了、外部フォーム1アプリの入力検証を確認。メール7通は未送信ログとして保存。検証データは削除した。詳細は [公開URL Formatの実装記録](url-format-implementation.md)。
- nakadaに残っていた旧Rewrite設定のクエリ欠落をテスト環境の標準設定再生成で解消。本番の確認・反映は未実施。

## 2026-12-01 テストサーバーのメール送信をログ保存へ変更

- Controllerの送信4メソッドをtestserver=trueで抑止。SMTP設定にテスト専用ログディレクトリを追加し、展開済み本文・宛先等を非公開JSONとして保存。本番送信と既存の例外契約は維持。設定画面のテストメールにも未送信を表示。
- 隔離検証で37項目、テスト側のSMTP接続0件、本番判定の4メソッド・BCC・SMTPエラー処理をループバック受け口で確認。外部メール送信・本番配布は未実施。

## 2026-12-01 公開URL Formatのアプリ別切替

- 固定アプリクラスとdefault/custom設定、Default委譲、公開領域の内部振り分けを追加。fbp以下は既存処理。同期・配布の固定ディレクトリ対応を追加。検証と適用範囲は [実装記録](url-format-implementation.md)。本番未配布。

## 2026-12-01 ノート内部名の禁止リスト

- `lib/NoteName.php` に検索用コメント付きの共通禁止リストを追加。`url_formater`・`rewrite`・`routing` の新規作成と変更先指定を画面・CLI・MCP向け作成処理で拒否する。表示名と既存同名ノートの設定更新は維持する。
- 専用テスト環境で36項目を確認し、CLI拒否後のノート定義不変も確認。本番未配布。URL Formatのカスタマイズ機構は別途設計中。

## 2026-12-01 Web移行の取得方針を外部読み取り中心へ統一

- Skillの基本方針を、公開API・サイトマップ/RSS・HTML等による外部読み取りから着手し、不足する下書き・非公開記事・素材等を必要な資料で補完する形へ統一。FTP・管理画面ログイン・エクスポート提出を着手の前提にしない。提供済み資料と利用者指定の方式は尊重し、関連手順と対応範囲リストも揃えた。

## 2026-12-01 素材404による管理メニューの初期表示消失

- カスタム404を設定したアプリで、管理画面の画像要求が404になると公開ページ描画が初期表示命令を上書きし、左メニューが出なくなる問題を修正。Fetch Metadataの素材要求と明示的な非HTML Acceptを除外し、通常のページ移動・HEAD・旧クライアントの互換性を保持した。
- 同期した専用検証環境で30項目と管理メニューの初期表示を確認。元の実装では素材要求の回帰試験が失敗することも確認した。報告元のテスト環境で左メニューと通常のカスタム404を確認。本番配布は未実施。

## 2026-12-01 Web移行ツールのHTML補完と収集効率

- API記事がある場合も、APIに含まれない取得済みHTMLをレビュー用snapshotへ追加する。観測した転送先・別名URLで重複を除き、描画後DOMを優先。本文抽出と公開前レビューは引き続き必要。
- ページを優先収集し、大容量素材は保留して明示再開する。素材を応答の種類でも判定し、転送先の重複取得を減らす。404/410と一時的な失敗を区別し、保留・欠落・外部素材/リンクを要約する。欠落を残したまま完了とはしない。
- ローカルHTTP・実ブラウザーの19試験で、補完・重複排除・保留/容量上限・再開・欠落分類・通信なし要約・外部POST拒否を含む既存フローを確認。既存案件の原本でも読取り専用の候補比較を行い、原本ハッシュ不変とHTML補完を確認した。サイト本番データは変更していない。

## 2026-12-01 パスキー登録URLの初回アクセスでセッションが切れる問題

- 有効な登録URLでprepareRecoveryに成功しても、windowID Cookieがない初回訪問では描画前のHTTPリダイレクトで別windowが選ばれ、登録用grantが見えず無効URL扱いになる問題を修正。Controllerが選んだwindow IDを、アプリ範囲のSecure・SameSite=Lax・JavaScript可読のセッションCookieとしてリダイレクト前に保存する。トークンの消費・旧鍵失効・ログインセッションの発行条件は変更しない。
- 専用検証アプリの実FBP入口で修正前の403を再現。修正後はCookieなしから登録画面、再読込、実WebAuthn登録、パスキーログイン、使用済みURL拒否まで成功。仮ユーザーと鍵は削除。既存の署名・期限・RP/origin・再利用・パスワード停止・競合の隔離試験も成功。
- 0c3df04を新規登録の対象配置先へ限定して本番反映。利用者に届いた既存URLをCookieなしで開いて登録画面のHTTP200・トークン除去を確認した。他の通常配布先への全体配布はこの対応では行っていない。

## 2026-12-01 新規プロジェクト初期設定の停止と再開

- 公開トップのHome登録で参照渡しのinsertへ配列を直接渡していた不具合を修正。変数を渡し、既存の公開ページ登録は保持する。
- 管理者・設定の保存後に停止した場合は、元の管理者ID・パスワード・プロジェクト・ルートが一致し、htaccessが未生成のときだけ不足する公開ページ登録とファイル生成を再開する。既存管理者・設定は更新しない。
- 専用検証アプリの隔離CLIで、新規作成、元のエラー再現、途中再開、資格情報・設定の不一致拒否、既存データ保持、完了後の重複拒否、独自ルートを確認。
- 09d0354を通常の共通配布先すべてへ反映。作成途中アプリのhtaccess未生成で一度配布が停止したため、正規の作成入口で初期設定を再開してから未完了の配布先を再実行し正常終了。各配布元CLIのハッシュ一致と、対象アプリのHome登録1件・構築成功を確認した。

## 2026-11-25 本番システム設定の未変更項目の保存

- 言語だけを変更した全フォーム送信で、本番の未変更転送設定やrobots改行差分がリリース対象変更と判定される不具合を修正。転送設定は既存行と同じ既定値を補った実効値で比較し、未作成の転送行は作らない。ブラウザー由来のCRLF/LFだけの差分を除き、保存済みの保護値を維持する。
- 専用検証アプリの実設定保存・FFMによる隔離29項目と、既存のリリース定義保護101拒否操作を確認。言語保存、未作成・リリース済み転送設定の保持、転送/404/robots/SSLの実変更拒否、開発モードの変更許可を検証。実行時権限と本番の定義保護は緩めない。

## 2026-11-20 サイト移行の手順共有とAPI取込み

- 利用者の修正版に合わせ、7手順の初回テンプレートへ「お客様作業／AI作業」を明記。TTL120秒は奨励事項とし、未実施でも移行全体を止めない。DNS変更後の完了返信・一致確認からSSLへ進む役割分担と、SSL設定中の一時不通の可能性を明示した。
- 初回案内を利用者承認済みの7手順へ統一し、TTL120秒を最初に案内する。【旧サイト表示中】、DNS切替中の一時不通の可能性、SSL設定中、新サイト表示中を区別。AIも同じ番号で作業し、非公開の工程表と既存進捗CLIに現在地・証拠・顧客待ち・投稿済みコメントを保持し、再開時に照合する。
- 移行Skillに管理APIによるテキスト・分割添付取込みと、初回顧客コメントの説明例を追加。FBP本番へのコード・データ取込み、顧客の目視確認、独自ドメインの事前設定をDNS切替より先に行う流れを共有する。DNS一致が必要な証明書発行は切替後とし、noindex・本番配置・DNS切替の許可を区別する。
- Skill形式、参照リンク、既存のドメイン設定手順との整合を確認。文書のみの更新で、案件への投稿や本番配布は行っていない。

## 2026-11-20 マスターログインのテスト環境API応答

- ログイン不要の処理でも`stop_res`を尊重し、独自応答の後に通常JSON応答を追加しないよう修正。テスト環境の委譲ログインAPIでDBデバッグJSONが連結され、発行元が応答を解釈できない問題を解消する。
- 検証専用アプリとapp-vtのテスト環境へ反映し、不正券のHTTP 403応答に追加JSONがないこととPHP構文を確認。既存の委譲ログイン38項目が成功。初回はテスト環境のみ反映。
- 横断修復では、設定欠落・古いframework・本番Developer Modeの設定判定も修復した。利用者承認によりb850ea8を共通配布先全3サーバーへ標準配布し、全79本番配置の主要4ファイル一致とApache稼働を確認。本番77入口・テスト61入口で受入有効・不正券の403拒否・追加JSONなしを確認した。独自認証・二段階認証の2アプリは標準委譲対象外。設定ツール13テストとapp-st権限制御10項目も成功。通常マスターによる実ボタン操作は未確認。

## 2026-11-18 索引再構築中の実行時間制限

- `rebuild_indexes()`の構築区間だけPHPの時間制限を解除し、正常終了・走査例外・dirty印の作成失敗でも元の設定へ戻す。元から無制限とIDXなしも維持。DB排他・索引形式は変更しない。
- 専用検証アプリで構築中0・元の制限とカーソルの復元・失敗後の再構築・検索結果・業務データSHA256一致を確認。利用者の指示でc53bcceを標準の共通配布先全3サーバーへ本番反映し、スクリプト正常終了・各配布元のハッシュ一致・PHP構文・Apache稼働を確認した。

## 2026-11-17 ログイン画面のパスキー移行案内

- 利用者指定の「2026年11月末でパスキーに完全移行します。今月中にパスキー登録とログイン確認をお願いします。」を、パスキーログインリンクの直上へ追加。FOCUS2独自ログイン側も同じ文面に揃えた。
- テスト環境の実ブラウザーで両方のPC幅・スマートフォン幅の文言一致、リンク上の配置、横はみ出しなしを確認。案内文だけの変更で、認証方式の自動切替は含めない。
- 55bb17eを標準配布手順で対象全3サーバーへ本番反映し、全処理の正常終了を確認。FOCUS2もr1115を共通コード利用先17環境へコードのみで配布成功。本番の共通版・FOCUS2本体・派生環境で、指定文の一致、リンク直上の配置、横はみ出しなしを実ブラウザーで確認した。

## 2026-11-17 パスキーのログインリンクで登録画面になる経路

- ログイン済みセッションが残った状態でログイン画面の「パスキーでログイン」を開くと、汎用パスキーページが登録画面として表示される経路を確認。ログイン画面のリンクとパスキー専用アカウントへの転送にview=loginを明示し、登録・管理用の入口は維持した。
- 隔離した実Controller/FFM/Smartyで、認証済みセッションを残したログインリンク、パスキー専用の転送、実ページが登録ではなくログイン用ボタンを表示することを確認。利用者指定の本番アカウントは、既存パスワード・登録済み鍵・認証世代を保持してパスワード併用へ復帰済み。
- 7266dd7を対象全3サーバーへ標準配布し、全処理の正常終了を確認。報告先の本番ブラウザーで、ログイン済みセッションを残したままログイン画面のパスキーリンクを開き、登録ではなくログイン画面になることを確認した。

## 2026-11-17 新規本番アカウントの基本画面で定義保護エラー

- 標準メールのaccount_createdが未登録だと基本画面が本番で自動登録し、リリース定義の保護エラーでログイン後の表示が停止していた。基本画面での初期化を開発環境だけに限定し、本番では既存メール定義を参照・更新しない。
- 報告先の本番ブラウザーで再現。隔離した実FFMと実base::pageで、本番の未登録・登録済み保持、開発環境の初期化・独自文面保持、本番直接更新の拒否を16項目確認。ログイン認証と本番定義保護は維持する。
- 8d7f3f8を標準配布手順で対象全3サーバーへ本番反映し、全処理正常終了と配布元base.phpのハッシュ一致を確認。報告先の本番ログイン・基本画面HTML表示・再読み込み成功と、初期テンプレートが未登録のままであることを確認。

## 2026-11-16 共通フレームワーク本番配布完了

- 利用者が混在変更を承認し、マスターログイン・本番設定直接更新禁止・cronログ分離と配布時再生成修正をe2751abで配布。対象全件の正常終了と主要3ファイルの一致を確認。管理アプリの配布と本番マスターログイン有効化は別途必要。

## 2026-11-16 フレームワーク配布時の設定ファイル再生成

- 本番の設定直接更新制限により配布処理の再生成が停止したため、専用CLIコマンドに限り既存設定からのルートファイル再生成を許可。通常の画面・API・FFM更新制限は維持する。18種類・96拒否経路と通常配布の回帰検証に成功。

## 2026-11-15 本番のリリース対象設定を直接更新禁止

- ReleaseDefinitionPolicyへ配布対象リストを共通化し、Production Modeでノート・定数・画面・DSP・cron等のFFM更新を拒否。DB APIは403と英語のテスト変更→リリース案内を返す。参照・業務データ・MCP認証状態・通常配布は維持し、配布フラグOFFでも直接変更は許可しない。
- ノート削除時のデータ退避、公開アセット操作、生成fmt・ルートファイルの再生成は副作用前に拒否。通常の本番システム設定保存ではルートファイルを再生成せず、関連項目の変更だけを拒否する。cron実行ログは配布対象外へ分離し、既存ログは一覧の補完として保持する。
- 専用検証アプリの隔離テストで18種類の設定・96拒否経路、テストでのCRUD、本番での参照・業務更新・cronログ保存/表示・通常配布を確認。既存DSP配布試験とExcel配布27項目も成功。本番未配布。

## 2026-11-12 管理画面から公開ページのリンクを取得

- 続く利用者承認で93390c8を対象3サーバーへ本番リリース。混在していたCSRFエラー時のログイン画面遷移・Skill変更も含めて承認済み。全処理正常終了と各配布元主要11ファイルのSHA256一致を確認。app-imaieの代表4入口を本番・テスト台帳へ登録し、本番管理メニュー・4件のコピー全文一致・別タブ表示を確認した。
- 左メニューのノート一覧直下に「公開ページ」を追加。台帳の有効なページをダイアログに表示し、URL全文の別タブ表示・コピーに対応。現在の利用者に表示できるページが0件なら見出し・リンクとも非表示。
- ページごとに管理リンク表示、admin/user表示権限（未設定は両方）、個別パラメータの要否を設定。公開サイトのメニュー・公開ページ自体の認証とは独立。既存の権限未設定登録は両方へ表示し、未登録ページは別途登録が必要。台帳の編集では既存のテンプレート・公開メニュー順・補足等を保持する。
- 公開ページ作成Skillで入口の台帳登録と重複回避を必須化。通常のアプリリリースに台帳を追加。台帳・リンク一覧をDSPの管理チャネルとして扱い、公開ページ本体のチャネルは維持。
- テスト環境の実ブラウザーで追加・編集・権限値の検証、admin/userでの一覧差・0件時の非表示、コピー全文一致・別タブ表示・コピー拒否時の案内・スマートフォン幅を確認。隔離環境で台帳のリリース収録・展開、CLIで既存メタデータ保持を確認。検証用登録・利用者は削除。本番未反映。

## 2026-11-11 管理画面の操作確認失敗時の遷移

- CSRF検証失敗時は操作を拒否したまま、再操作案内の代わりにログイン画面へ遷移。Ajax・ダウンロード・通常フォームに適用。

## 2026-11-11 管理側標準画面の認証付き添付配信

- 管理側Standard Screenだけ、画像・添付のURL生成をセッション/閲覧権限付き配信へ接続。公開側・独自画面・旧暗号化URLは維持し、標準画面のHTMLへ旧path tokenを出さない。別作業のフォーム表示準備フックとも接続した。
- 専用テスト環境で6画面、画像拡大、日本語名の実ダウンロード、非表示/読取り専用、未ログイン401・ID改ざん404・公開側維持を確認。同一データで画像・添付リンクの寸法と文言が一致。単体/実認証/FFM/DSP/隔離HTTP80項目も成功。[設計・検証範囲](authenticated-attachments-design.md)を参照。本番未反映。
- 続く利用者承認に基づき6559e9dを配布対象3サーバーへ本番反映。別件のSSO再認証後復帰も含むことを説明し了承を得た。リリース正常終了、各配布元の主要13ファイルのハッシュ一致、本番の新配信の未ログイン401/no-store・ログイン画面200・旧画像配信入口のPNG応答を確認。SSOの本番での再認証からの一連操作と、各業務アプリの全画面は今回再検証していない。

## 2026-11-11 管理画面添付の認証強化と外観互換の設計案

- 初回対象を管理側のStandard Screenに限定することを利用者が確認。標準画面のHTML/Ajax等に旧暗号化path URL/tokenを出さず、セッション・閲覧権限付きの新経路を使う設計へ確定。公開側・独自画面・過去URLは維持し、標準画面からのURL露出削減を到達点とする。実装は未実施。
- 続く利用者提案により、初回は管理用の認証付き配信を別経路で追加し、公開側・既存暗号化URLは維持する方針へ変更。同じファイルの旧URLが有効なら完全非公開にはならない点を明記。61プロジェクトの静的横断一覧を[検索結果](attachment-url-inventory.md)へ保存した。
- Task4982を契機に、暗号化URLによる取得とログイン・閲覧権限の違いを整理。標準添付の外観・操作を維持し、取得時の認可と旧URL等の迂回経路を保護する案を作成。公開用途と未分類の既存ファイルを区別し、アプリ別に段階移行する。
- [設計案と外観への影響](authenticated-attachments-design.md)を参照。今回は設計のみ。実装・画面比較・同期・本番反映は行っていない。

## 2026-11-11 標準フォームの表示準備カスタマイズ

- standard_screen_classにprepare_add/prepare_editを追加。StandardScreenFormで描画ごとの選択肢・表示名・初期値・非表示・読取り専用を調整できる。通常・子ノート・単一レコードに対応し、保存済みの除外対象選択肢は既定で表示を維持。idと子ノートの親IDは保持し、定義を永続変更しない。
- 非表示・読取り専用はチェックボックス配列も含めhidden入力で値を保持する表示制御。秘密情報の秘匿・権限・保存値の検証を代替せず、実行側のadd/editで再検証する。Skillにprepare関数別テンプレートと適用範囲を記載。
- 専用検証アプリで既存CRUDの回帰とフォーム表示によるデータ・定義の無変更、通常・子・単一の描画を確認。ブラウザーで選択肢除外、保存値の表示維持、非表示・読取り専用、改ざん値の拒否と修正後の保存を確認。検証用データ・定義は削除。本番反映・業務アプリへの適用は未実施。

## 2026-11-11 標準画面の実行処理カスタマイズ

- ノート設定にstandard_screen_classを追加。推奨名は`<tb_name>_customize_standard_screen`。add/edit/deleteをサーバー内で同期実行し、未実装の操作は標準処理。設定済みクラスの欠落・不正は書込み前に拒否する。通常画面・子ノート・単一レコードに対応し、複製・Excelセル更新・API等は別経路のまま。
- StandardScreenActionで標準処理への1回の委譲、現在レコード取得、完全上書き後の表示更新・post_action_class、標準再帰削除を提供。標準画面Skillに呼出し契約と関数別の標準委譲／完全上書きテンプレートを追加。
- 専用検証アプリでディスパッチ20項目と実DBのCRUD・拒否時無変更・設定なし／操作未実装時の復帰・クラス欠落・後処理1回・子ノート・単一レコードを確認。ブラウザーでノート設定欄、拒否時の入力保持、再送成功時のダイアログ終了と保存値を確認。PHP構文・Skill検証も成功。検証用定義・レコードは削除。本番リリース・既存案件への適用は未実施。

## 2026-11-11 標準画面の旧Custom Events案内を調査

- ローカルのアプリソース61件（PHP/TPL 4,867ファイル）と共通・その他プロジェクトを横断調査。`_before_delete()` のアプリ実装・共通からの呼出しは見つからず、旧Custom Events説明だけが残っていた。説明内のafter系イベントも実装済みと扱わない。本番だけの未同期コードは未確認。
- 標準画面Skillに旧案内と現行の認可・DSP・保存後処理の区別を記録。事前検証の統一拡張は未実装の検討案。機能コード・環境同期・本番反映は行っていない。
- 続けてpost_action_classを調査。通常標準画面では書込み・添付処理後の後続Ajaxであり、事前拒否・入力保持・ロールバックには使えない。更新前後情報を使う集計・関連更新とは用途を区別する。Excel同期経路も書込み後であることを確認。

## 2026-11-10 サポートSSOのセッション再認証

- 別保守としてSSO開始入口の管理セッション検証と、ログイン成功後のサポート復帰を追加。復帰先はアプリごと・期限付き・一度限りの固定内部ルート。認証済み管理者と案件の再検証は維持し、必須パスワード変更後も継続する。
- 専用テスト環境と管理アプリのブラウザーでサポート側だけの失効時の自動復帰、両方失効時のログイン案内とログイン成功後の復帰を確認。戻り先の境界試験、既存管理セッション試験、ワンタイムログイン26項目を確認。本番リリースは利用者の保留指示を維持。詳細はproject-support-sso.md。

## 2026-11-10 連携設定保存を入力項目だけに限定

- Task4970の設定反映失敗を受けた別の共通保守。連携設定保存がシステム設定全行をsave_settingへ渡し、無関係な項目の正規化を固定DSPが拒否する問題を修正。連携設定の明示された項目だけを部分更新し、固定DSPの制限は維持する。
- 専用テスト環境の実FFM・固定DSPを使う隔離試験でキー更新、無関係な設定の保持、空欄維持、削除、重複要求、対象外項目の拒否を確認。固定DSPの既存試験とPHP構文確認も成功。顧客の秘密値や失敗済み依頼の再送は使用していない。
- 承認に基づき1037855を共通配布対象3サーバーへ本番反映し、全体正常終了と配布元ハッシュ一致を確認。Task4970のテスト・本番で現在と同じAPI URLの部分保存が成功。両環境のAPIキー未登録を確認し、設定案内を再発行して設定待ちへ戻した。秘密値の再入力後の反映・外部API実行は未確認。

## 2026-11-09 標準一覧の行ボタン操作で行を選択

- 行ボタン領域のクリックを行選択の対象に含め、標準操作・追加行ボタンの操作時も対象行を青く表示する。項目内リンクや入力部品の除外は維持。
- 専用テスト環境へ同期。同期済みJS・CSSと一覧構造を用いたブラウザー検証で、ボタン内部アイコン・リンク形式の行ボタン、選択保存と復元、操作イベントが1回だけ実行されること、入力部品の除外を確認。実管理画面でのダイアログ実行は未確認。
- 承認後、framework bb865c2を全配布対象3サーバーへ本番反映。リリース正常終了と、各サーバーの配布元JSが編集元とSHA256一致することを確認。本番画面の実操作は未確認。

## 2026-11-08 管理認証から業務DSPの再帰を除去

- Task4927の調査を受けた別の共通保守。セッション検証中に業務userのDSP付きDBを開くと認証確認へ再入して拒否される経路を再現。検証をuserのid/statusとidentityのepochの読取りに限定し、認証専用の最小読取りでは業務DSPを評価しない。通常のCRUDは既存DSPを通し、アプリ側に認証例外を増やさない。関係DBを先に開き、認証状態は新規作成しない。
- 実Controller/FFMで有効セッション、失効・無効・削除ユーザー・identity欠落の拒否、通常のuser読取り拒否、認証専用読取りの範囲外拒否、DSP内DB禁止と独自認証維持を確認。app-certificationの実ポリシーで再現が解消し、テスト環境の実ログイン・管理トップ表示とワンタイムログイン26項目も通過。旧アプリDSP一括試験はfixtureが現行の認証境界に未対応のため完了扱いにしない。
- 承認後、9986a4dを全配布対象3サーバーへ本番反映し、リリース正常終了と各配布元の修正3ファイルのハッシュ一致を確認。app-certification本番の既存管理者ログイン・管理トップ表示に成功し、確認後もServerError678は4件で増加なし。独自アクセスガードがあるためワンタイムログインは対象外となり、通常ログインで確認した。アプリのDSP条件・ユーザー認証設定は変更していない。

## 2026-11-08 3D Canvasの素材・部品と影・AO・照明

- `lib/3dcanvas/texture` に色・法線・粗さを備えたオリジナル素材5種、`parts_json` に汎用図形で構成した建具・家具5種、`docs` に一覧と利用方法を追加。登録素材専用の公開配信を使い、案件JSONには素材IDと展開済み部品を保存する。
- render／lighting、物体ごとの影参加、実寸UV、GTAOと柔らかい影を実装。旧JSONは従来相当の既定値で復元する。専用テストアプリで画像差・設定の保存復元、旧JSONとマウス操作、読込み取消しを確認。JSON・素材・部品の69項目と実FFM競合も確認。本番未配布。

## 2026-11-07 Task 4905: 認証不足を通常のログイン案内へ接続

- 管理画面のコンストラクタで保護DBを開いた際の認証不足を専用例外で区別し、管理入口で捕捉。通常の未ログイン経路と応答を共通化し、GETはログイン画面へ転送、POSTはlocation JSONを返す。言語更新の空応答とログイン後の復帰情報保持を維持。一般のDSP例外・非管理入口は対象外。FOCUS2の実ブラウザーで匿名メンバー検索POST/GETとログインフォーム表示、実Controller/FFMで失効・無効ユーザー拒否と判定中DB禁止を確認。利用者承認で295b88aを全配布対象へ本番反映。配布正常終了と各配布元の変更3ファイルのハッシュ一致を確認。発生環境の本番でも匿名メンバー検索POSTのログイン先応答、GET転送とログインフォーム表示を実ブラウザーで確認し、既存エラー件数の増加なし。

## 2026-11-07 管理認証とDSP判定の分離

- Task 4903の互換性障害を受け、標準認証の有効ユーザー/epoch確認を画面権限判定から管理入口へ分離。保護DBを開く前とDSP判定前にも管理認証を保証し、同一Controller内の同一ユーザー/epochだけ検証結果を再利用する。認証内部の専用スコープを除き未認証・失効セッションを拒否し、DSPのDB読取り禁止と独自loginの既存認証契約を保持。隔離した実Controller/FFMの境界試験、既存パスキー署名試験、受注アプリの互換性試験を確認。利用者承認で5fe837fを全配布対象へ本番反映し、正常終了と各配布元の変更4ファイルのハッシュ一致を確認。

## 2026-11-05 PDF保存ファイル名の検証を明確化

- PDF Skillの完了条件に実保存名（日本語・版番号・拡張子）の照合を追加。inline表示はビューアーの保存操作まで確認し、ヘッダーやテストの保存先指定だけで成功としない。Playwright Skillと管理側PDFサンプルの案内も揃えた。
- ChromeのPOST直接inline表示でURL由来の保存名になる再現結果と、認証付きGETへの303移行・実保存の検証例をPDF Skillの参照に記録。通常のattachment POSTと、本文だけの変更でブラウザー再実行不要の扱いは維持。Skill検証と差分の書式検査に成功。

# app-framework5 History

## 2026-11-03 公開URL案内にコピー付き共有テンプレートを適用

- 管理画面から公開URL・共有URLを案内する場合の標準share_url利用をdialog・public-pages・app-samples Skillに明記。通常の画面遷移は対象外とし、独自リンク＋入力欄による代替を避ける。
- ノート機能サンプルのURL案内と呼出し変数を正本へ統一。完了条件にクリップボード全文一致とURLを開く操作を追加。対象アプリでコピー・リンク・スマホ幅・拒否時案内を確認し、Skill検証も成功。

## 2026-11-03 公開フォームSkillのデザインと全エラー表示

- 公開フォームの標準参照を追加し、白いカード、タイトル直下のコメント、6pxの余白、共通サイズの青い主操作と左寄せの薄いグレーの戻るボタンを定義。全項目のエラーを同時に項目直下へ返し、ボタン上には共通メッセージを表示する。
- public-pagesの基本例とPublic Intake／ノート機能の配布サンプルへ反映。サンプルに案件固有の必須・口座形式ルールは持ち込まない。Skill検証、既存workflow処理テスト、PC／375pxの表示確認を実施。Skill資産の変更であり、顧客アプリへの追加配布は行わない。

## 2026-11-03 日付選択の年・月ドロップダウン

- 通常画面用と公開minimal用の基本CSSに、日付選択内の年・月ドロップダウン専用スタイルを追加。高さ36px・文字14px・1px枠・角丸・フォーカス枠を統一し、通常のselectには適用しない。
- 専用検証アプリで両CSSの幅1100px／375px表示と年・月変更後の日付選択を確認。両方で表示幅内に収まり、選択結果が2027/02/15となることを確認。framework 6b5f8a5で全配布対象へ本番反映し、3サーバーのCSS一致を確認。

## 2026-11-01 多対多突合・通帳CSVの再利用サンプル

- fbp-app-samplesへmany-to-many-reconciliationを追加。計上・入出金・中間関係・履歴の4ノート、双方の複数追加と個別解除、連結グループの計上／入金合計・差額表示、グループ詳細を備える。金額一致を保存条件にせず、元金額と表示用派生値を分離。
- 通帳CSVアップロード・プレビュー・確定、UTF-8／Shift_JIS、口座と銀行取引IDによる重複防止、出金保持・対象外化、任意の利息対象外化を実装。IDなし別ファイルの類似行は推測せず停止。銀行独自形式は変換ルールで対応する。
- manifest、導入スクリプト、フロー／DB文書、架空CSV、単体・実FFM並行テスト、ブラウザー検証を同梱。テストアプリで初回／再CSV取込、双方の追加・解除、分割・再追加、標準編集後の両側合計更新、PC／390px表示を確認。内部ノートの未使用CRUD画面以外に定義検査ERRORなし。検証レコードを回収。共通サンプルとテスト配置のみで、既存顧客アプリ・本番は変更しない。

## 2026-10-29 レイヤー画像の背景・ボタン表現

- compose_batchへpanelレイヤーを追加。塗り・角丸・内側の枠線・透明度・2色グラデーション・ソフトな影を設定できる。既存rect/arrowの描画は維持する。長いページはセクション別合成と最終組立に分ける手順を記載した。
- 専用検証で形状・枠・グラデーション・半透明・影・範囲外保持・不正設定拒否・二段階合成を確認し、既存図形と基本合成の回帰確認を実施。温泉ページ案の7セクション合成を目視確認。本番配布は未実施。

## 2026-10-29 本番で通信失敗の詳細ダイアログを抑止

- AJAX通信失敗時の「AJAX ERROR」詳細ダイアログをテスト環境だけに限定。本番では詳細画面を開かず、従来のデバッグ記録とPromiseの完了処理を維持する。失敗時も処理中・転送表示と待機タイマーを解除する。
- ブラウザーで応答なし・HTTP 500の各ケースについて、本番モードで非表示、テストモードで表示、Promise完了・処理中表示解除を確認。テスト環境へ反映済み、本番未反映。

## 2026-10-28 Excel由来ノートの標準一覧への移行同期

- 本番で検索＋一覧へ切り替えたExcel由来ノートのパターンを取り込む専用CLIを追加。同一ID・内部名と本番列定義・列順の一致を検査し、列設定・業務データを保持したままlist_typeだけを反映する。通常のDeveloper Modeの定義変更保護は維持する。列設定取得APIは検索＋一覧への切替後も既存設定を取得できる。
- 隔離した取込み試験（不一致拒否・再実行・列保持・通常更新拒否）と既存Developer Mode保護27項目、同期スクリプト4試験が成功。ff2d7b4を全配布対象へ反映し、設定再生成66件の成功と3台の配布コード一致を確認。初回の中断を完了扱いにせず、同じ版を再配布して正常終了を確認した。

## 2026-10-28 textarea表示のHTMLエスケープを修正

- Task 4736の調査で、自動エスケープ有効時の`escape|nl2br nofilter`が未エスケープ出力になることを確認。標準の一覧・確認表示を`escape:"force"`へ変更し、URLリンク付きtextareaにもリンク生成前のエスケープを追加。同じ組合せのcronログ・MCP説明・設定説明と、推奨記法のコメントを修正した。
- 専用テスト環境で修正前のHTML描画を再現し、修正後は標準テンプレート2種と関連表示の21ケースが成功。HTMLの無害化、改行・日本語・引用符・既存エンティティ・URLクエリ・空値の表示を確認。framework 999369eを全配布対象3台へ本番反映し、設定再生成66件の成功、各サーバーの配布元コード一致とApache稼働を確認。Task 4736のテスト環境にも同期し、修正完了コメントを投稿して自動実行を再開。アプリ機能全体の完了は別途検証する。

## 2026-10-27 PDFの日本語・英文混在時の折り返しを修正

- 共通MultiCellが、行幅超過時に以前の英文スペースまで戻って大きな空きを残す問題を修正。日本語の文字間も改行候補として扱い、新しい有効な境界を優先する。日本語の句読点・括弧・結合文字、英文の単語境界と明示改行を考慮し、表セルの描画・行高・改ページにも同じ処理を使う。
- 専用テスト環境で修正前の契約書前文の不自然な折返しを再現し、修正後は英文のみ／日本語／混在文／両端揃え／非Unicodeフォント／結合文字／表の複数ページ表示など150項目が成功。対象アプリの契約書レンダラーと最新データでもPDFを生成し、前文が行幅に沿って折り返されることを確認。framework 7c9afa0を全配布対象3台へ本番反映し、配布処理正常終了・設定再生成66件・各サーバーの配布コード一致を確認。利用者も本番PDFの整形改善を確認済み。

## 2026-10-25 公開minimal画面の通知スタイルを補完

- 公開minimal用CSSへ通知本文の余白20px・角丸10px・中央寄せを追加し、管理画面と同じ表示に統一。
- 専用検証環境のminimal CSSと対象アプリの公開画面で、通知の余白・角丸・中央寄せをブラウザーの計算済みスタイルと目視で確認。framework 7c9afa0でPDF折返し修正と合わせて全配布対象へ本番反映し、各サーバーのCSS一致を確認。

## 2026-10-25 タイトルコピー成功表示を吹き出しへ変更

- コピー成功時は全体通知ではなく、クリックしたタイトルのすぐ上へ矢印付きの「コピーしました」を表示。約2秒で消え、次のポインター操作・スクロール・リサイズでも閉じる。コピー失敗時の案内は維持する。
- 管理画面と幅375pxの公開minimal画面で、タイトル上8pxの配置・横はみ出しなし・実クリップボード内容一致・表示の重複なし・時間経過とダイアログを閉じた際の消去を確認。framework 6929f25を全配布対象へ本番反映し、本番配信コードでも実クリップボード内容一致・タイトル上8pxの吹き出し表示・自動消去を確認。

## 2026-10-25 廃止済み画面デバッグAPIの互換対応

- ServerError #670（公開予定画面）・#669（公開サポート画面）は、アプリ側に残るregister_screen_debug_context呼び出しとframeworkからの関数削除が原因。互換関数を復元し、リクエスト収集・セッション保存・ログ保存をせず空文字を返す。
- 専用テスト環境のmethod_callで空文字との一致とPHP構文を確認。framework b3b5704を全配布対象へ本番反映し、#670・#669の記録された公開URLがHTTP 200で画面を返し、未定義関数エラーが出ないことを確認。確認後も両エラーの最終発生日時・回数に増加なし。デバッグ情報の新規収集・保存は停止を維持する。

## 2026-10-25 ダイアログタイトルから画面名をコピー

- タイトルのクリック／Enter／Spaceで「[メニュー名->ダイアログ名]」をクリップボードへコピーし、結果を通知する。開いた時点のメニュー名を保持し、子ダイアログへ引き継ぐ。メニューがない画面は「[ダイアログ名]」とする。
- タイトル文字の選択操作では自動コピーせず、バーの余白からの移動を維持。Clipboard APIの失敗時は代替コピーを試し、コピーできない場合は手動操作を案内する。
- テスト環境で実クリップボードの内容一致、メニュー変更後と子ダイアログの文脈保持、文字選択・移動・キーボード・代替コピー・失敗表示・閉じる操作を確認。framework 9c80a6cを全配布対象へ本番反映し、本番配信コードでもタイトルクリックによる「[顧客管理->編集]」のコピーと閉じる操作を確認。

## 2026-10-25 ダイアログ移動ハンドルの修正

- タイトルバー全体の移動停止を訂正。タイトル文字と操作ボタンはドラッグ対象から除外し、バーの余白から移動できるよう復元。タイトル要素を文字幅に収め、文字選択と移動できる領域を分けた。
- 管理画面・公開minimal双方で、マウスによるタイトル文字選択、文字部分では移動しないこと、余白からのドラッグ移動、閉じる操作を確認。
- framework 8dd80caを全配布対象へ本番反映。本番配信コードでも上記操作を確認。配布中の一時的なCPU上昇と、配布終了後の負荷低下を確認した。

## 2026-10-25 画面デバッグ保存の廃止とダイアログタイトル選択

- screenshot_monitorアイコン、表示時のGET／POST等のデバッグ情報収集、画面IDの新規保存を廃止。旧capture入口はHTTP 410で拒否する。既存ログの認証付き参照は維持する。
- 共通ダイアログのタイトルから移動ハンドルを削除し、管理画面・公開minimal双方で文字選択できるスタイルへ変更。
- 専用テスト環境へ同期し、ブラウザーでタイトル文字選択・移動しないこと・閉じる操作・アイコン非表示・旧captureの410を確認。PHP／JavaScript構文確認済み。framework beaaf7cを全配布対象へ本番反映し、3台の配布ファイルのハッシュ一致と代表本番アプリの旧captureの410を確認。
- ローカルScreenLog取得スクリプトとtaskの呼び出し口・作業状況表示の登録も廃止し、共通手順の旧取得案内を削除。

## 2026-10-22 グラフ・vCard QR・Vimeoの再利用テンプレート

- 複合2軸グラフ／等間隔の回帰線、vCard 3.0のQR付きPDF、Vimeoのアップロード／紐付け／再生／確認付き削除をSkill資産へ整理。manifest、上書き拒否インストーラー、参照手順、READMEの生成指示を追加し、Dashboard・PDF・Mediaの各Skillから案内する。
- 45項目のオフライン検証と3件の導入・上書き拒否を確認。専用テスト環境で実グラフ描画、実ボタンのPDF取得、未ログイン拒否、QR復号と原文の一致を確認。Vimeoは初期拒否と所有者・版・nonce・HTTP失敗をモック確認し、実アカウントへの操作は未実施。既存アップローダーのブラウザーへのトークン送信と、組込み時に必要な認可・保存フックを明記した。

## 2026-10-22 タブ別セッションの保持上限

- 画面用のWID配下の配列を最大20件・シリアライズ容量合計4MiBを目安に整理。最終利用時刻の古い順に削除し、現在処理中の画面は保護。新規タブへの引継ぎ元はコピー完了まで保持。セッション共通キーとScreenLogの記録ファイルは削除しない。
- 削除済み画面からのappcon（ajax-link等）通信はアプリ処理前に止め、ブラウザー標準の確認ダイアログで再読み込みを案内。画像取得では削除済みの印を解除せず、通常のpage表示で解除。未保存入力は再読み込みで失われる。削除履歴は直近256画面に制限し、それ以前の画面まで厳密な失効判定は行わない。
- 単独で上限を超える現在画面は保持するため、容量上限は絶対保証ではない。session_start前の読み込みOOMや、画面外キーの肥大を復旧する機能ではない。古い既存データに利用時刻がない場合は保持順を使う。上限はWindowSessionの定数で定義。
- 専用テスト環境で最終利用順・件数/容量・現在画面/共通キー保護・削除印・再表示・履歴上限の8項目、PHP/JS構文、ブラウザーで削除済みAjaxの中断・確認ダイアログ・再読み込み後の解除を確認。テスト環境へ反映後、本番リリースの指示によりframework `2d9718c`を配布対象3台へ反映し、リリース正常終了とApache稼働を確認。本番代表アプリのログイン・メニュー生成・新クライアント配信に異常なし。

## 2026-10-21 一覧IDの日本語接頭辞

- 標準一覧のID接頭辞に日本語などのUnicode文字を許可し、64文字制限と空白・コロン等の拒否を維持。通常一覧・手動ソートの日本語表示、既存英字、非表示・クリア、CLI/UI保存・不正値拒否を専用テスト環境で確認。本番未反映。

## 2026-10-21 AI背景補完の共通化

- AI画像処理の呼出しをPHPのOpenAI APIとauto-taskのCodex画像編集ツールへ分離。auto-taskからAPIへ自動切替しない。背景補完は共通のマスク準備・候補合成で扱い、範囲外の画素保持、内側の境界混合、入力照合、新規出力を実装。
- 専用テスト環境で両経路・APIスタブ・CLI・拒否条件・一時候補の削除を確認。Codexの実画像編集でも文字除去と範囲外の画素差0を確認。背景の自然さ・境界は案件ごとに目視する。PHP APIのライブ通信と本番配布は未実施。

## 2026-10-21 文字本体の追加太さ

- 汎用画像合成の文字layerへbody_widthを追加。通常・太字フォントの字形を本体色で太らせ、縁取り幅を保って併用できる。既定0の出力互換、太さによる本体色の面積増加、太字フォント併用、領域超過と不正値の拒否を検証。

## 2026-10-20 汎用画像制作ツール

- 文字layerに袋文字（最大4重の色・幅指定縁取り）を追加。縁幅とアンチエイリアス端を含めた領域検査で文字切れを防ぎ、単色・二重縁・透過・不正入力拒否を検証した。

- 汎用画像合成を位置指定クロップ・注目点・余白・回転反転・日本語文字・JPEG/WebPの品質と容量指定へ拡張。比較一覧と設定テンプレートを追加し、案件専用コードなしで定型制作を再利用できるようにした。
- RGB ICC→sRGBはLittle CMSによる明示変換とし、未タグRGBはsRGBと仮定。CMYK/グレーICC・不足依存・文字はみ出し・達成不能容量は停止する。
- 専用検証アプリで既存合成の回帰、追加機能、同梱設定例、日本語描画、JPEG/PNGの実ICC変換、依存不足時の停止、容量不足時の掃除を確認。本番未反映。

## 2026-10-20 PNG処理のGD統一

- PDFへの16bit PNG埋込み時の外部convert実行を廃止し、GDで8bit以下のPNGへ正規化してメモリ上で解析。透過を保持し、変換用一時ファイルを不要にした。16bit精度・ICC色管理の保持は対象外。
- 標準画像リサイズはPNG入力をPNG形式で保存し、元画像のリサイズ・サムネイルの透過を保持。JPEGの既存出力は維持。
- 専用テスト環境で外部コマンド実行を無効化し、16bitグレー・RGB・透過グレー・RGBAのPDF生成、PNG形式・透過・上書きリサイズ、JPEG、不正PNGの拒否を確認。PDF解析も正常。本番未反映。


## 2026-10-20 画像エフェクトCLIの共通化
- frameworkに共通CLIを追加し、ローカルの起動スクリプトと旧Python入口を転送用ラッパーへ変更。描画・モデル・引数定義をframeworkに集約し、処理追加時の二重実装を解消した。
- 既存の処理名・主要引数・確認前停止・新規出力・支持具JSON照合を維持。色空間・ぼかし等はPHP/GDの仕様を正本とし、ICC変換は行わずsRGB化済みの確認フラグを用意した。
- 専用テスト環境で20処理のヘルプ、各種描画、合成・画素保持、設定再現、上書き・不正提案の拒否を確認。ローカル入口でもHEIC・モデル推論・旧Python入口との出力一致を確認した。

## 2026-10-19 画像ビューアーをホイール拡大・ドラッグ移動へ変更

- 標準ダイアログを画像専用の全画面ビューアーへ置換。初期は画面内に収め、ホイールでポインター位置を中心に拡大・縮小、左クリックドラッグで画像を移動。操作ボタンは閉じる「×」だけとし、閉じた後は編集画面と元のフォーカスを保持する。
- 専用テスト環境で一覧・編集・スマートフォン幅のホイール拡大縮小、拡大中心の保持、左ドラッグ移動、右ドラッグ無効、×で閉じた後のフォーカスとページスクロール復帰を確認。c6170d6を対象3サーバーへ本番反映し、正常終了・設定再生成60件の成功・主要ファイル一致と利用アプリのJavaScript／CSS配信一致を確認。

## 2026-10-19 標準画面の画像拡大モーダル

- 編集・一覧の保存済み画像クリックで、標準のモーダルを開く共通表示を追加。サムネイルからも本画像を読み込み、初期100%表示、拡大・縮小、画面に収める、縦横スクロールに対応。画像配信・保存の仕様は維持。
- 専用テスト環境で画像添付から一覧・編集での拡大表示、PC／スマートフォン幅のスクロールと倍率操作、Escapeで閉じて元画像へフォーカスを戻す動作を確認。be90ba7を本番配布し、対象3サーバーの正常終了と主要ファイル一致、利用アプリのJavaScript・CSS配信一致を確認。

## 2026-10-19 PHPからの本体マスク自動生成
- ImageEffects::createMaskを追加。PHPのデコード済みRGBを一時BMPとして渡し、Python標準ライブラリと同梱U2NETP・ONNX Runtimeで候補マスクを返す。推論資産のハッシュ、返却PNGの寸法・ハッシュを検査し、タイムアウト・空マスクを拒否。一時ファイルは成功・失敗時とも削除する。
- 専用テスト環境で実写真の推論、元画素保持、空マスク拒否、実行失敗・タイムアウト時の終了と掃除、既存PHP合成・HEIC・JPEG回転・PNGの回帰を確認。モデル・CPU runtime・ライセンスをframeworkへ同梱し、pipや外部画像APIを使わず動作する。
- 本番と同じopen_basedir制限下では、PHPによるアプリ外Python実行ファイルの存在確認を省き、配列形式のproc_openで起動して成否を判定する。ファイル参照制限は変更しない。
- 28fb4afを配布対象へ本番反映し、PHP CLI・open_basedir有効の条件で実写真からマスクを新規生成して合成まで確認。生成4.791秒、1080×1920 PNG・sRGB、配置・縮小後の本体内部192,984画素の差分0。Web画面の操作確認は含めない。

## 2026-10-19 PHP画像エフェクトライブラリ
- `lib/image_effetcts/ImageEffects.php` を追加。外部で用意した本体マスク・多角形を受け取り、背景、配置、支持具除外、接地影、足別の反射、照明、合成、PNG、比較画像、画素差分、設定JSONをPHP/GDで処理する。AI推論・外部通信・隠れた部品の復元は含めない。
- 既存HEICコンバーターとGDのPNG処理を利用し、入力ファイルを保持。ICC色変換は行わず、ICC付き入力にはsRGB変換済みの明示確認を要求する。既存のController画像リサイズ処理は変更していない。
- 専用テストアプリで実HEIC、JPEGの向き、PNG、設定、確認前停止、除去拒否、本体照明の変更検出、元ファイル保持を確認。フィギュア写真1枚をPHPで合成し、縮小後の本体内部192,984画素の差分0とPNG/sRGB出力を確認。本番未反映。

## 2026-10-18 Excel風ノート追加フラグの本番反映
- framework dea6167を対象3サーバーへ本番配布し、スクリプト正常終了・設定再生成60環境の成功を確認。配布元の追加ガード・メニュー処理・設定定義が検証済みソースと一致した。
- FOCUS2共通配布先17環境の「Excel風ノートの追加」をOffに変更し、全件の設定読戻しで確認。未設定の他プロジェクトは既定On。既存の全行表示の変更も承認の上で同時配布した。

## 2026-10-17 Excel風ノートの追加許可
- システム設定に「Excel風ノートの追加」を追加。未設定はOn、明示的なOffだけでメニューの＋を非表示にし、追加ダイアログと作成処理の直接呼出しも拒否する。既存ノートのデータ・列編集は変更しない。Developer Modeの追加禁止を維持する。

## 2026-10-17 スプレッドシートの全行表示
- Excel風画面の50行ごとのページ分割を廃止し、全行を表示する。ページ番号・総行数・前へ／次へを削除し、行番号は先頭からの連番とする。
- テスト環境で51行の全行表示・行番号1〜51・ページ表示なしをブラウザー確認。一時データは削除済み。本番未反映。

## 2026-10-05 ヘルパー関数のCLI確認
- `method_call`を追加。FBP初期化後にprivate/protected/staticを含む関数へJSON引数を渡し、任意の期待値を型も含めて比較する。出力と戻り値を分け、読込み・生成・呼出し例外や途中終了を成功とみなさない。共通実行部24確認、実CLI8確認と実アプリの時間変換3件を確認。fbp-cliに、一時PHPを自作する前に必要な確認だけCLIで行う手順を追加。

## 2026-10-03 キーワード横断検索のSkill導線
- ローカル入口ルールとfbp-cliからlocal-fbp-findへ案内を追加。ノート不明の文言・キーワード調査は短い横断検索、ノート既知はノート探索、ファイル既知は直接参照と使い分ける。結果取得後の全件再検索を避け、省略・未取得・検索範囲を確認する手順を追加。新規・更新Skillの形式検証に合格。

## 2026-09-30 アプリ独自flockの禁止とFFM排他の指針
- 利用者の指定に基づき、アプリ層の独自flockを禁止し、排他制御をFFMへ統一するルールをfbp-db Skillへ追加。必要なDBの事前オープン後に最新データを読み直して判定・更新すること、追加オープンによるロック再取得、共有ロックと排他ロックの違い、ファイル単位の範囲、原子性・待機期限の限界を明記した。
- テスト用の独立した2プロセスで、同一FFMファイルの排他、DBを逆順に開いても循環待ちを回避すること、再取得中は先に保持していたファイルへ他プロセスが入れることを確認。専用FFMの単純追加だけでは処理全体の排他を保証しない。Skill検証と差分検査に合格。既存アプリの置換・共通ランタイム変更・本番反映は未実施。

## 2026-09-28 プロジェクトサポート案内の配置変更
- 追加調整としてロボット・吹き出しの上余白を10pxに変更。テスト環境の両メニューで余白を確認。
- ホーム画面と左メニューのロボット・吹き出しを管理メニュー末尾の「システム設定」の下へ移動。プロジェクトサポートの表示条件を維持し、システム設定が非表示の場合は最後の表示項目の下に配置する。
- テスト環境で両メニューの配置と画像読込み、ホーム画面の見た目をブラウザ確認。本番未反映。

## 2026-09-28 共通OpenAIクライアントの不要な利用量保存を撤去
- フレームワークec2f1c1を対象全3サーバー・57環境へ本番反映。配布処理の正常終了と、各サーバー配布元のOpenAIクライアントのSHA-256一致を確認。本番での実API呼出しは未実施。
- テスト環境へ同期し、PHP構文・既存提供元テスト7件・既存処理テスト24件・メモリ上のトークン集計を確認。実API再呼出しと本番リリースは未実施。
- 現行ソースに保存先・参照元がないassistants向け月次利用量保存と、その呼び出し・専用回帰テストを削除。メモリ上のトークン集計とgetTokenUsageTotalsは維持。「一緒に作る」の独立した利用量記録には変更なし。

## 2026-09-28 変更影響に応じた検証・証憑の選択
- CLI・ブラウザの重複確認を避け、変更した結果に必要な方法を選ぶようSkillを統一。操作確認と画像を分離し、画面に影響しない処理・文言変更は原則画像不要、見た目は影響する端末・状態だけを確認する。
- 最終報告の短い確認結果を基本の証憑とする。重要な業務条件と明示依頼は維持し、軽微な変更で永続テスト・handoffを必須にしない。Skill検証と関連auto-taskプロンプト生成を確認。

## 2026-09-28 OpenAI利用量記録の任意化
- フレームワーク a46cf5e を対象全3サーバー・57環境へ本番配布し、処理の正常終了を確認。各サーバーの配布元でOpenAIクライアントと標準検索フォームのSHA-256がソースと一致。標準画面の検索フォームID衝突修正、サンプル・ドキュメント更新も承認範囲に含む。本番での個別アプリの実検索は未確認。
- assistantsクラスがアプリ・フレームワークのどちらにもない場合、利用量保存をスキップしてAPI応答を返す。クラスがある場合の月次保存と保存失敗の例外は維持。
- 独立回帰テスト6件とPHP構文を確認。Task 4385のテスト実画面ではクラス解決例外が解消し、検索の根拠確認エラーまで進むことを確認。検索全体の成功は未確認。本番未反映。

## 2026-09-28 ノート起点の既存実装探索
- CLI Skillとローカル入口に、環境の参照専用ノート探索ツールを優先する手順を追加。ノート→クラス→編集元→関数を絞り込み、取得済みの定義の再読込みを減らす。通常作業とauto-taskで同じ入口を使う。
- 専用9テスト・既存工程5テストと実ノートで検証。アプリ実装と業務データの変更はない。

## 2026-09-28 定番業務機能の再利用サンプル
- 親子ノート＋対応履歴、理由付き状態変更、公開フォーム＋管理受付の3種類を、コード・定義manifest・導入手順・単体/ブラウザ検証とともに追加。管理側はStandard Screen。導入時のデータ投入・既存クラス/ノートの上書き・本番操作は行わない。ヒヤリングで希望された本番テストデータ投入は別工程とする。
- 実検証で検索と追加フォームのIDが同じ秒に衝突する問題を検出し、Standard Screenの検索フォームIDを用途とノートIDで分離。必須項目設定の読戻しを導入処理へ追加した。
- 検証：PHP構文9ファイル、manifest、独立単体テスト、導入時の上書き拒否、4ノートの定義読戻し、ブラウザで子追加/編集・必須チェック・状態変更・公開受付/再送・管理側の対応状態編集を確認。PC/390pxの画像を確認し、公開画面の横幅は390px（横あふれなし）。今回の検証データは全件回収し、既存ノート定義の不変とサンプルコードのソース/実行環境一致を確認。
- 復旧待ち：検証準備の一時コピー処理で範囲を誤り、既存テスト用 `classes/app/public_pages/public_pages.php` を上書きした。誤配置のPHP・追加テンプレートは退避済み。元PHPはGit管理外で、過去ログから冒頭110行のみ回収。元のテンプレートとCSSは保持。完全な復元元をユーザーへ照会中で、既存の `orders_contact` / `line_orders_contact` は未復旧。3サンプルの実装とは別の未完了事項として扱う。本番への操作はない。

## 2026-09-27 顧客管理３と履歴管理３
- 統合ビルダーで `crm_customers3`（顧客管理３・8項目）と `crm_history3`（履歴管理３・6項目）を作成。顧客3件と、最初の顧客に紐付く履歴3件を作成時に投入。検索画面・子サイドパネルを各1枚撮影。定義は `note-definitions/crm-customers3.json` と `note-definitions/crm-history3.json`。通常の専用フローとして追加のCRUDテストは実施せず、本番操作なし。
- 依頼受信から両ノートの投入・撮影完了まで90.667秒（作成コマンドは親11.457秒＋子12.451秒＝23.908秒）。同区間の実ログ5応答は入力869,901、うちキャッシュ861,056、未キャッシュ8,845、出力2,409、入力＋出力872,310トークン。reasoning_output_tokensは293。後続の計測集計・履歴記録・最終回答は対象外。長い継続会話での測定のため、前回の新規セッション比較とは条件が異なる。

## 2026-09-27 ノート作成時のサンプル投入統合
- 作成ビルダーの各項目に`sample`を指定して3件を投入する運用へ更新。Standard Screen Skillとローカル入口を整合させ、作成済み定義の再調査や独立投入を不要にした。
- 通常ノートと子ノートで実作成・3件投入・全項目照合・撮影を確認し、子の再撮影でも3件のまま。検証用ノートを削除し、既存の顧客管理（標準）の4件は不変。本番操作なし。

## 2026-09-27 顧客管理（標準）のサンプルデータ投入
- 続けてAI生成・確認を含む全体比較を各方式2回実施。平均は共通方式76.474秒・入力＋出力215,982トークン、直接方式66.513秒・213,137.5トークン。比較用12件は削除し、元の4件が全項目不変で残ることを確認。共通手順・定義の再読込みが大きく、現状では全体の削減効果は確認できなかった。
- `crm_customers`へ会社・担当者・メール・住所等の架空データ3件（ID 17,18,19）を追加。既存の撮影用顧客1件は保持して計4件。比較のために追加した他のレコードは削除済み。全項目の読戻し一致と既存データの不変を確認。本番操作なし。
- 共通テンプレート方式と直接CLI方式を各3回測定。実行時間中央値は0.485秒／0.200秒（共通方式は対象・項目確認を含む）。投入JSONは78／210トークン。AI生成時間・総使用トークンは計測対象外。

## 2026-09-27 従来方式での親子ノート比較
- 専用ビルダー・撮影helperを使わず、都度組み立てた個別CLI操作で `crm_manual_customers`（顧客管理（従来方式）・8項目）と `crm_manual_history`（履歴管理（従来方式）・6項目）を作成。先行版の設計を再利用し、親子関係・画面項目・選択肢を揃えた。撮影用の架空顧客1件を残した。
- 作成後に項目型・長さ・親子設定を読み戻し、標準画面チェッカーは両方エラー0件（親の未使用list_on_sideのみ意図した警告）。親一覧と幅900pxの子画面を撮影し、ブラウザーで子の追加・編集・削除と再描画を確認、検証履歴は削除済み。検討開始から検証完了まで約4分14秒。ブラウザー検証コードの待機対象・日付picker指定の修正を含む。先行版の約2分11秒とは検証範囲が異なるため、単純な登録速度の倍率とは扱わない。記録完了までの総時間は別途計測。本番反映なし。

## 2026-09-27 顧客管理と履歴管理
- 専用ビルダーでテスト環境に `crm_customers`（顧客管理（標準）・8項目）と子ノート `crm_history`（履歴管理・6項目）を作成。既存の独自画面「顧客管理」との名前重複を事前検出し、新規標準画面の表示名を区別した。定義は `note-definitions/crm-customers.json` と `note-definitions/crm-history.json`。
- 子サイドパネル撮影用に架空の顧客を1件登録し、親の検索画面・子サイドパネルを各1枚取得。通常フローの作成後テストは省略。ビルダー成功実行は親12.130秒、子11.573秒。別途、AI検討・名前重複対応・記録を含む経過時間も計測した。本番反映なし。

## 2026-09-27 Child-note builder workflow
- Extended dedicated Standard Screen creation guidance to new child notes under an existing independent search/list parent. The definition declares the parent and side-panel fields; an existing parent record is selected for the single screenshot. Normal completion uses preflight and insert acknowledgements, with no data seeding or post-build tests.
- Standard Screen, DB, CLI, Playwright and Side Panel Skills now share this exception. Builder development verified parent resolution, automatic parent ID fields, cascade/menu/icon settings, failure cases and settled side-panel capture/retry; the temporary child was removed without altering parent records. No production release.

## 2026-09-27 名刺管理ノート
- 専用ビルダーでテスト環境に `business_cards`（名刺管理）を作成。氏名・会社名・部署・役職・メールアドレス・電話番号・住所・名刺交換日・メモを登録し、検索＋一覧の標準画面を構築した。定義は `note-definitions/business-cards.json`。
- 作成前チェックと登録成功、検索画面のスクリーンショット1枚取得で完了。作成後テスト・サンプルデータ投入・本番反映は行っていない。

## 2026-09-27 Standard Screen builder workflow
- Standard Screen, DB, CLI and Playwright Skills now prefer the environment's validated create-only builder for supported new search/list notes. Normal completion is strict preflight, configuration creation and one search-screen screenshot; post-build checks and CRUD tests are omitted. Existing-note changes and unsupported features retain the ordinary workflow.
- Builder development checks cover supported field storage, invalid-input rejection, failure receipts, target collisions and screenshot capture/retry. No framework runtime or production deployment was changed.

## 2026-09-27 Scoped integration settings
- Added a signed/CLI settings endpoint for seven service groups, secret-free registration state, test-derived external-key catalog, scoped set/clear and idempotent apply receipts. No provider connection or credential preflight checks. Existing storage formats remain unchanged.
- Masked system-setting secrets in operation logs and excluded raw setting snapshots. Environment-specific queue/receipt data is excluded from release archives. Verified real test-runtime storage, isolation, retry/conflict handling and consuming application's worker/UI flows. Test environments synchronized; no production release.

## 2026-09-26 External integration keys
- Production framework release `2f512cd` completed on all selected servers (57 application entries). Nine relevant distribution-source files matched local SHA-256 on each server. Includes the Standard Screen ID-prefix feature. Individual application screen operation after deployment was not rechecked.
- Added a system-settings tab immediately after Vimeo for app-owned API credentials/settings: unique case-sensitive key, display title and values up to 8,192 bytes. Server-side `get_external_key` / `require_external_key` provide lossless reads; saved values are never repopulated in management forms, and blank edits preserve the current value.
- Records are environment-specific and excluded from release files; incoming older archives containing this data are also ignored. Access follows system-setting permissions, including the app management guard. FFM logs and browser debugging mask values; secret log snapshots are excluded. See `external-keys.md` for usage and storage semantics.
- Verified 56 storage/API/permission/release-policy checks and Chromium CRUD/search, tab placement and existing setting form ownership. The actual downloaded release excluded the data and fixture value; at 390px the panel measured 342px with no horizontal overflow. Test environment synchronized; production framework release completed as recorded above.

## 2026-09-26 Standard Screen record identifiers
- Added optional note setting `identifier_prefix` to the existing list ID display. Search/list and manual-sort rows show `[prefix:id]` when `show_id=1`; empty prefixes preserve numeric IDs. The setting is available in note settings and `db_tables_add/edit`, with shared validation and escaped, non-wrapping output. Other screens retain their existing behavior.
- Verified both list patterns, unset/cleared/hidden ID behavior, invalid input rejection, management-form save/read-back and standard-screen checks. Chromium checks at 1440px and 390px confirmed the identifier is the first data cell, with no page overflow. Applied `fbpdev` to the consuming app's free-registration list in the test environment. No production release.

## 2026-09-26 Inline saved media response
- Added `res_saved_media($filename, $options)` for content-detected image/video/audio delivery with private/no-store by default, optional public caching, single byte ranges and HEAD. Record authorization remains app-owned. Removed the unreleased opt-in saved-file guard from the previous Task 4378 change; existing image/download APIs return to their pre-guard behavior.
- Verified 33 isolated HTTP checks, 38 app-side access/legacy-entry checks and Chromium MP4 playback/seeking. Framework release 7bb1f49 completed successfully on all selected servers; the three changed runtime files matched the local hashes in each server's distribution source. Direct per-app hash inspection was unavailable with the verification account's permissions.

## 2026-09-26 Admin PDF delivery sample
- Added standalone fictional single/bulk invoice assets, manifest, overwrite-refusing installer and a browser verifier. Management login remains enabled; the sample rejects empty/unknown selections with HTML and uses object `download_pdf()` output. PDF Skills and README now point to actual reusable assets instead of an inline example.
- Verified CLI dialog output, PHP/JS syntax, installation/refusal and Chromium desktop/mobile-width downloads: single A/B, bulk two pages, selected one page, filenames/content, invalid selections and separate-session denial. Parsed all eight PDFs and inspected the rendered sample. Removed the temporary app installation after verification; no production release.

## 2026-09-26 Admin PDF Skill standard
- Standardized new admin PDF guidance on a download dialog, POST via `download-link`, object construction with `create_pdfmaker()`, and `download_pdf()`. Added a reusable PHP/template example and aligned PDF, app-sample, Standard Screen and browser-verification instructions. Template-based `show_pdf()` remains for compatibility or an explicit preview requirement; content-only maintenance does not force migration.

## 2026-09-26 PDF object output APIs
- Audited PDF, public-page, sample, browser-check, temporary-file and CSV/media Skills together. Clarified that public PDF GET delivery and object `download_pdf()` take precedence over generic file-download rules; application cleanup applies only when directly managing saved files. All six Skill validators passed.
- Added `pdfmaker_class::get_pdf_data()` for binary data without response output and `download_pdf()` for an attachment response with managed-file creation, complete-write checks, private/no-store headers and cleanup on failure/exit. Existing `create_pdf()` inline behavior is preserved. Fixed tFPDF string output to read its actual stream buffer instead of the obsolete empty string property.
- Updated the PDF sample and Skills to use the object download API. Verified real PDF parsing/two pages, repeated generation, inline equivalence, HTTP header/output silence, partial-save/send failures, concurrent downloads and exit cleanup; existing text-box tests also passed. Chromium desktop/mobile-width sample preview/download and the consuming app's invoice/receipt downloads passed. The app PDFs match prior text and rendered pixels. Test environments synchronized; production not released. Deploy the supporting framework before apps that call the new API.

## 2026-09-26 PDF delivery sample and required application
- Added a session-bound per-page download-grant sample with current identity/record/issuance rechecks, fail-closed authentication hooks, HTML denial pages, and managed-file initialization/cleanup. PDF/public-page Skills now require reading and adapting the actual delivery assets and distinguishing an unreproduced preventive change from a verified bug fix.
- Verified 49 contract checks, installation/overwrite refusal, CLI responses, and isolated Chromium desktop/mobile-width PDF retrieval, multiple tabs/documents, expiry, changed ownership, revoked issuance, logout and recovery. Parsed PDFs and confirmed cleanup after download exit; Safari/LINE-device behavior remains outside this verification. No customer app or production release was changed.

## 2026-09-25 Project portal robot guidance
- Added the existing Jean Lafitte image and a speech bubble directly below the Project Portal link in both the home menu and side menu. Japanese copy: 「プロジェクトサポートからシステムのご質問・変更依頼ができます。」. The visible menu and setting labels use 「プロジェクトサポート」 (Project Support); internal keys remain unchanged. The guide follows portal-link visibility and uses a framework-owned static image with Japanese/English translations.
- Verified the authenticated framework test screen at 1280px and 390px: home and side-menu placement, image loading, preserved external-link attributes, no horizontal overflow or JavaScript errors. Test environment synchronized; production not released.

## 2026-09-25 管理画面のレスポンシブSkill
- スマホ表示相談では画面種別を確認し、標準画面は「標準画面レスポンシブ」設定と共通機能で対応する方針を明記。独自画面には同じ700px境界・項目名付きカード・検索1列・表示モード尊重の方針と、範囲を限定したtplサンプルを追加した。
- Skill検証、Smartyによる空／データあり一覧の描画、共通CSSを使ったブラウザーfixtureの320／375／700／701／1280px・両表示モード・幅変更後の復元を確認。案件への適用とは分けて扱う。

## 2026-09-24 Authenticated framework test access
- Retrieved framework test-access metadata from the production management API's DB-free special case and verified browser login, management-page rendering, side-menu loading, settings-page Ajax rendering and logout. The settings menu link was outside the automation viewport, so settings rendering was checked through the existing frontend `appcon` path. No setting values or user records were changed.
- The authenticated flow completed with zero HTTP errors, JavaScript exceptions or React asset requests. This completes the previously unavailable management-screen smoke check after React removal and test-routing repair.

## 2026-09-24 Framework test routing and CLI regeneration
- The framework test entrypoint returned Apache 404 while another app on the same gateway returned 200; direct loopback access reproduced the framework-only failure. The generated root `.htaccess` used relative `fbp` as its subpath, producing `fbp/fbp` rewrites, and exactly matched the shared template with that incorrect input.
- Reproduced the incorrect subpath calculation with `SCRIPT_NAME=fbp/cli.php` in `setting::regenerate_setting_files()`. The observed file predated React removal; the specific historical writer was not established. CLI regeneration now preserves the existing valid URL prefix instead of interpreting filesystem paths as URLs; ambiguous or invalid prefixes fail before either generated file is written. Web saves continue to derive the prefix from the request's framework entrypoint.
- Added `setting_regenerate_files` with optional `htaccess_subpath` to explicitly repair routing without changing setting values; an empty string selects the site root. Repaired the framework test routing through this command and verified that relative and absolute CLI invocations retain the repaired prefix, invalid arguments leave it unchanged, and settings are preserved.
- PHP syntax, 23 URL-prefix regression cases and the generated-file write regression passed. Browser verification of the direct PHP entrypoint, root and login route returned HTTP 200 and rendered the Ajax login form. The public form and required-field Ajax validation also passed, with zero HTTP or JavaScript errors and no records saved. Runtime files match source; this fix has not been released to production.

## 2026-09-24 Unused React assets
- Removed the unused React, React DOM, React Flow, JSX runtime shim and React Flow CSS assets, plus their five shared-template references. Existing framework and app source searches found no dependent implementation; other frontend libraries remain unchanged.
- Verified source/runtime synchronization and absence of remaining runtime React references. Browser checks against the local runtime covered login-form Ajax rendering and public-form required-field validation without saving records: zero React requests, JavaScript exceptions or HTTP errors. Authenticated management screens were not verified because framework login credentials were unavailable.

## 2026-09-19 Standard Screen display mode
- Added the WEB panel's 「標準画面レスポンシブ」 selector: 0 keeps responsive lists/search/header; 1 preserves desktop tables/search/header and the 800px management minimum width on narrow screens. Missing/invalid values default to 0. Existing viewport settings and shared input controls remain intact; the shared header choice also applies while viewing custom management screens.
- Normalized setting saves, CLI edits and initial setup consistently. Gated mobile CSS by the management body's display mode and made manual-sort helper sizing follow the actual table/card layout.
- Verified old-format setting migration with every existing field preserved, persistence of both modes, PHP syntax and generated-setting-file regression. Browser checks covered UI save/reload, 375/700/701/1280px, normal/manual-sort lists, search redraw, horizontal scrolling on/off, edit/password dialogs, menu, logout, and real drag persistence followed by resizing. Mobile responsive width measured 375px without overflow; desktop mode retained 800px. Test settings were restored and fixture definitions/data removed; source and test runtime match.
- Released `a603e20` to the configured production framework targets. Set app-daitomiraku to desktop mode and verified the saved value, unchanged other settings and the live shared CSS against source.

## 2026-09-18 Error response privacy
- Removed exception messages, internal paths, stack traces and detail controls from shared page/Ajax and PDF error responses, including report failure and unconfigured reporting. Error IDs, status links and management-side reporting remain available; PHP display_errors is disabled in both entrypoints.
- Verified PHP syntax, nine response scenarios, and browser rendering/status-link navigation using the synchronized test code.

## 2026-09-18 Mobile header
- At widths up to 700px, the management header hides the app title, tagline and login user name, placing the existing password-change and logout controls at the right of the menu bar. Controls remain single instances with their existing actions and 44px touch targets. The mobile bar measures 57px high; desktop presentation returns above the breakpoint.
- Verified 320/375/700px alignment and 701/1280px desktop restoration in a touch-enabled browser, plus menu opening/closing, password dialog opening and logout back to the login form. No JavaScript errors; source and test files match.

## 2026-09-18
- Standard Screen search/list and manual-sort main lists now use labeled cards at viewport widths up to 700px. Search fields and date ranges stack vertically; long values and action buttons wrap. Mobile cards override horizontal-scroll settings. Desktop tables, calendar/single-record screens and child side panels retain their existing layout. Sortable clones its drag helper so cell widths do not persist after resizing.
- Original searchable selects now size entirely through CSS, without copying the source select's inline or computed width. Custom widths belong on the field container or wrapper. Date/time/color/year-month panel widths moved from JavaScript markup to viewport-constrained CSS in both management and public styles; geolocation feedback follows its container through CSS. Internal picker controls and popup positioning retain their functional dimensions/JavaScript.
- Browser verification covered real Standard Screen lists at 320/375/700/701/1280px, search selection, text/select width equality after resizing, date selection, color panel bounds, geolocation success/failure feedback, and mobile-card drag payloads without writing shared record order. No horizontal overflow was present at the tested mobile widths; desktop retains its pre-existing 800px minimum above the mobile breakpoint.
- Also verified edit-dialog opening, mobile horizontal-scroll overrides, desktop drag payloads and unchanged original cell widths, time/year-month selection, and public-style date/time/color/year-month panel bounds at 320px. Browser runs reported no JavaScript errors.

## 2026-09-17
- Made original searchable select wrappers responsive through CSS instead of freezing computed widths at initialization; explicit inline widths remain supported. Capped text inputs, textareas and native selects at their parent width in management/public form styles. Browser fixtures using framework assets verified 1200→768→375→1200 viewport changes, relative/fixed widths, no horizontal overflow, and searchable selection.
- Added the WEB tab’s get_APP_URL protocol override below SSL: 0 preserves request-based detection, 1 forces HTTPS, and 2 forces HTTP. Missing values preserve existing behavior. Initial project setup accepts this setting with default 0; system setting data remains outside app releases. Verified protocol combinations, existing URL/query formats, setting form rendering and HTTPS URL generation in the test wizard.

## 2026-09-17
- Added `prohibit_url_check()` at the start of `app.php`, before session/library/DB initialization. Requests with `_next` or `.next` path segments (including percent-encoded forms and app subpaths) return HTTP 403 and the fixed Next.js rejection message as plain text. HEAD omits the body; query-only matches and similar ordinary names remain allowed. Extend the local rule list for future confirmed probe patterns. Only requests routed to `app.php` are covered.

## 2026-09-16
- Fixed cron execution-log writes after jobs close Controller-managed databases (ServerError #270/#277/#278). Cron retains its existing initial lock lifetime, reacquires the database through Controller and ordered FFM construction when needed, updates only the log of an existing job, and closes through Controller. Throwable failures are logged within the field byte limit and rethrown for ServerError reporting. Isolated real-FFM tests cover normal execution, closed connections, concurrent setting changes/deletion, exceptions, and reverse-order two-process lock acquisition. No standalone lock or automatic retry was added.

## 2026-09-10
- Added the Standard Screen single-record pattern (`list_type=3`): a main-area form using edit fields, insert-on-first-save, updates to the existing ID, and a success Notification. Retains standard validation, uploads, and post-action hooks; rejects multiple records and standard list/duplicate/delete/child operations.
- Supports top buttons only (`place=0`), enforced in button settings, CLI, and drag placement. Pattern conversion rejects parent notes, multiple records, and incompatible buttons. Updated screen-pattern labels, edit-field configuration, the Standard Screen checker, and reusable Skill guidance. Verified concurrent saves, invalid inputs, direct-operation guards, conversion checks, and browser save/notification/top-button behavior. Generic DB writes remain outside the screen-level singleton constraint.

## 2026-09-07
- Added an enabled/disabled selector and save button to the setting screen's MCP Server URL dialog. Saving validates the state and changes only enabled/updated_at on existing records; other server settings remain read-only. Missing configurations display disabled and are initialized only on save. Verified both states, rejected invalid input, preserved other fields, and restored the test state.
- Removed the OAuth URLs row from the setting screen's MCP Server URL dialog. The MCP endpoint remains visible; OAuth behavior is unchanged.

## 2026-09-06
- Replaced Web and CLI template constant preloading with one definition scan and one sorted value scan, grouping values and colors in memory. Preserves name/assignment order, table_fields-last behavior, legacy duplicates and text keys, empty colors, and live table references without persistent caching. Regression fixtures compare all assignments against the old loop; a 54-set/331-value fixture reduced preload time from roughly 200–330ms to 2ms.

## 2026-09-06
- Fixed DB API `describe` rejecting valid four-column FFM definitions with `IDX`. Responses now include `indexed`, matching FFM behavior (including the implicit ID index exception), while invalid options remain rejected.

## 2026-08-31
- Added output schemas to the fixed public MCP `function_list` and `function_call` Tools. The catalog result explicitly returns `functions` and `count`; the dispatcher accepts the selected internal function's structured object result.

## 2026-08-31
- Fixed the public MCP tool surface to `function_list` and `function_call`. Registered `mcp_<function_name>` classes remain an authenticated internal function catalog, while legacy `mcp_tools`, Note CRUD, and App Action registrations are no longer executable or publishable through MCP.

## 2026-08-27
- Implemented the single MCP Server function registry with `mcp_functions`, deterministic `mcp_<function_name>` class loading, `McpFunctionInterface`, standard `tools/list` and `tools/call` dispatch, singleton management UI, CLI registration, and migration-only fallback to legacy tools when an app has no registered functions.
- Removed the standalone blocking read-only preflight lock and routed Standard Screen read-only opens through the existing globally ordered FFM lock path before format validation. Missing data files and format changes now request an ordered writable reopen, and a two-process reverse-order regression test verifies that shared/read-write opens cannot form the former circular wait.
- Documented the planned MCP redesign around one Server per project, standard `tools/list` / `tools/call`, a dedicated function registry, deterministic `mcp_<function_name>` classes, task-management migration, and mandatory cleanup of legacy specifications, Skills, samples, and compatibility code after migration.

## 2026-08-14
- Added opt-in `IDX` fields to fixed file formats, exact-match candidate indexes for `select()` and exact `filter()`, CRUD/change-format index maintenance, and safe full-scan fallback for missing, dirty, or invalid indexes.
- Added the `db_fields.index_flag` management option and preserved the existing behavior for every field without `IDX`.
- Added CLI-only FFM index, concurrency, performance, existing-corpus, and pre/post implementation differential tests under the fixed file manager directory.
- Added 16 irregular index tests and automatic writable-mode rebuilds for missing or structurally invalid indexes; dirty state remains a full-scan condition requiring explicit integrity review.
- Added a daily-use benchmark with 100,000 customers and 1,000,000 child histories, including CRUD, cold-request, memory, and eight-reader concurrency measurements.
- Added an isolated 128-shard JSON versus fixed-binary benchmark for one million index IDs, covering cold, spread, hot-cache, memory, and concurrent-reader behavior.
- Replaced the opt-in FFM JSON index with a versioned 128-shard fixed-binary index using 64-bit IDs, per-shard checksums, binary-search lookup, touched-shard-only CRUD updates, legacy JSON migration, and safe full-scan fallback.
- Expanded irregular tests to 19 binary-index cases and repeated the one-million-row and 100,000-customer/one-million-history benchmarks, reducing cold-open allocation from 53 MiB to 2 MiB per PHP process.
- Re-ran the pre-binary JSON implementation and current binary implementation as a release preflight, including strict IDX-free byte comparison, five existing `.dat` copies, five framework regression tests, one-million-row benchmarks, and a scan confirming no existing test-app `.fmt` currently enables `IDX`.
- Enabled Standard Screen filters to use opt-in indexes for numeric equality conditions while preserving text partial matching, range and OR fallbacks; one million rows improved from 2.487848 seconds to 0.027545 seconds with identical results.
- Added internal 4 MiB block scanning for T-field partial matching without external commands or text index files, with fixed-field boundary checks, candidate-limit fallback, and final legacy-condition revalidation; one million rows improved by about 7.7–9.9x with identical results.
- Opened Standard Screen display-only requests with shared read-only FFM locks so concurrent lists and searches do not serialize, while write functions retain exclusive locks and missing/stale formats safely use the existing writable initialization path.
- Changed Standard Screen rendering to ignore stale `screen_fields` links without deleting configuration during a display-only request, preventing read-only side panels and lists from failing when a field was removed first.

## 2026-08-05
- Changed setting-generated `.htaccess` and `robots.txt` writes to throw an exception when `file_put_contents()` fails, so setting screen/API saves cannot silently report success after a write failure.

## 2026-08-04
- Changed `get_APP_URL()` to generate standard `?key=value` query strings by default, preventing LINE and other external clients from dropping the first parameter.
- Kept the former `&key=value` output available through the explicit `query_format=legacy` option; existing legacy links remain routable without `.htaccess` changes.

## 2026-06-10
- Investigated the existing `show_menu_homepage` setting before changing the homepage menu behavior.
- The current menu link is controlled by `show_menu_homepage` and points to the app root generated by `get_APP_URL()`.
- The existing homepage field is `website_url`; it is only shown on the setting screen and is empty in the checked test apps.
- Checked apps with the menu option enabled or recently enabled: `app-miclubpayment`, `app-nb`, `app-tomi`, and `app-wordgritty`.
- Planned behavior: show the homepage menu only when `show_menu_homepage` is enabled and `website_url` contains a valid `http` or `https` URL, and use `website_url` as the menu link target.

## 2026-06-13
- Added the first framework-level MCP foundation: `mcp_manage` in the development panel owns server/tool/field settings, and `mcp_server` exposes the public MCP/OAuth endpoints.
- MCP OAuth tokens are linked to existing `user.id`; every tool call re-checks the user record so deleting or invalidating the user also invalidates the OAuth connection.
- Added MCP server/tool/field setting data to project release packages while excluding MCP OAuth tokens, auth codes, and call logs.

## 2026-06-16
- MCP Note CRUD `create` and `update` now accept `file` / `image` fields as base64 upload objects, and `list` / `get` return file metadata plus public download/view URLs for saved media.

- 2026-10-30: Excel風のページボタンを標準画面と同じ順序で右寄せ。7機能サンプルの公開フォーム・ショップ・MCPを独立ボタンにし、PDFを別タブ表示へ変更。ショップは商品名と単価をコードで固定。

- 2026-10-30: 公開フォームも対象ノートの入力項目・型・順序へ追随し、確認内容を受付へ保存。固定の購入数量欄は廃止。MCP接続URLはdialog Skillの全文折り返し・別タブリンク・コピーアイコン・成功/失敗通知を採用。Developer Modeの説明文と検証表示への切替ボタンを非表示化。

- 2026-10-30: AI-OCRに単件/複数件（最大20件）の選択と行別確認・保存を追加。説明文を簡略化。MCPを検索・追加・変更・削除へ拡張し、実OAuth経由で往復検証済み。

- 2026-11-07: 実証済みパスキーを共通app/passkey・標準login/password_resetへ移植。アプリ固有config、固定DSP、標準login利用時だけのepoch照合、標準user削除時の資格情報失効を追加。旧Cookie／セッションの独自引継ぎ処理は追加しない。app-fwtestの実署名・FFM・実ブラウザー・隔離HTTP・実CLI試験、更新framework上のFOCUS2/Waa独自認証の回帰を確認。試験鍵は撤去、実メール送信なし。本番配布と実証アプリの共通版切替は未実施。詳細はpasskey-framework-plan.md。

- 2026-11-07: 利用者承認によりSkill・サンプル資産を含むframework全体を3配布対象サーバーへ配布（ede594d）。本番確認時に先行アプリのpasskeyサービスと標準userのクラス同時読込み競合を再現し、標準userから実行時に選ばれるpasskeyクラスのサービスを読むよう修正。共通版／先行版双方の読込みと隔離実CLIの復旧・ユーザー削除を回帰確認。修正の本番配布結果は後続記録で確認する。

- 2026-11-07: 共通パスキーを本番3サーバーへ配布（最終runtime 6c883b0）。管理台帳から明示RP設定を生成し、設定専用のHMAC認証入口で標準認証52アプリを有効化・読戻し一致を確認。全52の本番ログインボタンをブラウザーで確認。FOCUS2系17＋Waaの18環境はボタン非表示・404を維持し、代表環境の実ログインも成功。先行アプリは既存パスキー画面・options発行とパスワード認証停止設定を保持。実ユーザーの鍵・パスワード設定を変更せず、メール送信なし。実証アプリの独自クラス撤去は別工程。

- 2026-11-07: 共通認証のヘッダーから開く画面を「パスキーの管理」に変更。パスワード変更欄を外し、2つのパスキー操作を本文へ移動。幅400px、ボタン幅100%、操作領域の上下margin 50pxに調整。初回設定・復旧などのパスワード処理と独立認証アプリは維持。開発環境で表示寸法と管理画面への遷移を確認。本番未反映。

- 2026-11-07: パスキー管理ダイアログ変更（9bed22b）を共通frameworkの全配布対象3サーバーへ本番反映。配布スクリプト正常終了、変更ファイルのハッシュ一致、本番検証アプリで幅400px・上下margin 50px・ボタン幅100%と管理画面遷移を確認。

- 2026-11-07: ServerError:675のパスキーDB二重オープンを再現。管理リクエストで認証DBのFFM生成中にセッション検証が同じDBを生成し、外側が重複オープンしていた。Controllerの認証DB取得前に既存のセッション検証を実行し、検証が開いた接続を再利用するよう修正。隔離した実Controller/FFMで修正前の同一例外、修正後の接続再利用、欠落・失効epoch拒否、無効ユーザー拒否、独自認証と非管理チャネルの維持を確認。

- 2026-11-07: ServerError:675修正（07ac69e）を本番全3配布サーバーへ反映、配布正常終了・Controllerのハッシュ一致を確認。発生アプリのテスト環境と本番検証アプリでパスキー管理ダイアログ表示・管理ページ遷移が成功。登録済み資格情報・RP設定の変更なし。


- 2026-11-07: 共通認証のパスキー有効化フラグを撤去。旧enabled値は無視し、許可されたRPホストとHTTPS条件で利用可否を判定する。設定の保存形式もホスト/TLS peerだけにし、既存RP ID・originを維持。新規作成・ドメイン追加の自動配置は環境側へ追加。app-fwtestの設定・実署名回帰、追加アプリのパスワード後の登録案内、独立FOCUS2/Waaのリンク非表示・404をテスト環境で確認。本番未反映。

- 2026-11-07: 常時有効化の共通framework（dbd2b62）を全3配布サーバーへ反映、正常終了と設定関連2ファイルのハッシュ一致を確認。追加アプリのRP設定を本番に配置・読戻し一致。本番のパスキー入口とパスワード後の登録案内、既存標準アプリの入口、独立FOCUS2/Waaの非表示・404を確認。実鍵の登録・実メール送信なし。


- 2026-11-07: 利用者合意により「標準URL」「独自ドメイン」の呼称に統一。標準URLを残し、当面は手動運用とする。パスワード併用者は独自ドメインで登録、停止済みで独自ドメインの鍵がない利用者は標準URLで管理画面を利用する方針をfbp-passkey Skillと共通化docsへ記録。自動移行は未実装。文書のみ更新。

## 2026-11-07 汎用3D Canvasの初期実装

- `lib/3dcanvas` に汎用図形・材質・グループ・宣言的な移動／回転と、Controllerの生成・描画・JSON保存APIを追加。appconのHTML反映後に遅延読込みし、デフォルトでマウス／タッチ操作を有効化。JSONは標準dataの `_3dcanvas/<model_id>/scene.json` に限定し、FFM排他・版照合・原子的置換を使用する。
- 専用検証アプリで汎用部品のウサギと同一医院原図の手動トレースを同時表示。マウス操作、無効化、動作停止、色・形状・視点の保存と再読込み、PNG、画面終了・コンテキスト喪失、非公開データ保護、スマートフォン幅を確認。保存境界と別プロセスの競合も検証。本番未配布。仕様は [3D Canvas](3dcanvas-design.md)。


- 2026-11-07: 共通userの新規招待と再設定メールの件名・本文を分離。再設定用は将来のパスキー再設定にも使えるuser.email.account_recovery_*キーとdefault_account_recovery.tplを追加し、現在の表示はパスワード再設定用とした。新規招待・CSV招待の既存文面は維持。URL生成・トークン形式・有効期限は変更していない。5言語の実テンプレート描画、再設定ダイアログ・直接送信・編集後送信をキャプチャで57項目確認。実メール送信なし、テスト反映済み、本番未反映。
## 2026-11-12 PPTXからPDFへの変換

- `PptxToPdf::convert()` を追加。LibreOffice Impressを専用プロファイルで起動しPDFバイナリを返す。入力検査、同時実行の分離、タイムアウト、一時領域の削除に対応。利用方法・必要な実行環境は `pptx-to-pdf.md` を参照。
- 専用検証アプリで日本語・画像・2ページ、入力保持、並列実行、不正PPTX拒否、タイムアウトと後片付けを確認。

## 2026-11-08 パスキー管理ダイアログの幅修正

- 共通CSSのsection固定幅で削除ボタンがダイアログ外へはみ出すため、パスキー管理内のsection幅を親要素に合わせた。専用検証アプリの共通テンプレートと実CSSで幅600pxの表示、本人確認への遷移・キャンセルを確認。
- 利用者承認でdd676a6を全配布対象3サーバーへ本番反映。配布処理の正常終了と、各配布元の修正テンプレートのSHA-256一致を確認。

## 2026-11-09 管理画面のクリックジャッキング対策

- `admin`は管理画面の実行チャネル名であり、管理者権限を付与するものではない。CSRF・フレーム表示制限はFBP管理画面の一般ユーザーも対象とし、各ユーザーの権限は維持する。管理者権限なしの分離セッションでもCSRF38項目とフレーム表示の許可・拒否を確認。
- 管理チャネルかつログイン必須の入口と、共通版の管理ログインに`X-Frame-Options: SAMEORIGIN`を付与。既存の`DENY`は維持する。コンストラクタによる公開設定後に判定し、公開画面・API・MCP・cronへ一律付与しない。Ajaxのdisplayで保管したHTMLを次回表示する経路にもヘッダを引き継ぐ。
- 分離した実ルーターとブラウザーで、管理側のヘッダ、同一オリジンiframeの表示、別オリジンiframeの拒否、Ajax保管HTML、既存DENYの維持、公開・API・Webhook・cronの除外を確認。実テスト管理画面でも共通ログインのDENYと管理側のSAMEORIGIN、通常の画面操作を確認。本番未反映。

- 利用者承認に基づき5709fa7を全配布対象3サーバーへ本番反映。CSRF対策・保存ファイルのパス検証・承認済み管理側PDFサンプル変更を含み、リリース処理の正常終了と各配布元主要9ファイルのSHA256一致を確認。本番専用検証アプリで共通ログイン、管理画面操作、CSRF欠落・旧トークン拒否、トークン更新、X-Frame-Options、ログアウトを確認。全個別アプリの実操作は未確認。

## 2026-11-09 管理画面の共通CSRF対策

- 管理チャネルかつログイン必須の入口で、コンストラクタによるルート判定後・legacy initと関数実行の前にCSRFトークンを検証。通常POST等は欠落・不一致を403で拒否し、標準管理機能のGET/HEADはページ・画像・ファイル取得等の限定経路のみ許可する。標準ログアウトは公開loginクラス内でも保護し、上部ボタンをPOST化。公開ページ・API・Webhook・cron・CLI、既存パスキー認証等は従来の認証契約を維持する。
- トークンはアプリ・PHPセッション単位の乱数で、タブ間・通常の画面再読込みでは維持し、共通ログイン成功・ログアウト時に失効する。共通jQuery Ajaxはヘッダ、標準ダウンロードと通常フォームはPOST本文へ自動付加。URLへ付加せず、エラー記録をマスクし、検証後は業務POSTから除外する。拒否時は自動再送せず、入力画面を保ったまま開き直しを案内する。
- 独自fetch/XHR・プログラムからのform.submit等はトークンの明示付加が必要。独自テンプレートは共通footerのトークン出力を利用する。アプリ独自のGET関数は既存契約を維持するため、データ更新をGETに実装しない。コンストラクタ内での更新は今回の関数実行前検証の対象外。
- 専用検証アプリのtests/management-csrfに分離環境と実画面確認を配置。実ルーター・ブラウザー38項目でAjax更新、通常フォーム、アップロード、XHR/別タブダウンロード、複数タブ、欠落・不一致・配列・他セッションの拒否、GET迂回拒否、外部へのトークン非送信と連携入口の除外を確認。ワンタイム認証回帰26項目、実テスト管理画面のログイン・ユーザー管理表示・パスワード変更フォーム・トークン更新・旧トークン拒否・ログアウト操作も成功。本番未反映。

## 2026-11-09 保存ファイルダウンロードのパス検証

- `res_saved_file()`で保存ルートと対象の実パスを解決し、アップロード領域外への参照を拒否。親ディレクトリ指定、絶対パス、NUL、バックスラッシュも拒否し、既存の404ダウンロードエラーを返す。領域内のサブフォルダーは維持。閲覧権限の確認は引き続き呼出元が担当する。
- 専用テスト環境の実Controllerを用いたHTTP試験12件で、正常取得、日本語名のサブフォルダー内ファイル、領域内リンク、領域外リンク・類似接頭辞ディレクトリへのリンク・不正パス・不存在の拒否を確認。PHP構文検査合格。本番未反映。


## 2026-11-16 URL共有テンプレートの結果フッター撤去

- fbp-dialogの共通URL共有テンプレートから結果フッターと余白を撤去。コピー成功はチェックアイコン・title・aria-label、拒否時はURL選択と手動コピー案内に揃え、読み上げ用ステータスを部品内で視覚的に隠す。ガイドと対応範囲リストを更新。
- 同じテンプレートを適用した管理アプリのサーバー設定で、2環境分のフッター不在、クリップボード全文一致、コピー拒否時の全文選択・案内を実ブラウザーで確認した。共通実行コードの変更・本番配布は行っていない。

## 2026-11-20 パスキーログイン開始時の認証状態解除

- ログイン画面のパスキーボタンをCSRF付きPOSTへ変更し、同じアプリの残存ログイン状態と自動ログインCookieを解除してログイン専用画面へ遷移する。登録済み鍵・パスワードを保持し、画面表示のみの場合の自動ログインは維持する。
- PHP構文検査と隔離テストで認証解除・別アプリ保持・GET／CSRF不一致の拒否を確認。実テスト画面のボタン操作でPOST、Cookie削除、登録ボタンなしのログイン専用画面への遷移を確認。本番未反映。

- 利用者の依頼に基づき、framework c12b413を台帳の有効な全配布サーバーへ先行配布し、全処理正常終了を確認。代表本番の実ブラウザーでパスキーボタンのPOST、Cookie削除、ログイン専用画面への遷移を確認。その後FOCUS2 r1121の本番17環境への配布・全件の同操作確認も完了。

## 2026-11-20 DB APIの分割添付登録

- 利用者が全サーバー配布を許可し、aabc8aaを台帳上の有効な全3配布先へ標準配布。全処理正常終了、各配布元の主要5ファイルのSHA-256一致とApache activeを確認。Task 5154の移行先でも本番添付APIの構造化応答を確認し、未配置による中断を解消して本番データ取込みを再依頼した。DNS変更なし。
- 管理ノートのfile/image項目向けに署名付きJSON・Base64の開始・分割送信・状態取得・確定・中止・回収を追加。FFM排他、既存添付の競合検出、再送・再開、確定途中の復旧に対応する。画像は標準の幅・サムネイル設定を適用し、元ハッシュと保存後ハッシュを返す。
- 専用検証アプリのテスト環境で隔離HTTP試験215項目と実画像登録を確認。80 MiBのファイルをPHPメモリ上限64 MiBで保存し、強制終了後の復旧・同時再送・DSP拒否も確認。利用者のrootパスワード利用許可に基づき、専用検証アプリの本番だけへ配置し、所有ユーザーで隔離試験213項目を2回成功。配置ハッシュと本番公開APIの署名付き要求に対する未登録ID拒否も確認。他アプリへの配布なし。仕様は[分割添付API](db-api-upload.md)。

## 2026-11-28 初回ログインからパスキー登録へ直接移動（本番反映済み）

- 初回パスワード変更を挟まず、未登録ユーザーはパスキー登録へ直接進む。ログイン時の本人確認をユーザー・認証世代・登録先に紐づく5分・登録1回限りで引き継ぎ、現在のパスワードの再入力を省略。登録成功時だけ初回変更フラグを解除し、パスワードと併用設定は維持する。
- テスト環境へ反映。隔離ブラウザーで初回ログイン→登録→管理画面、失敗時の初回状態保持、登録権限の消費、再ログイン時のCookie解除を確認。期限・別ユーザー・別登録先・旧認証世代・代行認証の拒否と、既存の署名・鍵管理・別端末登録・管理DB境界を検証。

- 利用者の本番リリース依頼に基づき、共通framework 028d1b5を通常配布先へ先行反映し、FOCUS2 r1126を共有コード利用先全17環境、Waa r121を1環境へコードのみで配布。全処理正常終了・release API成功・DB定義とメールテンプレート保持を確認。本番全18環境と共通版の代表2環境で更新後のパスキー画面表示を確認。実利用者の鍵登録・パスワード変更は行っていない。

- 2026-11-30: 共通ユーザー管理の「パスワードリセット」を「パスキー再設定」に変更。メール作成の代わりに3日有効の専用URLを標準の全文リンク＋コピーアイコンで表示し、メール未設定でも発行可能にした。既存招待・メールURLの選択動作は維持。無効ユーザー・パスワード認証停止中の発行拒否、URL閲覧時の既存鍵保持、登録完了時の旧鍵・セッション失効を維持。管理画面のコピー・別タブ・狭幅・コピー拒否時の案内と、隔離WebAuthnで実登録・実ログイン・使用済み拒否・同時実行を検証。共通framework d0a9ea5を全通常配布先へ本番反映済み。全配布処理正常終了、各配布元の変更4ファイルのハッシュ一致と、代表本番で専用URLの無効トークン拒否・パスワード欄なしを確認。実利用者の再設定URL発行・鍵変更は行っていない。

- 2026-11-30: パスキー登録成功後の通知メール送信失敗メッセージを非表示に変更。通知メールの送信試行とサーバーログは維持し、画面は通常の登録完了表示に統一。

- 2026-11-30: 共通ユーザー追加を「識別ID（半角英数字）」と半角英数字・`-`・`_`の入力制限へ変更。メール欄を廃止し、追加後はパスキー再設定と同じ3日有効のURL表示・コピー画面へ進む。登録通知失敗表示の削除とまとめてframework `f0db83a`を通常配布先すべてへ本番反映。全処理正常終了と配布元変更7ファイルのハッシュ一致を確認。実利用者の追加・鍵変更は未実施。


## 2026-11-30 左メニューのパスキー登録要求をアプリ単位で一時除外

- アプリ固定の `passkey/menu_enrollment.php` が厳密なfalseを返す場合だけ、メニュークリック時の登録要求を除外する仕組みを追加。UI・DB項目は増やさず、未配置は従来動作を維持する。メニュー生成とmenu_statusで共通判定し、CSRF・origin・ユーザー有効性・epochの確認は維持した。
- app-smallが一時除外を選択。隔離実FFMで既定・型の厳密判定・SSO許可・認証拒否・既存データ保持を確認し、実ブラウザーのSSOからショップ・メニュー操作・再読み込み・トークン再使用拒否を確認。既存の登録・追加鍵・鍵削除の認証試験も通過。テスト反映済み、本番未反映。
- cbe344bをapp-smallの稼働環境に限定して配布し、正常終了と共通配布元3ファイルのハッシュ一致を確認。app-small r78の固定設定をコードのみリリースし、本番の管理画面でメニュー確認属性なし、同環境の別アプリでは属性ありを確認。認証付き確認には短期運用ログインを使い、実SSO未登録ユーザーの本番操作までは実施していない。

## 2026-11-30 パスキーのキャンセル・時間切れ表示の区別

- 共通パスキー画面のNotAllowedError表示を操作別に変更。登録開始前のパスキー本人確認とパスキー作成は「登録手続きにて認証がキャンセルされたか、時間切れになりました。」、ログインは「ログイン中に認証がキャンセルされたか、時間切れになりました。」とする。
- 専用検証アプリへ同期し、ブラウザーで作成・ログイン・登録前本人確認のNotAllowedErrorを模擬して指定文言と再操作可能な状態への復帰を確認。鍵削除等の他の操作は従来表示を維持。本番未反映。

## 2026-11-30 パスキー登録画面の30分化・復旧メールAPI

- 登録専用のログイン証明・追加登録の確認・復旧URLからの登録猶予を30分へ拡張し、別端末も確認コード入力後はURL期限以内で30分とした。鍵削除等の本人確認300秒、WebAuthn操作120秒、URL発行期限は維持。
- HMACと本文ハッシュを検証するpasskey_recovery_apiを追加。一意に一致する有効ユーザーの登録済みメールにのみ、パスキー登録専用URLを標準メールテンプレート経由で送信する。登録先ホストは環境の許可ホストに限定。パスワード停止中・複数一致・独自認証は自動復旧せず、URL・トークンをAPIへ返さない。receiptで送信の重複を防ぎ、SMTPの結果不明を自動再送しない。
- 専用検証アプリの隔離実FFM・署名試験で30分/期限切れ・従来の鍵管理5分・セッション/鍵/RP/本人確認の拒否条件を確認。メール捕捉試験で不一致未送信・一致する保存済み宛先・既存パスワードと鍵保持・二重送信防止・停止中・SMTP不確定を確認。テストの実HMAC APIで不一致・重複・本文改変拒否も確認。実利用者への復旧メールは送っていない。テスト反映済み、本番未反映。
- 共通frameworkの通常配布先3サーバーへ標準リリースを実行し全件正常終了。配布元にある今回の5主要ファイルのハッシュ一致を各サーバーで確認した。app-soshikikaikaku r2279も通常リリースし、本番で30分設定、操作別のエラー文、復旧受付の確認案内、認証済みAPIのメール不一致未送信・重複処理・本文改変拒否を確認。実利用者へのメール送信・本番の復旧タスク登録は行っていない。

## 2026-12-02 CSVユーザー追加のパスキー案内統一

- 共通userのCSV追加メールを専用パスキー登録URLとログインURLへ統一。旧メールのアプリ選択設定に依存せず、5言語でパスキー登録・30分以内の操作・登録後のログインを案内する。ID・初期パスワードは送らない。手動追加のURL表示と旧招待／復旧メールは維持。
- テスト環境の実CSV取込実行関数と実メールテンプレートを使い、送信を捕捉して5言語・複数宛先・ユーザー別トークン・3日期限・旧メール保持の140項目を確認。実利用者への送信なし。
- 隔離した署名・期限・登録先・再使用等の拒否検証、およびCookieなしの実ブラウザーで専用URLからパスキー登録・ログイン・使用済みURL拒否を確認。検証ユーザーと鍵は削除済み。
- 共通framework 23fd852を通常配布先すべてへ本番反映。配布スクリプト正常終了と各配布元の変更7ファイルの一致を確認。本番での実利用者へのCSV招待メール送信は未実施。

## 2026-12-02 Responses文章生成helper

- `Controller::chatGPT_responses()`を追加。モデル・推論レベル・出力上限・指示・verbosityを呼出しごとに指定でき、本文・モデル・usage等を返す。既存chatGPT()は維持し、新helperは履歴共有なし・store:false・temperature非送信・入力出力全文のconsole記録なしとした。
- 完了済みのテキストを収集し、API障害・拒否・途中切れ・空本文等は例外として返す。専用検証アプリで要求形式と主要失敗条件、gpt-6.1-solの実API短文生成を確認。利用アプリでも実ブラウザーから約1,000字の生成を確認。Skillと対応範囲リストへ追記。テスト反映済み、本番未反映。

- Responses文章生成helperを含む06dd4a3を通常配布先3台へ本番反映。配布スクリプト正常終了と各配布元のController・Responses clientのハッシュ一致を確認。PHP 8.5で非推奨となる通信後処理もオブジェクト解放へ統一した。
## 2026-12-03 登録URLの初回アクセス修正の配置点検

- FOCUS2の同種不具合を受け、共通版の既存修正0c3df04を再確認。通常配布先の配布元および本番アプリ計82環境で、再設定入口のファイルが修正済み編集元と一致した。
- 専用検証アプリの実FBP入口でCookieなしの初回アクセス・再読込・WebAuthn登録・パスキーログイン・使用済みURL拒否を再確認し、仮ユーザーと鍵を削除。追加のコード修正・本番配布は不要。

## 2026-12-03 パスキー専用ユーザーの再設定メール

- ID/Passwordログイン停止をパスキー再設定メール・登録URLの拒否条件から外す。登録済みメールの一意一致、有効ユーザー、期限・一回利用、送信重複防止を維持する。発行では既存鍵・セッションを保持し、登録成功時だけ旧鍵・旧セッションを失効させ、パスワードと停止設定を維持する。
- 共通frameworkの通常配布先とFOCUS2全17環境へ本番反映済み。変更対象コードの一致を確認。実利用者へのメール送信なし。停止モードのメール送信・登録・新パスキーでのログイン、停止フラグ保持、重複メール・無効ユーザー・二重送信・URL再使用の拒否を隔離データで確認した。共通版は同時登録が1件だけ成功することも確認。
## 2026-12-03 パスキー再発行メールの配置を共通化

- 再発行・復旧のメール処理とテンプレートをapp/passkeyへ集約。署名付き復旧の一意照合・receipt・送信結果をPasskeyRecoveryMailにまとめ、FOCUS2は固有トークンと権限のアダプターへ縮小。PasskeyMailが登録/再設定URLとlogin/pageの両URLを対象側で生成する。旧API・既存receiptと旧クライアントの形式を維持する。
- ログイン画面の追加登録メールも共通テンプレートへ移し、共通版・FOCUS2・Waaの3サービスのFFM/DSP・仮想WebAuthnでメール入力から登録まで検証。既存鍵保持・一回利用・停止設定と役割条件・二重送信防止を確認。実利用者への送信と本番反映は未実施。
- 独自loginの削除・標準化の検討結果は `login-unification-review.md`。Waaのstatusを標準へ合わせるデータ移行許可を受領したが、今回は調査・移行案まで。

## 2026-12-03 パスキー追加登録・メール共通化のフレームワーク本番反映

- 利用者依頼で検証済みのabb0cd7を通常配布先3件へ本番配布。全82配置先のリリース処理が正常終了し、3配布元それぞれの実行ファイル3,673点が対象コミットと一致。代表本番でログイン画面の再発行リンクから同一ドメインのメール入力画面へ進めることを確認。実利用者へのメール送信は実施していない。
- 配布中の並行編集が後半2配布先へ混入したことを検出し、検証済みコミットを隔離した作業コピーから承認済みのフレームワーク配布手順で再配布して解消。並行作業のソースは保持し、その変更は今回の配布対象に含めない。
- 今回の対象は共通frameworkのみ。FOCUS2・Waaのアプリ所有クラス・固定形式・DSPの反映は別途アプリリリースで扱う。

## 2026-12-03 パスキー変更の全体リリースと再発行画面の幅調整

- 利用者依頼で未反映だったドメイン別管理ログイン対応を含む共通frameworkを通常配布先3件へ先行配布し、FOCUS2共有コードの全17環境とWaa1環境を通常リリース。全18件のrelease API成功を確認。並行リリースとのソースロック競合で未実施となった8環境は、競合終了後にその8件だけを再実行して完了した。旧鍵を失効させるデータ操作は行っていない。
- メール再発行画面のsectionに共通CSSの固定幅1100pxが適用され、カードから入力欄とボタンがはみ出す問題を再現。この画面だけsectionを幅100%へ制限し、狭い端末でbodyの最小幅を解除した。標準入力コンポーネントを維持し、1280/390/320pxで横はみ出しなしと既存の未登録メールエラーを確認。表示修正はf8e07fdとして通常配布先3件へ本番反映済み。

- 最終確認: 3配布元の実行ファイル3,673点が修正版と一致。全18環境とgrowth独自ドメインの計19入口で再発行画面を確認し、代表5入口はPC幅1280px・スマートフォン幅320pxで入力欄とボタンがカード内に収まることを確認。配布後に並行作業で追加された未保存のセッションガード修正は今回の配布対象に含めない。

## 2026-12-17 管理ログイン維持Cookieの廃止と有効期間設定

- 共通ログインの30日remember-meとID補完Cookieを廃止。既存Cookieによる復帰を拒否し削除する。
- システム設定に管理セッション有効時間（分）を追加。0・未設定は480分、ログイン時からの絶対期限。既存セッションは初回確認から開始し、短期運用の30分上限も維持。管理入口・保護DB・パスキー本人確認を検証。本番未反映。代理店・申込み画面の変更は保留。

## 2026-12-17 フレームワーク本番リリース

- 利用者が混在変更を含む全体配布を承認し、39417ebを通常配布先4台へ本番反映。30日ログイン維持Cookie廃止・管理セッション時間設定に加え、Webプッシュ通知とパスキー別端末登録導線の変更を含む。
- 承認済み配布スクリプトが全件正常終了。各配布元の文書を除く3,890ファイルがリリース内容と一致し、代表本番のログイン画面取得を確認。期限切れ・設定保存・Cookie認証拒否は開発環境で検証。本番で480分の実時間経過確認は未実施。

- 2026-12-17: システム設定の管理セッション有効時間を、システムタブのテーブル最下行へ移動。開発環境反映、本番未反映。
- 同日、リリース版 `168d3cf` を本番全4台へ反映。97件の正常応答、各配布元のFFMハッシュ一致、PHP構文、Apache稼働を確認。

## 2026-12-22 管理アプリからのマスターログイン有効時間

- 利用者指定により、managed_masterの30分期限を受信先の管理セッション設定（0・未設定は480分）へ統一。共通LoginControllerと通常管理期限が同じ計算を使い、FOCUS2・Waaの専用ガードも設定時間を受け付ける。ログイン券の60秒・一回限り、鍵管理の本人確認、onetimecodeの30分は維持。
- 共通版・FOCUS2・Waaの隔離Controller/FFMで30分経過後の継続と期限失効、券の再利用拒否・権限・鍵管理制限を確認。共通版で未設定・0・480・90分を検証。通常管理セッション試験とonetimecode26項目も成功。本番未配布、実時間8時間の放置試験は未実施。
- 利用者承認により、別作業の画像配信修正と文書変更を含む9da22dfを通常配布先4台へ反映。配布スクリプト正常終了と99件の成功応答、全配布元の変更5ファイル一致・PHP構文・Apache稼働を確認。FOCUS2 r1178は共有17環境、Waa r162は1環境へコードのみ反映し、全18件の成功・本番定義とメールテンプレート保持を確認。
- PHPの保存期間が24分だった2台も、別途許可された管理者操作でWeb・定期削除の参照値を8時間へ修正。既に8時間以上だった環境は維持し、代表4入口のログイン画面が正常に表示されることを確認。設定時間以上のPHP保持期間も必要。既存の委譲ログインは元の期限を維持し、反映後のボタン操作で新しい期限を使う。
