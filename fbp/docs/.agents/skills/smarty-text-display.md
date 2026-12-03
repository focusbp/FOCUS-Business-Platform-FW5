# Smartyでのテキスト表示

DBの確認表示・詳細表示は `fields_view_direct` を優先する。手書きで値を表示する場合は、表示する内容に応じて次を使う。

- 通常の文字表示: `{$value|escape}`。
- 元の文字をそのまま保って改行表示: `{$value|escape:"force"|nl2br nofilter}`。
- 公開側の既存データにある `<br>` / `<br/>` も改行として扱う場合: `{$value|public_text nofilter}`。この修飾子は改行タグだけを正規化し、残りのHTMLをエスケープする。
- Markdownとして表示する場合: 安全モードの `{$value|markdown_htmlsafe nofilter}`。生HTMLを許可する `markdown` で代用しない。

`{$value|escape|nl2br nofilter}` は使わない。FBPの自動エスケープ有効時、Smartyは通常の `escape` を省略し、さらに `nofilter` が自動エスケープも外すため、入力のHTMLがそのまま出力される。`escape:"force"` はこの省略を防ぐ。`nofilter` はエスケープ済み、または安全なHTMLへ変換済みの出力に限って使う。

表示不具合を修正した場合は、元の入力を保持し、描画側で対処する。代表入力に閉じタグのない `<title>`、`<script>`、`&`、引用符、日本語、改行を含め、文字としての表示と後続のフォーム・操作が維持されることを必要な範囲で確認する。テンプレート上に `escape` があるだけで安全と判断せず、実際の出力で確認する。
