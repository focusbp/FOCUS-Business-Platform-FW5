# 公開URL Formatの実装記録

2026年12月1日に開発・テスト環境へ反映。12月2日に利用者承認のもと共通フレームワークを本番リリース済み（5654fed）。同日の追加承認でapp-pitdesignの独自実装・取り込みデータもFBP本番へ配置。独自ドメインとDNSは未切替。

## 使用方法と実装契約

システム設定の `URL Format` は0: default、1: custom。未設定は0。Web、設定API、CLIで検証し、存在しないクラスや0/1以外を拒否する。モードは配布対象のrewrite/settingsにも保存し、Webと設定再生成でその値を使用する。

共通クラスは `fbp/lib/routing/`、名前空間は `FBP\Routing`。`URLFormater`、`DefaultURLFormater`、`Rewrite`、`DefaultRewrite`、`RoutingManager` を配置した。設計段階のContext/Result専用クラスは作らず、設定・リクエスト・結果は配列で受け渡す。

アプリは `classes/url_formater/url_formater.php` の `url_formater`、`classes/rewrite/rewrite.php` の `rewrite`、`classes/routing/routing.php` の `routing` を固定パスから読む。routingの `publicTargets(): array` はカスタム化できる公開対象を `class*function` 形式で返す。

- `URLFormater::get_app_url(array $setting, $class, $function, $params, $options)`。既存Controllerのget_APP_URLから呼ぶ。未担当はnullでDefaultへ委譲。アプリ内公開URLだけを返す。DBは開かない。
- `Rewrite::resolve(array $server, array $post, string $basePath): ?array`。未担当はnull。結果はstatus、内部表示200ならclass/function/params、301なら従来互換のdestination。404・405も扱う。内部表示の対象はpublicTargetsで検査する。通常の認証・DSP経路を通す。
- `Rewrite::getHtaccess(): string`。RewriteRule/RewriteCondとコメントからなる断片を返す。共通側が内部経路を除外してDefaultルールと合成する。設定画面・初期化CLI・配布用生成で共用する。

`/fbp`・`/fbp/` 以下、内部エンドポイント、class*function形式はカスタムRewriteに渡さない。カスタムFormatterは登録された公開対象だけに適用する。明示的なfbp資産URL・管理URLはDefault出力を維持する。

固定3ディレクトリを開発同期とアプリ配布へ追加。本番のclasses親が保護されているため、初回custom配布前にサーバーの標準準備処理で固定3ディレクトリをアプリ所有で用意する。存在しないディレクトリを既存アプリから削除する処理は追加していない。ノート内部名の禁止リストは `lib/NoteName.php`。項目名用のFFMリストとは別。

## app-pitdesign

テスト・本番設定はcustom。取り込み済みroutes.jsonの旧パスと公開キーを共有し、121ページを旧パスのまま内部表示する。記事の内部IDを変更せず、1037と1101も別レコードのまま。明示的な旧転送は既存301を維持する。

内部リンクとcanonicalはget_APP_URL経由で旧パスを生成。記事等は既知のroute_keyをoptionsで渡し、DB検索をURL生成へ持ち込まない。画像・動画・CSSの既存配信経路を継続する。旧素材パス全件の内部配信は今回の対象外。

階層URLの相対資産解決には、このアプリだけで既存minimal表示へbaseを設定する。Cookieパスもこのアプリの公開ルートを明示する。他アプリへのbaseの自動追加はない。フォーム送信機能の追加、内容の修正、ドメイン切替は行っていない。

## 検証

