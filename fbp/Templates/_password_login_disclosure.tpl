{* password_login_form is trusted markup captured by the app template; field values remain escaped. *}
{if $passkey_url}
<style>{literal}
.password-login-disclosure{clear:both;margin-top:24px;display:flow-root}
.password-login-disclosure>summary{list-style:none;text-align:right;color:#777;text-decoration:underline;cursor:pointer;font-size:14px;margin:0 0 16px}
.password-login-disclosure>summary::-webkit-details-marker{display:none}
.password-login-disclosure>summary:focus-visible{outline:2px solid currentColor;outline-offset:4px}
{/literal}</style>
<details class="password-login-disclosure"{if $err_password} open{/if}>
<summary>IDとパスワードでログイン</summary>
{$password_login_form nofilter}
</details>
{else}{$password_login_form nofilter}{/if}
