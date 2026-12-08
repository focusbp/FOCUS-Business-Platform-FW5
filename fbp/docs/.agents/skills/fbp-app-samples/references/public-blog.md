# 公開ブログ（公開・管理・MCPセット）

年月別アーカイブと記事詳細、Standard Screen管理、管理者MCP CRUDを一式で導入するサンプル。コピー元のアプリや実データへの依存はない。

## 含むもの

- PCは左に年月・記事リンク、右に1記事。700px以下では記事の下にアーカイブを配置。
- 全年月と全記事リンクを初期HTMLへ出力し、`details/summary` で開閉。最新記事とその年月を初期選択。年月の展開をAjax取得に置き換えない。本文・写真は選択した記事だけを表示。
- 日時・H1・写真1枚（任意）・プレーンテキスト本文。本文は `public_text` で表示し、HTMLを投稿本文として実行しない。H1下余白はPC56px・スマートフォン40px。
- `status=1` かつ投稿日時が現在以前の記事だけを公開。下書き・未来・不正ID・削除済み記事とその写真は404。
- `get_APP_URL()` と暗号化IDによる記事・画像URL、記事ごとのtitle・description・canonical。新着入口のcanonicalも表示中の記事を指す。
- 管理側は標準CRUD。MCPは `blog_list/get/create/update/delete`、検索・ページング、画像追加・差替え・削除に対応。
- MCPは有効なFBP管理者（status=0/type=0）のみ。書込はconfirm=true。日時は日本時間、新規は既定で下書き。

会社名、外部CSS/CDN、共通サイトヘッダー、Facebook取込、取込元管理項目、cron、実投稿、認証情報は含めない。

## 導入

1. [DB・管理画面](public-blog-db.md)を読み、既存の `site_blog`、公開入口、MCP関数との衝突を確認する。
2. `scripts/install_public_blog.php <app-source-root>` でコードと設定用JSONを配置する。既存ファイルは上書きしない。既存public_pagesがあれば入口クラスは保持し、traitのrequire/useを手動で統合する。既存認証を一括解除せず、blog/blog_imageだけを公開対象にする。
3. `fbp-standard-screen` / `fbp-db` に従い、テスト環境で `definitions/public-blog.json` の定義・選択肢・画面配置を登録する。JSONは構成仕様であり、DBへ自動登録するinstallerではない。環境にノートビルダーがある場合はその入力形式へ変換する。業務データは自動投入しない。
4. `fbp-mcp-server` に従い、コード同期後にweb側CLIの `mcp_function_apply --json-file config/blog-mcp.json` でdry-runし、適用時だけJSONトップレベルへ `dry_run:false` を指定する。既存の単一MCP Serverに5関数を登録し、別サーバーは作らない。OAuth利用者認証・scope・管理者権限を導入先で確認する。
5. `fbp-public-pages` に従いblog入口を公開ページ台帳へ登録する。blog_imageは内部メディア入口のためページ登録しない。既存共通headへ統合する場合はcanonicalとtitleを重複させない。テンプレートのレイアウトはshow_public_pagesに任せる。
6. 必要に応じて既存のサイトメニューとサイトマップへ接続する。traitの `blog_sitemap_urls($ctl)` は公開記事だけのURLを返す。サイトマップ入口自体はサンプルに含めない。

コードassetの入口クラスはブログ専用の新規アプリ向け。既存サイトへはtrait・本文・headを統合し、共通ヘッダー・フッターは導入先のものをshow_public_pagesへ渡す。記事数が増えて全リンクが重くなったら、通常のリンクで辿れる月別アーカイブやページ分割を検討する。

## 検証

- 全PHPのlint、manifestのJSON解析、空の仮アプリへinstallerを実行し、再実行時の上書き拒否と既存public_pages保持を確認。
- `scripts/test_public_blog.php <framework-fbp-root> <temporary-workspace>`：隔離した実FFMでMCP CRUD・検索・権限拒否・確認指定・日時・画像、公開アーカイブの除外条件・canonical・非公開記事と写真の404を確認する。実アプリのデータを使わない。
- 導入先ではStandard Screenの定義・配置チェッカー、MCPのfunction一覧と代表call、公開入口のapp_check/app_callを行う。公開／下書き／未来日時、暗号化ID不正時の404と写真非公開、記事別canonical1件、初期HTMLの記事リンクを確認する。
- 見た目を適応した場合はPC／スマートフォンで記事とアーカイブ、H1余白、写真・本文を確認する。確認用投稿はテスト環境だけに作成し削除する。本番リリースは別途の依頼範囲で扱う。

抽出時の検証はPHP lint・隔離FFMテスト・仮インストール。新規アプリへのDB登録と公開ページ描画は導入時の検証事項。
