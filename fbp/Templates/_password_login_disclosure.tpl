{* password_login_form is trusted markup captured by the app template; field values remain escaped. *}
{if $passkey_url}
<style>{literal}
.password-login-disclosure{clear:both;margin-top:24px;display:flow-root}
.password-login-disclosure>summary{list-style:none;text-align:right;color:#777;text-decoration:underline;cursor:pointer;font-size:14px;margin:0 0 16px}
.password-login-disclosure>summary::-webkit-details-marker{display:none}
.password-login-disclosure>summary:focus-visible{outline:2px solid currentColor;outline-offset:4px}
.password-login-options{clear:both;display:flex;flex-wrap:wrap;justify-content:flex-end;align-items:baseline;gap:8px 20px;margin-top:24px}
.password-login-options>.password-login-disclosure{display:contents}
.password-login-options>.password-login-disclosure>form{flex-basis:100%}
.password-login-options>.password-login-disclosure::details-content{flex-basis:100%;width:100%}
.password-login-options>.password-login-disclosure>summary{order:-1;margin-bottom:0}
.password-login-options>.passkey-mail-link{order:-1;color:#777;font-size:14px;text-decoration:underline}
{/literal}</style>
<div class="password-login-options">
<details class="password-login-disclosure"{if $err_password} open{/if}>
<summary>IDとパスワードでログイン</summary>
{$password_login_form nofilter}
</details>
{if $passkey_mail_url|default:''}<a class="passkey-mail-link" href="{$passkey_mail_url|escape}">パスキー登録URL再発行</a>{/if}
</div>
{else}{$password_login_form nofilter}{/if}
