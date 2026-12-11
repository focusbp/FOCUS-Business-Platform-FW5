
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


<div style="clear:both;padding-top:24px;">
{include file="$base_template_dir/_passkey_login_button.tpl"}
{include file="$base_template_dir/_passkey_consultation.tpl"}</div>

{include file="$base_template_dir/_password_login_disclosure.tpl"}
