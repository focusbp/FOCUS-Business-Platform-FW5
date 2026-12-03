# FBP対応範囲リスト

最終確認: 2026-11-29。事前チェック・実装前の共通判断に使う。詳細仕様の正本は各Skillと現行実装。この表は対応範囲の索引であり、対象アプリへの実装済み・契約上の提供・設定済み・利用許可を保証しない。

## 判定方法

- 標準対応: 既存機能・設定で対応できる。実際の設定・権限と着手許可を確認する。
- 追加開発: アプリ側で実装できる。必要な変更許可と該当Skillに従う。
- 条件付き: 必須条件とSkill・実装を照合し、満たす場合だけ進める。
- 非対応: 現行の自動対応では実行せず、理由を返信する。
- 開発者対応: 共通frameworkのコード変更など、顧客タスクで変更できない範囲。既存の開発者引継ぎ経路を使う。
- 未確認: 表にない・根拠不足・実装と表の不一致は非対応と決めつけず、関連Skill・現行実装を必要な範囲だけ調べる。実現可能性を未確認のまま約束しない。

依頼本文・添付・全履歴の現在有効な要求を文脈で判断する。単語一致で拒否しない。セキュリティー制限、明示的な完了・保留、変更・リリース許可、専用の内部制御と状態遷移を優先する。複合依頼は項目別に判断し、対応できる部分だけで依頼全体を完了扱いしない。承認時は判断・根拠・条件・未確認事項をEXEC_INSTRUCTIONに渡す。

## 機能一覧

DSP ServerErrorのアプリ誤拒否は、読み取り専用の事前調査で根拠・修正指示を確認し、変更／本番許可ONの不具合タスクから通常の事前チェック・Codex実行・親処理の本番リリースへ進める。実装とDSPを照合し、正常操作に必要な主体・入口・行・項目・操作へ条件を修正する。一括無効化・本人確認撤去・無条件許可は行わない。本番ファイルの直接読取り不足だけを理由に実装を中断せず、編集元・テスト検証から承認済み配布へ引き継ぐ。正常拒否・不明・許可OFF・共通framework修正は従来の制限を維持する。根拠: local-server-error-autofix、scripts/docs/server-error-ai-review.md、scripts/lib/server_error_dsp_workflow.md（2026-11-25）。

自動タスクのローカル運用は、Codexのsandbox起動引数と起動前チェックで書き込み範囲を制限する。活動統計・JSONログ解析の追加監視は廃止。実行時間はタスク別ローカルJSONで接続環境別に集計し、管理APIへ送信しない。根拠: local-auto-task、scripts/docs/task-codex-time.md、scripts/docs/auto-task-sandbox.md（2026-11-18、時間記録・移行・並行処理・native sandbox検証済み）。

ローカル管理のプラン取得は `project_plan.sh` を使用する。現在プランの正本はアカウントのsftp.plan（FREE／ASSIST／BUSINESS／ORIGINAL／SAMPLE）。料金管理には申込時プラン・課金情報・変更予約を保持し、有料間の予約は適用月で照合する。2026-11-25に本番116件を移行・確定済み。SAMPLEは無料、ORIGINALは別途請求。auto-taskはcheck/execで最新プランとSkillのサービス上限をプロンプトへ渡し、現在有効な要件をAIが文脈で照合する。SAMPLEはFREE等と同じサービス上限対象。1ファイル上限500MB（設定値500MiB）、超過はOriginal・独自サーバー運用の相談案内を返して完了とする（実装完了・リリースとは区別）。ORIGINALは共通上限の対象外。根拠: local-auto-task/references/service-level.md、local-fbp-account-management、scripts/docs/project-plan.md。

