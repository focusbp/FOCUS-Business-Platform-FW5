<!doctype html>
<html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>IDとパスワードでログイン</title>
{include file="$base_template_dir/publicsite_header.tpl"}
{include file="$base_template_dir/../app/passkey/Templates/style.tpl"}
<style>{literal}
body.password-login-page{min-width:0}
#password-login h1{line-height:1.4}
#password-login>section{width:100%;max-width:100%;margin:0}
{/literal}</style>
</head><body class="password-login-page">
<main id="password-login">
<h1>IDとパスワードでログイン</h1>
<section>
<form id="password-login-form" method="post" action="{$password_login_action|escape}">
<input type="hidden" name="_windowcode" value="{$password_login_window|escape}">
<label for="password-login-id">ログインID</label>
{fields_form_original name="login_id" type="text" value=$login_id|escape item_margin_top="0"}
<label for="password-login-password">パスワード</label>
{fields_form_original name="password" type="text" template="__item_login.tpl" value="" item_margin_top="0"}
{if $err_password|default:''}<p id="err_password" class="error" role="alert">{$err_password|escape}</p>{/if}
{if $password_login_languages|default:false}
{html_options id="lang_selector" name="lang_selector" options=$arr_lang selected=$lang}
{/if}
<button type="submit" class="primary">ログイン</button>
</form>
</section>
<p><a class="text-link" href="{$password_login_back|escape}">ログイン画面へ戻る</a></p>
</main>
<script>{literal}
(()=>{
const form=document.getElementById('password-login-form');
const id=form.elements.login_id,password=form.elements.password;
id.id='password-login-id';id.autocomplete='username';id.required=true;
password.id='password-login-password';password.autocomplete='current-password';password.required=true;
document.getElementById('lang_selector')?.addEventListener('change',e=>Cookies.set('lang',e.target.value));
})();
{/literal}</script>
</body></html>
