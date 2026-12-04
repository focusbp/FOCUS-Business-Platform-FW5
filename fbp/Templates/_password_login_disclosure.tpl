{* password_login_form is trusted markup captured by the app template; field values remain escaped. *}
{if $passkey_url}
<style>{literal}
.password-login-options{clear:both;display:flex;flex-wrap:wrap;justify-content:flex-end;align-items:baseline;gap:8px 20px;margin-top:24px}
.password-login-options>a{color:#777;font-size:14px;text-decoration:underline}
{/literal}</style>
<div class="password-login-options">
<a class="password-login-link" href="{$password_login_url|escape}">IDとパスワードでログイン</a>
{if $passkey_mail_url|default:''}<a class="passkey-mail-link" href="{$passkey_mail_url|escape}">パスキー登録URL再発行</a>{/if}
</div>
{else}{$password_login_form nofilter}{/if}