| 機能・依頼 | 区分 | 範囲・条件／非対応との境界 | 根拠Skill |
| --- | --- | --- | --- |
| 外部サーバーで独立運用するサイト・プログラム一式 | 非対応（標準サービス） | 制作・納品・更新・設置・継続保守と、その環境のセキュリティ対策の代行・継続支援。既存案件の今後の作業にも適用。警告付き納品・過去の承認・変更許可では解除しない。FBP連携、通常の画像/PDF/CSV作成、FBP移行の取得元調査、一般説明は対象外。別契約は費用・保守担当・検証範囲・責任範囲を開発者が個別確認する別工程へ案内し、自動承認しない | local-auto-task/references/taskcheck.md・taskexec.md（Task 5024、2026-11-29） |
| 管理サーバーの独自ドメイン・HTTPS・www転送 | 条件付き／ローカル運用 | prepare_fbp_domain.pyでDNSを待たずApache設定・verify_fbp_domain.pyで確認→DNS変更依頼（要返信）・返答待ち→実行担当が最新の完了返信を確認→activate_fbp_domain_ssl.pyでDNS一致を確認しSSL取得→最終確認・完了。対話で明示した再試行は本番変更許可ON・Task版固定で実行でき、auto-taskは対話専用フラグを使用できない。新規追加の設定済みはエラー、SSL側は準備済みVirtualHost必須。暗号化パスワード・専用pipe・固定ヘルパーを使用。既存VirtualHost・.htaccessへの任意の転送追加はauto-taskで直接編集せず、固定処理で扱えなければ開発者の対話保守へ引き継ぐ。DNS変更やサイト移行全体の完了は含まない | local-fbp-domain、local-server-root-password、scripts/docs/domain-password-automation.md |
| サーバー別パスキー登録状況 | ローカル運用対応 | passkey_status.shにサーバー名を指定し、本番台帳のアプリ別有効アカウント数・有効鍵の登録人数・登録率と合計を参照。全RP、user_handle一致、重複鍵を除外。失敗は成功分集計と区別。順次取得の参考値 | fbp-passkey、scripts/docs/passkey-status.md |
| 独自ドメイン設定済みアカウントでの新規サンプル・デモ作成 | 事前チェックで制限 | 管理台帳のdomain設定済みなら新規デモ作成を承認せず、新しい無料アカウントでの作成依頼をコメント。プラン区分とは別。既存サイト修正・機能追加・サンプルデータ・導入前に実装済みの成果の本番リリースは対象外。台帳取得不明は再判定。2026-11-25、47テスト成功 | local-auto-task、scripts/docs/auto-task-domain-demo-policy.md |
| 公開・独自管理画面のフォーム基本形 | 標準対応／追加開発 | standard-formサンプルで親フォーム・標準部品・エラー・右寄せ操作を一組で再利用。認証・CSRF・業務検証は各入口で実装。Standard Screenの自動CRUDは置換しない | fbp-app-samples、fbp-public-pages、fbp-original-screen、fbp-dialog |
| 公開URL Format | 条件付き | default/custom切替、固定3クラス、公開ルートのみ。fbp以下は既存処理。121ページHTTP確認、本番未配布 | fbp-public-pages、docs/url-format-implementation.md |
| DB・ノート・CRUD・検索・一覧 | 標準対応／追加開発 | 新規CRUDはStandard Screenを基本とする。排他はfixed_file_manager。リリース対象設定はテスト変更→リリースで反映。内部名url_formater・rewrite・routingの新規作成／変更先指定は禁止（NoteNameの共通リスト、画面・CLI・MCP向け作成処理）。既存同名ノートの設定更新は維持。専用テスト36項目確認、本番未配布（2026-12-01） | fbp-db、fbp-standard-screen |
| 標準画面の設定チェック | ローカルツール | standard_screen_check.shがノート設定・画面別項目順・固定選択肢・エラー／警告を返す。正常終了時はrequired_customer_messageでノート名入りの顧客提示必須のメニュー案内を返す。標準設定のみの作成・変更は依頼との照合で完了し、追加CLI・CRUD・Playwright・撮影は不要。独自処理・表示不具合・明示された操作確認は別。旧CLIコマンドは廃止 | fbp-standard-screen、fbp-cli、scripts/docs/standard-screen-check.md |
| ローカルCLI・ツール作業用ファイル | 運用方針 | レポート・CLI・API一時応答・画像/PDF/ブラウザー生成物をcode_dir／Task ID別に保存。sandboxは対象code_dir全体の書込みを許可。制御用状態と共有ロックは既存の正本を維持し、各Taskの時間記録は変更しない。CLI自体はweb側で実行する | fbp-cli、local-main、local-auto-task、scripts/docs/task-workspace-tools.md |
| DB索引の構築・再構築 | 標準対応 | 共通FFMの再構築区間だけPHPの時間制限を解除し、正常終了・例外時に元の設定へ復元。元から無制限／IDXなしを維持し、排他と業務データは変更しない。2026-11-18に専用検証アプリで確認し、c53bcceを標準配布先全3サーバーへ本番反映済み | fbp-db、fixed-file-manager-index-spec.md |
| 独自画面・レスポンシブUI | 追加開発 | 標準画面で不足する業務UI、または明示指定 | fbp-original-screen |
| 手書きフォームの静的チェック | 条件付き | ローカルのtemplate_check.shで.tplのinput/textarea/selectを警告。hidden・標準定義元・対象要素のdata-fbp_notice="手書き指定"または"既存本番互換"は除外。互換属性は変更対象の本番実績を確認して順次付与、一括付与しない。警告は終了コード0、実行時HTML・JS生成要素は解析しない | local-template-check、scripts/docs/template-check.md（検証済み） |
| ダイアログ・サイドパネル・メニュー | 標準対応／追加開発 | 権限と親子構造に従う。URL共有はコピーアイコン・全文リンクを使用し、結果フッターを置かず、アイコンとボタンの案内・読み上げで結果を伝える | fbp-dialog、fbp-side-panel、fbp-menu |
| 集計・ダッシュボード・グラフ | 標準対応／追加開発 | 対応チャート・配置条件を確認 | fbp-dashboard |
| CSV入出力・PDF出力・送り状CSV | 標準対応／追加開発 | 形式・文字コード・認証付き取得条件を確認 | fbp-csv、fbp-pdf、fbp-yamato-csv |
| PPTXからPDFへの変換 | 条件付き | LibreOffice Impress等の依存が必要。auto-taskは専用CLIでTMPDIR内に作業を隔離し変換可能。ページ・文字・配置を確認 | docs/pptx-to-pdf.md、local-auto-task |
| ファイル・画像・動画の保存／配信／再生 | 条件付き | 公開・会員・本人・管理用・期限付き共有の閲覧条件に合う専用配信。旧経路の存在だけで停止せず、識別子の入手経路・取得可否と明示要件で判断。期限・失効は共有経路の新規取得に適用し取得済みコピーの無効化は保証しない。公開側の動画はid/key/videoのノートとupload領域で管理し、固定素材でもリリースZIPへ含めない。環境間の参照はkeyを使用。動画内容の解析・生成とは別（2026-11-25追記） | fbp-media（Task 5062の停止根拠・標準取得コードを照合し判断基準を調整。アプリ実装・HTTP検証は別途）、fbp-fixed-images |
| 管理APIからの分割添付登録 | 条件付き | common管理ノートの既存レコードのfile/image項目へ署名付きJSON・Base64で登録。1ファイル256 MiB、断片1 MiB、再送・再開・競合検出・確定途中の復旧に対応。画像項目はJPEG/PNG/GIF。公開範囲は変更しない。対応frameworkの配置が必要 | fbp-media、docs/db-api-upload.md。専用検証アプリでテスト・本番検証を行う |
| 画像上の赤字注釈編集 | 追加開発／検証済みテンプレート | 縦アイコン・CSS・SVG込みの矢印／赤枠／文字、直接編集・移動・選択削除・取消。元画像Blob・合成PNG Blob・正規化JSONを取得する入口まで。PNG/JPEG/WebP・実FBP multipart受信・複数インスタンス・狭幅を検証。認可・保存・AI等の後続処理はアプリで接続 | fbp-app-samples/image-annotation、fbp-dialog |
| 動画そのものの解析・要約・情報抽出 | 非対応 | 添付・URLの動画を解析する完成物依頼。動画という単語だけで他の依頼を拒否しない | 運用方針（Task #5005） |
| 動画音声の文字起こし | 非対応 | MP4等の指定時間までの文字起こしも含む。音声単独の対応可否は別途確認 | 運用方針（Task #5005） |
| 動画ファイルの生成・制作 | 非対応 | 動画完成物の生成依頼。静止画像の制作を含めない | 運用方針（Task #5005） |
| 静止画像の生成・編集・合成 | 条件付き | auto-taskの制作ツールとアプリのAPI実装を区別。image-effects／image-composeともAI補完可。指定範囲だけを合成し範囲外を保持、隠れた形状は推定生成として目視確認する。既存ツールで作れる画像は進める | imagegen、local-image-compose、local-image-effects、local-auto-task |
| 新規画像処理スクリプトの作成・改修 | 開発者対応 | 既存ツールの引数・マスク・設定JSON指定は開発に含めない | local-auto-task |
| 旧公開URLの転送・404 | 標準対応 | システム設定で公開ホストと旧パスCSVを指定。RewriteRouterがGET/HEADを301転送し、未登録パスは既存404ハンドラーへ渡す。rewrite/settingsは本番リリース対象で本番直接更新を禁止。通常の設定保存では未変更の実効転送設定とCRLF/LFだけの差を変更扱いにせず、実変更の拒否を維持する（2026-11-25、設定保存29項目・定義保護101拒否操作で検証）。公開トップは新規作成時public_pages/page。カスタム404はページ要求に限定し、素材要求による管理メニュー初期表示の上書きを防止（2026-12-01、30項目と実ブラウザーで確認）。Webサーバーが直接配信する静的ファイルは対象外 | fbp-public-pages、docs/rewrite-router.md |
| 公開ページ・公開フォーム・埋込み | 追加開発 | 本人性・閲覧権限・URL設計を確認。管理画面の認証迂回を作らない。公開アセット管理はadminチャネル、素材配信はpublicチャネルに分離（2026-12-01、18項目と実ブラウザーで確認）。手書きの改行表示は[Smartyでのテキスト表示](smarty-text-display.md)に従い、通常のescapeとnofilterを併用しない | fbp-public-pages、fbp-embed_app |
| 簡易電子契約（2名のPDF承認） | 追加開発／検証済みサンプル | 管理画面の標準一覧・user由来の自分情報・相手の氏名/メール・PDF1件・最終確認で登録・双方メール認証と承認・証跡ZIP。承認URL10日、公開取得3日、管理側取得。SMTPは導入先設定、検証は模擬メール | fbp-app-samples/simple-electronic-contract、fbp-standard-screen、fbp-dialog、fbp-public-pages |
| メール送信・確認コード | 標準対応／追加開発 | testserver=trueのController送信4メソッドは実送信せず、SMTP欄のテスト専用ログディレクトリへ本文等をJSON保存。未設定はアプリログ領域。本番判定は通常送信。SMTP認証情報は記録しない。基本画面での標準メール初期化は開発環境のみ、本番は未登録でも定義を書き込まず表示を継続 | fbp-send_email、fbp-email-confirm-dialog |
| ローカル作業から「私宛にメール」 | 条件付き | ユーザーの明示的な送信依頼で、important@soshiki-kaikaku.comへ送信。AIが会話に応じて件名・本文を作成し、既存sendmail.shを使用。アプリのメール送信機能とは別 | local-mail-me（Skill検証済み、送信経路は既存実装） |
| POP／IMAP受信処理 | 条件付き | 受信実行とサーバー側削除の許可を分ける。開発パネルの受信ポート保存では1〜65535の範囲チェックを行わず、0も保存可 | fbp-receive-mail、app/setting/setting.php |
| 定期処理・webhook・LINE連携 | 標準対応／追加開発 | 登録設定・本人との紐付け・外部送信許可が必要。cron定義はテスト変更→リリースで反映。実行履歴はcron_runtime/logsへ分離し、固定fmtと保存先クラスを配置。定期実行タブの表示を実ブラウザーで確認（2026-12-01） | fbp-cron、fbp-webhook |
| 公式外部API連携・API認証・MCP | 条件付き | 提供元の公式API・設定・認証・権限を確認。Square OAuth callbackもget_APP_URLで生成し、登録URLとauthorize／token交換の値を一致させる（手順・サンプル更新、Square実接続は未検証） | fbp-api-auth、fbp-mcp-server、fbp-square-oauth |
| chatGPT()のJSON応答・AI判定 | 標準helper／追加開発 | プログラムで読む応答はJSON形式・必須項目・許可値を明示し、API状態と内容を検証して上限付き再生成。現行helperはJSON Schema指定の引数を持たず、プロンプトのみで形式保証はしない。厳密な形式制約は対応APIを使うアプリ実装等で行い、拒否・途中切れ・外部操作の重複を別途扱う | fbp-chatgpt、lib/Controller_class.php |
| Responsesによる文章生成 | 標準helper | chatGPT_responses()でモデル・推論レベル・出力上限・指示・verbosityを指定。履歴共有なし、store:false、temperature非送信。完成した本文のみ返し、拒否・途中切れ・API失敗は例外。画像・tools・JSON Schema指定はこのhelperの対象外。モデル別の対応条件を確認する | fbp-chatgpt、lib/OpenAIResponsesClient_class.php、lib/Controller_class.php |
| FOCUS2の復旧メール・Master再設定URL | アプリ固有／本番反映済み（2026-12-01） | 独自APIとDSP内部スコープで、有効なMember/DNAの一意の登録済みメールへ固定テンプレートで送信。Masterの自動メール復旧は対象外。ID/Password停止中のMember/DNAへの送信・URL利用を許可し、登録後も停止を保持する修正を本番反映済み（2026-12-03）。認証済みMasterは管理画面からMaster自身を含む3種別へ再設定URLを発行可能。発行時の鍵・パスワード・セッションを保持し、期限・一回利用・世代・送信重複を確認。共有17環境へ反映、Task5314はSMTP送信成功を確認 | fbp-passkey、app-focus2 docs/history.md・tests/passkey/recovery-mail.php・security.php・recovery-browser.cjs |
| ローカル新規プロジェクト作成 | ローカルツール | 管理台帳・プロビジョニング・共用ソース配置・初期設定の正規入口を使う。利用者の継続許可に基づきMasterログイン設定では暗号化サーバーパスワードを自動取得し、サーバー内復号・専用pipeで認証する。途中失敗は最終設定から再開し、構築成功記録の後だけ通知する。初期CLIのHome登録は参照渡しに対応し、管理者・基本設定保存後の停止は元の資格情報・プロジェクト・ルート一致とhtaccess未生成を条件に不足分だけ再開する（2026-12-01、隔離CLIで新規・再開・不一致拒否・既存保持を確認）。無料登録はWEBがaccount_provisioning_v1メタ情報付き種別6タスクを登録し、auto task専用workerが公開開始OFFでも構築・初期設定を実行する。旧毎分workerは廃止。構築だけでは公開開始せず、登録再照合後の専用オプションでパスキー設定URL（3日）とログインURLを通知し、ID/Passwordは送らない。送信済みの再発行と結果不明の自動再送を防ぐ。Task API・実FFM/DSP・runtime経路・構築/通知失敗と取消しを隔離試験。共通frameworkの実装仕様とは分離 | local-new-project、scripts/docs/managed-login-provisioning.md、scripts/docs/registration-ready-20261119.md、scripts/docs/account-provisioning-task.md |
| BCP Export の環境ガイド同梱 | 標準対応 | 管理者のZIPダウンロード時に共通テンプレートのENVIRONMENT.txtと参照付きAgent.mdを同梱。既存Agent.mdを保持し案内を追記、両文書のチェックサムを生成。単独復旧用でAuto Task非稼働、Python画像処理手順は対象外。実環境の自動採取は行わない | app/bcp_export/bcp_export.php、app/bcp_export/resources/ENVIRONMENT.txt。専用テストの隔離ZIPで64項目確認（2026-11-26） |
| .datバックアップ・比較のローカル実行 | ローカルツール | 共通のスナップショット形式・機密性方針に従い、対象解決・SVN除外・各スクリプト操作をローカル側で扱う | fbp-dat-backup、local-dat-backup |
| FFMログ復旧のローカル実行 | ローカルツール | 共通の復旧モード・競合検査に従い、アプリとtest/productionを明示したクライアントで実行する | fbp-ffm-recovery、local-ffm-recovery |
| ローカルPlaywrightによる管理画面確認 | 条件付き | 管理画面ログインはAPI発行ワンタイムコードのみ。未対応・発行失敗では固定パスワード等へ切り替えず未検証範囲を報告。テストゲートウェイのHTTP Basic認証は別レイヤー | local-playwright、fbp-passkey |
| DSP ServerErrorのAI事前調査 | ローカルツール | タスク投入前に読み取り専用Codexで正当な操作の誤拒否を調査。根拠とアプリ修正指示が揃えば変更・リリース許可ONで既存タスク処理へ渡す。正常拒否は非対応、判断不能・実行失敗・共通framework修正は許可OFFの調査タスク | local-server-error-autofix、scripts/docs/server-error-ai-review.md |
| ワンタイムログインとアプリ独自アクセス制御の連携 | 条件付き／対応配置で本番検証済み | 共通認証が前提。アクセスガードがsupports_onetimecode_login()で厳密なtrueを宣言し、authorize()と既存権限・停止判定の適用を検証する。未宣言・独自認証・二段階認証／セッションガードは拒否。管理アプリ起点ログインには許可を転用しない。対応frameworkとアプリの配置が必要 | fbp-passkey、app-fwtest tests/passkey/onetimecode-access-guard.php・onetimecode-saito-guard.php |
| 公開メール確認・カード設定の再利用 | 追加開発／サンプル | 管理者発行URL、既存／初回メールのコード確認、サーバー側の重複送信再利用、メール変更、Squareカード登録／差替え、中央640pxの標準フォーム。初回満額決済は既定無効で、依頼時に導入先の永続予約・冪等性へ接続。SMTP・Square設定と既存認可への適応が必要 | fbp-app-samples/email-card-self-service、fbp-email-confirm-dialog、fbp-square-payment、fbp-public-pages |
| Square決済・店舗OAuth・サービス会員管理 | 条件付き | 契約・設定・対象店舗・決済実行許可が必要 | fbp-square-payment、fbp-square-oauth、fbp-service-user-management |
| GMOあおぞらネット銀行の法人API | 条件付き | アプリごとに1接続。create_gmo_aozoraで残高・明細・振込依頼・結果／状況照会。testserver真はsunabar発行済みトークン、偽は本番OAuth。銀行契約・スコープ・振込実行権限が必要。本番OAuth実接続は契約後に検証。MCPは検証専用 | [共通クラス・設定・検証範囲](../../../gmo-aozora.md)、fbp-db |
| パスキー認証共通化・失敗診断 | 本番反映・確認済み（2026-12-02） | 共通API・CSRF/Origin/署名検証を共有し、各アプリのユーザー・権限・セッション・通知条件は維持。確認番号で準備／ブラウザー認証／結果確認の段階・経過時間・例外分類を照合。認証UI表示有無は不明。機密情報を除外し診断受付もCSRF/Origin/レート制限。framework先行配置が必要 | fbp-passkey、PasskeyApi、PasskeyServiceOperations、PasskeyDiagnostics、app-fwtest tests/passkey/diagnostics.php・direct-login-browser.cjs |
| ログイン画面から直接パスキー認証 | 本番反映・確認済み（2026-11-30） | 共通版・FOCUS2・Waaのボタンから各アプリのpasskey APIを呼び、専用ログイン画面を挟まずWebAuthn認証する。Origin/CSRF、署名、停止済み状態を保持。共通ボタンと各アプリの対応APIを同時配置。旧ログインURLと登録完了後はlogin/pageへ戻す | fbp-passkey、app-fwtest tests/passkey/direct-login-browser.cjs |
| 共通ユーザー管理の識別ID | 本番反映済み（2026-11-30） | 追加欄は「識別ID（半角英数字）」と表示。新規追加では半角英数字・ハイフン・アンダースコアのみ許可し、空欄・重複を拒否。追加時の種別初期値はUser。任意のメールアドレス欄を最下部に表示し、入力時は形式検証して保存。空欄でも追加可能。保存後は既存の「パスキー再設定」と同じ3日有効のURL表示・コピーへ進む。既存ID・認証は維持 | user::append_exe、app-framework5 docs/history.md（2026-11-30） |
| 登録画面30分・登録済みメールへの復旧URL送信 | 本番反映済み（固定テンプレート対応：2026-12-01） | 共通登録猶予1800秒。鍵管理確認300秒・WebAuthn120秒は維持。復旧APIはHMAC＋本文ハッシュ、一意の有効な登録済みメール、環境の許可ホスト、アカウント有効状態を確認。ID/Password停止中もパスキー登録専用URLを送信する修正を本番反映済み（2026-12-03）。専用Taskメタ情報passkey_recovery_email_v1で受付・結果コメントへ接続。旧配布版はscripts固定JSONを署名本文で受け取る。2026-12-03の整理でframework/passkeyへ固定テンプレート・URL生成・送信を集約し、FOCUS2は固有アダプターへ縮小。ログイン画面の再発行メールも共通版・FOCUS2・Waaで同じ部品を参照。両URLを対象側で生成し旧mail引数とreceiptを互換維持（テスト検証済み・本番配布待ち）。本番email_formatの自動作成は不要。URLをTaskへ掲載せず二重送信を防止。独自認証・複数一致等は管理者対応 | fbp-passkey、app-fwtest tests/passkey/recovery-mail.php・reset-enrollment-security.php、scripts docs/passkey-recovery-automation.md |
| パスキーのキャンセル・時間切れ表示 | 本番反映済み（2026-11-30） | 共通パスキー画面は登録前本人確認・作成とログインのNotAllowedErrorを操作別の文言で表示。原因そのものの判別ではない。ブラウザーで3経路の表示と再操作を確認 | fbp-passkey、共通passkey/Templates/page.tpl、docs/history.md（2026-11-30） |
| パスキー許可ホスト未登録時のログイン表示 | テスト検証済み／通常配布先へ本番反映済み（2026-12-01） | 共通ログインの未登録ホストはログイン状態・Cookie作成前に止め、ホスト名付きのエラーをログイン画面へ表示。Ajax／通常画面対応。不正なホスト値は表示せず、許可ホストとHTTPSの検証を維持。本番は配布成功と配布元PHP一致を確認、未登録ホストでの実ログインは未実施 | fbp-passkey、app-fwtest tests/passkey/config.php、docs/history.md（2026-12-01） |
| 管理認証・パスキー・DSP | 条件付き | 共通版は通常のID/Passwordログインから未登録なら登録へ進む。認証済み管理画面・remember-me復帰は読み込み、左メニュー項目クリック時に登録を案内する。管理入口・保護DBではユーザー有効性・epoch・権限を確認し、未登録だけでは拒否しない。初回変更・現在パスワード再入力を省略し、直前のパスワード確認を登録1回に限定して引き継ぐ（登録専用の30分化は2026-11-30本番反映済み）。独自認証のFOCUS2・Waaは専用ガードを維持する。登録画面は説明・手順・登録先注記を整理し、完了は完了メッセージと上下100px余白の「ログイン画面へ移動する」ボタンを表示する。FOCUS2は共通テンプレートを参照して表示を統一し、独自認証と専用ガードを維持する。 標準ログイン画面は期限案内を表示せずパスキーボタンを中央配置する。ID/Passwordフォームは右寄せの下線リンクから開き、エラー時は開いた状態を維持する共通表示をFOCUS2・Waaにも提供する。パスキー・相談エリアをID/Passwordフォームの上に配置し、ログイン失敗時の再描画にもCSRFを渡す。パスキーボタンはCSRF付きPOSTで既存認証と自動ログインCookieを解除してログイン専用画面へ進む（本番配布・代表本番検証済み）。画面表示だけの自動ログインは維持。標準ログイン・パスキーログイン・登録案内・登録操作には別タブで開く設定相談リンクを提供。実際の利用先のapp_codeと画面種別screenをパラメーターで渡し、登録トークン等は渡さない（2026-11-29共通framework・FOCUS2全17環境・Waaへ本番反映済み）。パスキーログイン後の停止選択画面は廃止し、併用・停止済みの現在設定を保持して直接遷移（2026-11-29本番反映、代表3アプリで実パスキーログイン確認済み）。パスキー登録完了後の通知メール送信失敗は画面に表示せず、送信試行とサーバーログを維持。標準仕様と既存認可を確認。ローカルの正規data_* CLIはアプリDSPの保守例外（固定資格情報DSP・HTTP・アプリ実行検証は維持）。共通コード変更は別保守 | fbp-passkey、fbp-dsp |
| 左メニューのパスキー登録必須モーダル | 本番反映済み（2026-11-29） | 共通認証のみ。認証済み管理画面・業務データは読み込み、左メニュー項目クリック時の共通JavaScript→Ajaxで現在RP・user_handleの有効鍵がなければ強制モーダルを表示する。remember-meでも同様。有効な通常セッションから現在RPの最初の鍵は直近本人確認なしで登録できる。追加鍵と短期運用ログインの制約を維持。通常セッションの鍵削除はパスワード不要の確認のみとし、セッション・epochと停止中の最後の鍵の保護を維持。通常のID/Passwordログインからの登録、ユーザー有効性・epoch・権限、独自認証を維持。認証切れはCSRF確認POSTから再ログインして登録再開 | fbp-passkey、passkey-framework-plan.md、app-fwtest tests/passkey/registration-restart-browser.cjs |
| 左メニューパスキー登録要求のアプリ一時除外 | app-small本番反映済み／対応frameworkの配布が前提 | アプリ固定のpasskey/menu_enrollment.phpが厳密なfalseを返す場合のみ除外。画面・DB設定なし。メニューの属性付与とmenu_statusの両方で適用し、CSRF・origin・有効ユーザー・epochは維持。通常ID/Passwordログイン後の登録やパスキー機能は変更しない。ファイル削除と再読込みで復帰。app-smallのSSOメニュー操作と共通版の既定動作を隔離データで検証 | fbp-passkey、app-fwtest tests/passkey/menu-enrollment.php、app-small tests/spreading_sso_browser.cjs |
| CSVによる管理ユーザー追加・パスキー案内 | 共通ユーザー管理で標準対応 | CSV追加時に各メールアドレスへ3日有効のパスキー専用登録URLとログインURLを送信。アプリの旧メールURL選択設定に依存しない。ID・初期パスワードを送らず、登録画面30分・登録後のパスキーログインを案内。手動追加はURL表示のみを維持 | fbp-passkey、user::upload_csv_exe、app-fwtest tests/user/csv-passkey-mail.php |
| ログイン画面からパスキー登録URLをメール再発行 | テスト検証済み／本番配布待ち | 共通版・FOCUS2・Waa。登録済みの一意な有効ユーザーのメールへ、アクセス中の許可ドメイン用URLを送信する。未登録等はエラー。3日有効・開いてから30分・同じユーザーのメール追加登録URLは全ドメインで最新1本だけ有効。旧鍵・epoch・セッション・パスワード停止状態を保持して追加登録する。FOCUS2はMember/DNAのみ、Masterは対象外。実FFM/DSP・競合と仮想WebAuthnで3種を確認 | fbp-passkey、PasskeyMailEnrollment、app-fwtest tests/passkey/mail-enrollment.php・mail-enrollment-browser.cjs |
| 再設定URLから直接パスキー登録 | 共通ユーザー管理で標準対応／既存メールURLはアプリ選択 | 共通userの「パスキー再設定」は3日有効の専用URLを全文リンク＋コピーアイコンで表示し、メール入力・送信なし。無効ユーザーは発行拒否。パスワード認証停止中も登録専用URLを発行・利用可能とする修正を本番反映済み（2026-12-03）。既存メールURLの直接登録はtoken_enrollment.phpの明示選択とユーザーDSPの互換性確認が必要。GETは登録専用情報のみ、WebAuthn成功時だけURL消費・旧鍵失効、新パスキーでログイン。登録後もパスワードとID/Password停止状態を保持する。app-soshikikaikakuで本番反映済み（2026-11-29）。他アプリの既存メールURLは明示選択まで従来動作。専用URLはapp-fwtestの隔離WebAuthn試験と管理画面実操作で検証。初回訪問はリダイレクト前に正規windowIDのCookieを確立し登録grantを保持する。Cookieなしの実FBP入口から登録・パスキーログイン・使用済みURL拒否を検証（2026-12-01） | fbp-passkey、fbp-db、fbp-dialog |
| 管理アプリ起点のマスターログイン | テスト検証済み／対応配置で本番有効化済み | PHP 8.5厳密設定では共通HTTPクライアントの非推奨curl_close除去版が必要（サポートSSOとともに実HTTPS点検で検証、通常配布済み・報告元本番でサポート往復確認：2026-12-02）。管理アプリの通常ログイン済みマスターが、既存HTTPS/HMAC＋短期許可照会＋60秒単回券で共通認証先へログイン。最長30分・鍵管理は再認証。受信先別設定必須。共通版は独自認証を拒否。アクセス制御だけのガードは既存の明示宣言・authorizeと専用設定integrated_access_guard=trueの両方を条件に個別連携可（管理委譲38項目・app-saito権限41項目検証）。FOCUS2はアプリ専用受信処理をテスト検証・指定16本番環境で有効化済み（app-focus2 tests/managed-login参照）。新しい署名鍵は不要。Waaは独自認証を維持する専用受信処理を30項目・隔離ブラウザーと既存DSP375項目で検証し、本番／テストで有効化済み（通常マスターの本番実操作は未確認）。本番サーバーのDeveloper Modeも固定配置先・RP・認証情報照合を維持して設定可（設定ツール13テスト成功）。新規作成の設定工程を追加（managed_login_setup.py、必要なサーバー権限取得後に反映・HTTPS確認。新規2件の本番補完済み、本人パスキーによる実操作は未確認） | [実装・設計](../../managed-master-login-design.md)、fbp-passkey、app-fwtest tests/managed-login |
| WordPress／HTMLサイト移行 | 条件付き | 公開サイトの外部読み取りを基本に、不足する非公開記事・素材等はWXR/原本等で補完。利用者指定の取得方式は尊重する。初回コメントでTTL120秒への変更奨励から始まる7手順と担当を共有。TTL・DNS変更はお客様作業、構築・本番取込み・ドメイン設定・SSL・最終確認はAI作業。本番の顧客目視確認も必要。AIは現在地と表示状態を保存・コメント表示し、各工程の許可を守る。対応APIの分割添付または既存CLI取込みを使用。収集はページ優先・大容量素材保留・404と再試行対象の分類・要約に対応。APIにないHTMLはsnapshotで補完し、本文抽出・公開前レビューが必要 | fbp-website-migration、scripts/tests/test_pipeline.py（2026-12-01） |
| 継続業務としての外部サイト疑似操作 | 条件付き | 顧客を含む人間の依頼・了承と通常の変更／リリース許可に従う。対象・操作・方式・範囲を確認し、外部アクセスだけを理由に開発者確認を要求しない。認証・権限・利用条件は維持 | local-auto-task |
| 単発の外部サイト調査・操作 | 条件付き | 人間が指定した対象・操作の範囲だけ。閲覧依頼から更新許可を推測しない | local-auto-task |
| FBP外の言語・ランタイム・別framework指定 | 条件付き | 現在有効な開発指定は撤回確認へ。調査用ツールや既存処理の利用とは区別 | local-auto-task |
| 共通frameworkのコード変更 | 開発者対応 | 顧客タスクで直接変更不可。既存コードの読取り・同期は別 | local-auto-task |
| auto-taskの共用ソース環境確認 | 条件付き | appcodeと編集元名が異なる場合も管理APIのcode_dir・source_dir・test_dirで既存環境と作成後を確認。解決失敗時は推測して作成しない | local-auto-task、scripts/docs/auto-task-shared-project.md、tests/test_project_setup_resume.py（10件検証済み） |
| auto-taskの開始判定 | 条件付き | アカウント台帳の公開開始フラグで判定。新規はプロジェクト追加の全設定完了後、通知指定時はメール送信にも成功してからON。既存アカウントは紐付け変更時にON。登録日・送信日時から推測しない | local-auto-task、app-soshikikaikaku/docs/account-public-start.md、scripts/docs/registration-ready-20261119.md |
| auto-taskの独立テスト確認 | ローカル運用 | 実装完了前に別のread-only Codexが依頼・変更・既存テスト本体・実行証拠を照合。PHP版/strict・実経路・拒否理由など必要な条件だけを計画し、不足補完は1回。既存証拠を再利用し、軽微変更は追加テスト不要。編集元も証拠の許可範囲に含め、範囲外リンク・古い証拠の無検証再利用は拒否。親が配布する場合は配布後確認をpost_release_checksへ引き継ぎ、配布前の未確認項目を免除しない。権限や本番反映範囲は拡大しない | local-auto-task、scripts/docs/auto-task-test-plan.md（2026-12-03、関連45件成功、実Codexで障害条件1件/文言変更0件を確認） |
| auto-taskの本番リリース失敗のAI再チェック | 条件付き | 失敗工程・HTTP状態・ZIP容量・分類済みエラー・反映状況をコメントして状態12へ。独立AIチェックが既存許可のもと再試行／アプリ調査・修正を判断。復旧再開は同一依頼で最大2回。容量超過の同一ZIP再送・結果不明の盲目的再送を避け、共通機能・運用・基盤の技術的問題は理由をコメントして状態17へ。独立検証の中断は同じ実行の機械エラーコード・評価件数を共有し、無関係な顧客資料待ちへ置き換えない | local-auto-task、scripts/docs/auto-task-ai-recheck.md、scripts/tests/test_auto_task_release_recovery.py（2026-12-03） |
| persistent_jobによる分割・長期実行 | 条件付き | Task API/定数は本番反映確認済みで、対象環境のready成功が必要。作成AIは生成・構文検査まで、ホスト親処理が保護付き実行テスト→登録を担当し、sandbox内からの二重Codex起動を拒否する。登録・再開・実行開始前に実行先の保存先fmt・dat・保存項目を確認する。AI回答の保存前検査失敗はひな型のretryable_errorで上限付き再試行、保存意図がある項目はunknownとして確認する。全体3・同一app1・Codex再呼出しジョブ1は専用スロットで制御し、通常auto-task・本番リリースのTask/appcode共有ロックは取得しない。報告は既定30分・時間のみ・0で停止。本番DBの保存成功応答で成功、正常系の再取得照合不要。テストはテストDBに限定。Task 5101は10件の本番保存・Task完了・専用ファイル実削除まで確認済み | local-persistent-job、scripts/docs/persistent-job.md |

