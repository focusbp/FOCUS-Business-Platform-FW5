
{if $flg_login_logo}
	<img src="app.php?class=login&function=logo">
{else}
	<img src="app.php?class=login&function=logo_default">
{/if}

{if $user}
	<div>
		<h5>{t key="login.account_created_help"}</h5>
		<p class="first_account">{t key="user.login_id"} : {$user.login_id}</p>
		<p class="first_account">{t key="login.password"} : {$user.password}</p>
	</div>
{/if}



{if $passkey_url}<div style="clear:both;padding-top:24px;"><form id="passkey_login_form" style="text-align:center;">
<input type="hidden" name="class" value="login">
<input type="hidden" name="function" value="passkey_start">
<input type="hidden" name="_passkey_start_csrf" value="{$passkey_start_csrf|escape}">
<button type="button" class="ajax-link" data-form="passkey_login_form" style="float:none;display:block;margin:10px auto 0;">パスキーでログイン</button>
</form>{include file="$base_template_dir/_passkey_consultation.tpl"}</div>{/if}

{capture assign="password_login_form"}
<form id="login_form">
	<input type="hidden" name="class" value="login">
	<input type="hidden" name="function" value="check">
	<div class="form-wrap form-wrap-validation has-error">
		<p>{t key="user.login_id"}</p>
		<input type="text" name="login_id" data-fbp_notice="既存本番互換" value="{$login_id}" autocomplete="username">
		<p style="margin-top:10px;">{t key="login.password"}</p>
		<input type="password" name="password" data-fbp_notice="既存本番互換" value="{$password}" autocomplete="current-password">
		<p id="err_password" class="error">{$err_password}</p>
	</div>	

	<button class="ajax-link" data-form="login_form" style="float:right;margin-top:18px;">{t key="login.login_button"}</button>

</form>
{/capture}
{include file="$base_template_dir/_password_login_disclosure.tpl"}
