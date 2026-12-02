{assign var=consultation_app value=$passkey_login.app_code|default:$pk.app_code|default:$passkey_prompt_appcode|default:''}
{assign var=consultation_screen value='login'}
{if $passkey_transfer|default:false}{assign var=consultation_screen value='transfer_registration'}
{elseif $pk.recovery|default:false}{assign var=consultation_screen value='recovery_registration'}
{elseif $pk.choice|default:false}{assign var=consultation_screen value='registration_prompt'}
{elseif $pk.logged|default:false}{assign var=consultation_screen value='registration'}
{elseif $passkey_prompt_register_url|default:''}{assign var=consultation_screen value='registration_prompt'}{/if}
{* Shared help for passkey login, registration guidance and the save step. *}
<aside class="fbp-passkey-help" aria-label="パスキー設定相談">
<svg class="fbp-passkey-help-robot" viewBox="0 0 80 100" width="64" height="80" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
<g stroke="#52667e" stroke-width="2.5" stroke-linejoin="round">
<rect x="20" y="3" width="13" height="34" rx="6.5" fill="#edf3fa" transform="rotate(-9 26 20)"/><rect x="47" y="3" width="13" height="34" rx="6.5" fill="#edf3fa" transform="rotate(9 53 20)"/>
<path d="M26 11v15m28-15v15" stroke="#a5bad5" stroke-width="4" stroke-linecap="round"/>
<rect x="10" y="31" width="60" height="43" rx="17" fill="#edf3fa"/><rect x="18" y="39" width="44" height="25" rx="10" fill="#fff"/>
<path d="M23 80l-9 7m43-7l9 7" stroke-linecap="round"/><rect x="25" y="73" width="30" height="20" rx="8" fill="#edf3fa"/><path d="M33 94v3m14-3v3" stroke-linecap="round"/>
</g><g fill="#3f6b9b"><circle cx="29" cy="49" r="3"/><circle cx="51" cy="49" r="3"/><circle cx="40" cy="83" r="3"/></g><path d="M34 56q6 5 12 0" fill="none" stroke="#52667e" stroke-width="2" stroke-linecap="round"/>
</svg>
<div class="fbp-passkey-help-copy"><p>パスキーにお困りでしたらこちらから相談できます。</p><a class="fbp-passkey-help-link" href="https://soshiki-kaikaku.com/public_pages*passkey_chat?app_code={$consultation_app|escape:'url'}&amp;screen={$consultation_screen|escape:'url'}" target="_blank" rel="noopener noreferrer">パスキー設定相談<span class="fbp-passkey-help-newtab">（別タブで開きます）</span></a></div>
</aside>
<style>{literal}
.fbp-passkey-help{display:flex;align-items:center;gap:14px;clear:both;width:100%;box-sizing:border-box;margin:22px 0 8px;padding:16px 14px;border:1px solid #dce5ef;border-radius:10px;background:#f7f9fc;color:#35465b;text-align:left;line-height:1.7;font-size:14px;letter-spacing:normal}.fbp-passkey-help .fbp-passkey-help-robot{display:block;flex:0 0 64px;max-width:64px;height:80px}.fbp-passkey-help .fbp-passkey-help-copy{min-width:0;flex:1}.fbp-passkey-help .fbp-passkey-help-copy p{margin:0 0 8px;padding:0;font-size:14px;color:#35465b;line-height:1.7}.fbp-passkey-help a.fbp-passkey-help-link{display:inline;background:none;border:0;border-radius:0;margin:0;padding:0;color:#245fa5;font-size:14px;line-height:1.7;text-decoration:underline;text-underline-offset:3px;font-weight:600;float:none;white-space:normal}.fbp-passkey-help .fbp-passkey-help-newtab{position:absolute;width:1px;height:1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.fbp-passkey-help a.fbp-passkey-help-link:hover{color:#174577}.fbp-passkey-help a.fbp-passkey-help-link:focus-visible{outline:2px solid #245fa5;outline-offset:4px}@media(max-width:420px){.fbp-passkey-help{gap:10px;padding:12px 10px}.fbp-passkey-help .fbp-passkey-help-robot{flex-basis:52px;max-width:52px;height:65px}}
{/literal}</style>