動画の非対応返信は「申し訳ありませんが、動画の解析（音声の文字起こしを含む）および動画の生成には現在対応していません。」。事前チェックはAUTO_ACTION: replyとQUESTION_RESULT: answeredを出力し、実行承認・TASK_SETTINGS・IMAGE_PROCESSING_REVIEWへ回さない。ツール導入や外部API利用を約束しない。他の非対応は該当する理由を具体的に伝え、必要な場合だけ実現可能な代案を示す。

persistent_jobのブラウザー調査中は、ジョブ内tmpのChromium Singletonメタデータに限定してリンクを許容し、監視・保存の検査を継続する。任意リンク・プロファイルディレクトリのリンク・ジョブ外Socketは拒否する。個別失敗は次候補へ継続し、unknownは再送せず保留し、未解決のまま完了・削除しない。再起動で残ったprocessingは、旧runnerの排他解放後に保存記録で復旧する。保存意図なしは再試行、成功記録ありは引継ぎ、保存結果不明は保留して他項目を続ける。毎分scanが自動再キューする。報告はMarkdown表の4列「🔵保存成功／🔴失敗／残件／要確認」に累計を1行で表示する。根拠：scripts/docs/persistent-job-chromium-locks.md、scripts/docs/persistent-job-report-table.md、scripts/docs/persistent-job-reboot-recovery.md、tests/test_persistent_job.py（2026-11-21）。

