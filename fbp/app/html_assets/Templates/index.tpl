<p>アプリが追加するJS/CSSを管理します。フレームワーク標準ライブラリは対象外です。</p>
<p>ローカルファイルはアプリの images 配下に配置して登録します。アップロードは images/html-assets/ に保存します。差し替えは次回表示から反映されます。</p>
<p>{$asset_storage_status|escape}</p>
<button class="ajax-link" data-class="html_assets" data-function="edit">追加</button>
<table class="custom_events_table">
<thead><tr><th>順序</th><th>表示名／識別名</th><th>種別・配置</th><th>ファイル／URL</th><th>Smartyタグ／グループ</th><th>状態</th><th>確認</th><th>操作</th></tr></thead>
<tbody>
{foreach $asset_items as $item}
<tr>
<td>{$item.sort|escape}</td>
<td>{$item.title|escape}<br><small>{$item.asset_key|escape} / {$item.version|escape}</small></td>
<td>{$asset_options.kind[$item.kind]|default:$item.kind|escape}<br>{$asset_options.source[$item.source]|default:$item.source|escape}</td>
<td>{$item.path|escape}<br><small>{$item.reason|escape}</small></td>
<td><code>{ldelim}html_asset key="{$item.asset_key|escape}"{rdelim}</code><br>{$item.group_name|escape}</td>
<td>{$asset_options.enabled[$item.enabled]|default:$item.enabled|escape}</td>
<td>{$item.check|escape}</td>
<td><button class="ajax-link" data-class="html_assets" data-function="edit" data-id="{$item.id|escape}">編集</button> <button class="ajax-link" data-class="html_assets" data-function="delete" data-id="{$item.id|escape}">削除</button></td>
</tr>
{foreachelse}<tr><td colspan="8">登録はありません。</td></tr>{/foreach}
</tbody>
</table>
<p>既存タグを上記Smartyタグに置き換えた箇所だけに反映されます。フレームワーク標準ライブラリや既存の直書きタグは変更しません。削除・差し替え時も古い実ファイルは保持します。</p>