- 専用検証アプリ：URL生成・Default互換・公開ルート逆引き・内部領域除外・HTTPメソッド制限等259項目。ノート名36項目。PHP構文確認。
- 設定画面にURL Formatが描画されること、無効値とcustomクラス欠落の保存拒否、設定再生成を確認。
- app-pitdesign：121ページがHTTP 200。未知パス404、既存の事例別名301、管理ログイン入口200。代表記事2件・階層商品・一覧2ページ目のURLとcanonicalが一致し画像を表示、読み込みエラーなし。公開ページへのPOSTは405。fbp/js/function.jsは200で実ファイルと内容一致。
- nethigai・maekawamegumi・646628c4ea7c：PC/スマホで変更前後の代表ページの幅・画像数・主要リンク一致。
- soshikikaikaku・movingbase：公開ページをPC/スマホで表示確認。長いページの全画面撮影にはタイムアウトがあり、soshikikaikakuは表示範囲の撮影を使用。movingbaseのルートは管理ログインのため、public_pages*pageを別途確認。
- nakada：テスト環境で新規仮受付1件を作成し、PC/スマホ表示を確認。送信・注文・通知は行っていない。仮受付は検証用として残している。

この時点では全機能・全フォーム操作の網羅検証、既存6アプリすべての全ページ比較、本番確認は未実施。追加のフォーム検証と本番反映後の確認範囲は以下に記録する。

## 既存フォームの追加検証（2026年12月1日）

メール抑止の反映後、既存6アプリのテスト環境で公開フォームを実操作した。各環境のtestserver設定・URL Format=default・メールログ設定と共通コードの一致を確認した。

| アプリ | 確認した操作と結果 |
| --- | --- |
| app-soshikikaikaku | 必須エラー、確認番号メールのログ読取り、誤番号の拒否、認証、内容確認、登録完了。保存1件・未送信ログ3通。 |
| app-movingbase | 問い合わせの必須エラー、投稿、完了表示。保存1件・本文が一致する未送信ログ2通。 |
| app-nethigai | 必須エラー、内容確認、修正して戻る、送信、完了、同じ送信の再実行。保存1件・未送信ログ2通で重複なし。既存のテスト設定ではreCAPTCHA無効であり、実キーの認証成功は未検証。 |
| app-646628c4ea7c | 必須入力、同意、POST、完了表示、問い合わせ保存1件。アプリ固有の既存条件でテスト時はメール関数自体を呼ばないためログ0通。 |
| app-nakada | 同意チェック、受付と靴明細の自動保存、同じ受付URLでの再表示、申込み完了、不正リンクの拒否。管理画面への正規ログインと検証受付の削除も確認。 |
| app-maekawamegumi | 外部フォームの送信先保持、必須とメール形式検証、入力可否。Controllerを通らない外部サービスへの実投稿は行わない。 |

- nakadaのみ旧Rewrite設定にQSAがなく、`?id=` が失われて新規受付になる問題を検出。変更前のURL生成も標準クエリ方式であり、今回新設したFormatter固有の差異ではない。テスト設定を標準手順で再生成し、受付IDの保持と不正リンクの拒否を再確認した。この時点では本番環境の設定状況は未確認。
- 最終51項目に合格。7通のログはすべてsent=falseで、実メール送信はなし。保存した内容を照合後、今回作成した受付8件とnakadaの関連明細4件を削除。メールログは検証記録として保持した。
- 代表フォームのPC操作確認であり、全フォーム・決済・外部連携・本番の網羅確認ではない。アプリの業務コード変更・本番配布は行っていない。

## 本番リリース（2026年12月2日）

- 承認済みの共通変更5654fedを通常の対象全3サーバーへ配布し、82環境で保存済み設定からのファイル再生成が成功。アプリ固有コードの配布は行っていない。
- nakadaの本番Rewriteを読み戻し、クエリを保持するQSAを確認。URL・メール関連PHPは配布元と一致し、本番モード・URL Format=default・テスト用ログディレクトリ未設定を保持。標準の共通配布に設定再生成が含まれるため、この不整合のための追加プロジェクトリリースは不要。
- soshikikaikaku、movingbase、nethigai、maekawamegumi、646628c4ea7cの本番フォーム表示とnakadaの管理ログイン表示、6アプリの管理入口・共通JavaScript一致を確認。表示時のJavaScript例外なし。nakadaのログイン欄は読み取り用AJAXで描画されるため、その通信だけ許可して検証した。
- 本番の受付作成・フォーム投稿・実メール送信は実施していない。全ページ・全業務機能の網羅検証ではない。