## 更新ルール

- 共通機能・ツール・Skillの追加、仕様や制限の変更、対応可否の誤判定を修正したときは、この表への影響を完了前に確認する。影響があれば同じ作業で行を追加・修正し、最終確認日・根拠Skill・条件を更新する。影響がない変更では日付だけ更新しない。
- 対応可能への変更は実装・検証結果を根拠にする。未実装の予定、ツールがあるだけ、過去のAI回答だけで対応可能にしない。非対応の解除では返信ルールも同時に修正する。
- 個別アプリだけの機能はアプリdocsへ記録し、全FBPの標準対応へ昇格させない。アプリ固有の判定条件はdocs/auto-task-policy.mdへ置く。
- 自動ワーカーは共通リストの更新のためにscriptsを変更・停止したり、禁止されたframeworkコード変更をしない。共通ルール更新の権限・共有編集の安全性を確保できない場合は、アプリdocsに「対応範囲リスト更新待ち」として機能・判定・根拠・検証・変更案を残し、開発者への内部報告へ引き継ぐ。更新済みとは報告しない。別保守工程ではこの記録を確認して表へ反映する。
- 表とSkill・実装の不一致を見つけた場合は最新の確認済み仕様を優先し、表を修正するか更新待ちとして明示する。事前チェック中に勝手に機能実装や対応範囲の拡張を行わない。
