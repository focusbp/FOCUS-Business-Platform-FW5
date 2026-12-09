# 依存ライブラリ更新（2026-12-10）

Smarty 5.8.0 → 5.9.1、PHPMailer 6.6.0 → 7.5.0、Parsedown 1.7.4 → 1.8.0へ更新。公式タグの配布物と導入コードの一致を確認した。Smarty読込先と日付プラグイン参照を変更し、ParsedownStructuredを新しい内部要素形式へ適合させた。

公式配布元: [Smarty](https://github.com/smarty-php/smarty/releases/tag/v5.9.1)、[PHPMailer](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.5.0)、[Parsedown](https://github.com/erusev/parsedown/releases/tag/1.8.0)。

専用テスト環境でセキュリティー・互換性23項目、既存textarea表示21項目、メール処理37項目が成功。メールは外部送信せず、隔離したループバックSMTPでMIME配送・BCC・失敗処理を確認。PHP構文178ファイルを確認。2アプリのログイン入口と対象アプリ公開ページはHTTP 200で表示。管理画面ログイン後の全操作・銀行実通信は対象外。

承認後、fef1c98を通常の共通配布先4台へ本番反映。89アプリの配置版が一致し、対象アプリの本番公開・ログイン入口はHTTP 200、ブラウザー例外なし。残存する旧Smarty 4.3.1は今回変更していない。標準Bootstrapは5.9.1を使用するが、独自読込まで更新済みとは扱わない。この検証は全体の脆弱性不存在を保証しない。

## 旧Smartyの撤去

利用者の指示で旧Smarty 4.3.1を配布ソースから削除。共通と各アプリの実装の静的検索では直接参照なし。過去の検証スクリプト3本（app-waaのtemplate_verify、app-repairforceのlegacy_mail、app-soshikikaikakuのfree-trial-reminder）は旧版を直接参照しており、再利用前に標準Bootstrapへの追従が必要。過去の検証資産は今回変更しない。ライセンス一覧を現行5.9.1に更新。本番撤去確認は後続記録を参照。

cfb977fを通常配布先4台へ本番反映し、月次確認処理で89アプリのSmartyが5.9.1のみであることを確認。収集エラーなし。削除後の互換性23項目成功、対象アプリの公開・管理入口はHTTP 200、PHPエラー表示なし。
