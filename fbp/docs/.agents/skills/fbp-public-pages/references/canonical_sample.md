# 公開ページのcanonical

検索対象の公開HTMLページを作成・改修するときに使う。フレームワークが自動付与する機能ではなく、アプリ側で正規URLを指定するサンプル。DB定義は不要。

## 配置と呼出し

[canonical.tpl](../../fbp-app-samples/assets/public-page-head/canonical.tpl)を対象の `public_pages/Templates` にコピーする。既存ファイルは上書きせず、headテンプレートに既存canonicalがないか確認する。

新規の単純な固定ページなら、第2引数へ指定できる。

```php
public function about(Controller $ctl): void {
    $ctl->assign('canonical_url', $ctl->get_APP_URL('public_pages', 'about'));
    $ctl->show_public_pages('about.tpl', 'canonical.tpl', null, null, ['css_mode' => 'minimal']);
}
```

既存のheadテンプレートを使っている場合は、第2引数を置き換えず、そのテンプレートのhead用出力へ次を追加する。

```smarty
{include file="./canonical.tpl"}
```

記事詳細では、既存の復号・取得・公開判定が成功した後、取得した記事から正規URLを生成する。次は移行元URLを持たない新規記事の例。`$row` は取得済みの公開記事で、`id` はアプリの実際の項目名に合わせる。

```php
$canonicalUrl = $ctl->get_APP_URL('public_pages', 'article_detail', [
    'id' => $ctl->encrypt((string) $row['id']),
]);
$ctl->assign('canonical_url', $canonicalUrl);
$ctl->show_public_pages('article_detail.tpl', '_site_head.tpl', null, null, ['css_mode' => 'minimal']);
```

`_site_head.tpl`には上記includeを置く。URLは未エスケープのままassignし、テンプレートの `escape` で属性値として一度だけエスケープする。テンプレート変数はアプリ内で統一し、既存コードに合わせてよい。

## 適応時の判断

- 記事を区別するid等は残す。クエリを全削除したURLや、リクエストURLの丸写しは使わない。計測用の引数・フラグメントを生成引数へ含めない。
- 移行記事は維持すべき正規URLを既存の対応表・URL生成経路から選ぶ。URL Formatがcustomなら同じ `get_APP_URL()` の経路で生成する。内部リンクとサイトマップも同じ正規URLにする。
- ページごとに `canonical_url` を指定する。共通headでトップURLに固定しない。内容が異なるページ送りは各ページ自身を示す。
- HTML全体を直接組み立てる既存実装では、このテンプレートを無理に挿入せず、既存headのcanonicalを置換または1件追加する。記事本文にタグを書かず、既存のSEO出力と二重にしない。
- 管理・会員専用・本人限定・認証や決済の一時URL等へ自動適用しない。canonicalを理由に認証・公開条件・テスト環境のnoindexを変更しない。

## 確認

出力HTMLのhead内にcanonicalが1件あり、想定した絶対URLと一致することを確認する。別記事2件でURLが異なり、計測用引数を付けて開いてもcanonicalが変わらないこと、指定先が意図した公開ページを返すことを見る。移行記事を含む変更なら既存の正規URLも確認する。テンプレートの構文確認だけをページ実装の検証済みとは扱わない。
