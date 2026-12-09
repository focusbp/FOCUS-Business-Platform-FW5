<form enctype="multipart/form-data" id="html_assets_form" onsubmit="return false;">
<input type="hidden" name="id" value="{$asset_data.id|escape}">
<p class="error_message error_asset_form"></p>
{fields_form_original name="asset_key" type="text" title="識別名（半角英数字・_・-）" value=$asset_data.asset_key}
{fields_form_original name="title" type="text" title="表示名" value=$asset_data.title}
{fields_form_original name="kind" type="dropdown" title="種別" options_arr=$asset_options.kind value=$asset_data.kind}
{fields_form_original name="source" type="dropdown" title="配置" options_arr=$asset_options.source value=$asset_data.source}
{fields_form_original name="path" type="text" title="ファイル／URL" value=$asset_data.path}
<p>アプリ内：images/ からの相対パス（例 vendor/example.min.js）。外部：HTTPS URL。アップロードを選ぶと新しいファイルパスに切り替わります。</p>
{fields_form_original name="asset_file" type="file" title="アップロード・差し替え（JS/CSS、最大10MiB）" value=""}
{fields_form_original name="version" type="text" title="バージョン" value=$asset_data.version}
{fields_form_original name="license" type="text" title="ライセンス・配布元" value=$asset_data.license}
{fields_form_original name="group_name" type="text" title="グループ名（任意）" value=$asset_data.group_name}
{fields_form_original name="sort" type="text" title="読込順（小さい順・同順は登録順）" value=$asset_data.sort}
{fields_form_original name="loading" type="dropdown" title="JavaScript読込方式" options_arr=$asset_options.loading value=$asset_data.loading}
{fields_form_original name="reason" type="text" title="用途・外部配信の例外理由" value=$asset_data.reason}
{fields_form_original name="enabled" type="dropdown" title="状態" options_arr=$asset_options.enabled value=$asset_data.enabled}
<p>外部配信の登録はCSPの許可先を自動追加しません。読込順は同じ種別・読込方式の中で使用してください。</p>
<button class="ajax-link" data-class="html_assets" data-function="save" data-form="html_assets_form">保存</button>
</form>
