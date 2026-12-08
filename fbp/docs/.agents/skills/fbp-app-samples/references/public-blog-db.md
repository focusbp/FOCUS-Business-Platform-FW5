# 公開ブログのDB・管理画面

正本の構成仕様は `assets/public-blog/definitions/public-blog.json`。Standard Screenで構成し、独自管理CRUDは不要。

| 項目 | 型 | 条件 |
| --- | --- | --- |
| posted_at | datetime / 15 | 必須、内部はUnix timestamp |
| title | text / 900 | 必須、MCPは300文字・900byte以内、1行 |
| image | image / 24 | 任意、標準upload管理、表示幅2000・thumbnail160 |
| body | textarea / 60000 | 必須、プレーンテキスト、MCPは20000文字・60000byte以内 |
| status | dropdown / 24 | 必須、site_blog_status、既定0 |

テーブルはcommonの `site_blog`。`site_blog_status` は0=下書き、1=公開。管理一覧は投稿日時の降順。

- 一覧／検索：posted_at、title、status
- 追加／編集：posted_at、title、image、body、status
- 削除確認：title、posted_at

管理メニューは「ブログ」。既存の管理者権限設計に合わせてメニュー表示・アクセスを設定する。MCPの管理者チェックをStandard Screenの権限設定の代わりにしない。

公開ページ台帳のblogは有効・メニュー表示・管理リンク表示。管理リンクはadmin向け。登録時は既存レコードを確認し、同じfunction_nameを重複登録しない。

MCPの設定仕様は `assets/public-blog/config/blog-mcp.json`。list/getはmcp.read、create/update/deleteはmcp.write。書込はrequires_confirmation、deleteはdestructive。サーバーのscope検証と関数内の主体・管理者チェックを両方維持する。

画像はupload/fileと標準保存・削除ヘルパーを使う。MCPはBase64のJPEG/PNG/GIF/WebP（5MiB・2500万画素以内）を受け付ける。差替え・削除後は旧画像を片付ける。標準画面の画像アップロード上限は導入先の標準設定に従う。公開配信入口は毎回記事の公開状態と日時を確認する。

取込元識別子・自動公開日時・cronはこの定義に含めない。導入先でテーブル名を変更する場合はpublic traitとblog_mcpのDB参照も揃える。
