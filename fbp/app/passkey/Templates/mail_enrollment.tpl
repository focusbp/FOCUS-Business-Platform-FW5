<!doctype html>
<html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>パスキー登録URL再発行</title>
{include file="$base_template_dir/publicsite_header.tpl"}
{include file="$base_template_dir/../app/passkey/Templates/style.tpl"}
<style>{literal}
body.passkey-mail-page{min-width:0}
#mail-enrollment>section{width:100%;max-width:100%;margin:0}
{/literal}</style>
</head><body class="passkey-mail-page">
<main id="mail-enrollment" data-endpoint="{$mail_enrollment.endpoint|escape}" data-csrf="{$mail_enrollment.csrf|escape}" data-window="{$mail_enrollment.window|escape}" data-cookie-path="{$mail_enrollment.cookie_path|escape}" data-registration="{if $mail_enrollment.registration}1{else}0{/if}">
<h1>{if $mail_enrollment.registration}パスキーを登録する{else}パスキー登録URL再発行{/if}</h1>
<p id="mail-error" class="error" role="alert" hidden></p>
{if !$mail_enrollment.registration}
<section id="mail-request">
<p>登録済みのメールアドレスへ、このサイト用のパスキー登録URLを送信します。</p>
<form id="mail-request-form" method="post" action="{$mail_enrollment.request|escape}">
<label for="mail-enrollment-email">メールアドレス</label>
{fields_form_original name="email" type="text" value="" item_margin_top="0"}
<button type="submit" class="primary">登録URLをメールで送信する</button>
</form>
</section>
<section id="mail-sent" hidden><h2>メールを送信しました</h2>
<p>メールに記載されたURLからパスキーを登録してください。</p>
<p>最新の登録URLだけが有効です。有効期間は3日間です。</p></section>
{else}
<section id="mail-register" hidden>
<p>このサイト用のパスキーを追加します。登録済みのパスキーも引き続き利用できます。</p>
<p class="name" id="mail-registration-label"></p>
<button type="button" class="primary" id="mail-register-button">パスキーを登録する</button>
</section>
<section id="mail-registered" hidden><h2>パスキーの登録が完了しました</h2>
<p>パスキーでログインしてください。不要な鍵はログイン後の「登録済みパスキーを管理」から削除できます。</p></section>
<p><a class="text-link" href="{$mail_enrollment.request|escape}">登録URLを再発行する</a></p>
{/if}
<p><a class="text-link" href="{$mail_enrollment.login|escape}">ログイン画面へ戻る</a></p>
<noscript><p>JavaScriptを有効にしてください。</p></noscript>
</main>
{include file="$base_template_dir/_passkey_diagnostics.tpl"}
<script>{literal}
(()=>{'use strict';
const root=document.getElementById('mail-enrollment'),error=document.getElementById('mail-error');
const registration=root.dataset.registration==='1',token=registration?location.hash.slice(1):'';
if(registration)history.replaceState(null,'',location.pathname+location.search);
if(registration)window.addEventListener('hashchange',()=>{if(location.hash)location.reload();});
const email=root.querySelector('[name=email]');
if(email){email.id='mail-enrollment-email';email.type='email';email.autocomplete='email';email.required=true;email.maxLength=255;}
let busy=false,expires=0;
function selectWindow(){document.cookie='windowID='+encodeURIComponent(root.dataset.window)+'; Path='+root.dataset.cookiePath+'; Secure; SameSite=Lax';}
selectWindow();root.querySelectorAll('a').forEach(a=>a.addEventListener('click',selectWindow));
async function api(action,values={}){
 selectWindow();const data=new FormData();data.set('action',action);data.set('csrf',root.dataset.csrf);data.set('_windowcode',root.dataset.window);
 for(const[k,v]of Object.entries(values))data.set(k,v);
 const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),20000);
 try{const response=await fetch(root.dataset.endpoint,{method:'POST',body:data,credentials:'same-origin',cache:'no-store',signal:controller.signal});
 const result=await response.json();if(result.csrf)root.dataset.csrf=result.csrf;
 if(!result.ok)throw new Error(result.message||'操作できませんでした。');return result;
 }catch(e){if(e.name==='AbortError')throw new Error('通信の完了を確認できませんでした。メールの受信状況をご確認ください。');throw e;}finally{clearTimeout(timer);}
}
function report(e){error.textContent=e.message||'操作できませんでした。';error.hidden=false;}
async function run(fn){if(busy)return;busy=true;error.hidden=true;root.querySelectorAll('button').forEach(b=>b.disabled=true);
 try{await fn();}catch(e){report(e);}finally{busy=false;root.querySelectorAll('button').forEach(b=>b.disabled=false);}}
document.getElementById('mail-request-form')?.addEventListener('submit',e=>{e.preventDefault();run(async()=>{
 await api('mail_request',{email:email.value});email.value='';document.getElementById('mail-request').hidden=true;document.getElementById('mail-sent').hidden=false;
});});
if(registration)run(async()=>{const result=await api(token?'mail_claim':'mail_status',{token});expires=result.expires*1000;
 document.getElementById('mail-registration-label').textContent=result.label;document.getElementById('mail-register').hidden=false;
});
const decode=s=>Uint8Array.from(atob(s.replace(/-/g,'+').replace(/_/g,'/')),c=>c.charCodeAt(0));
const encode=b=>{let s='';for(const n of new Uint8Array(b))s+=String.fromCharCode(n);return btoa(s).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');};
document.getElementById('mail-register-button')?.addEventListener('click',()=>run(async()=>{
 if(!window.isSecureContext||!window.PublicKeyCredential)throw new Error('パスキーに対応したブラウザー・端末で開き直してください。');
 if(Date.now()>=expires)throw new Error('登録の有効期限が切れました。メールの最新のURLを開き直してください。');
 const flow=FbpPasskeyDiagnostics.create(root,'register');
 try{const{options:o}=await flow.api('mail_register_options');o.challenge=decode(o.challenge);o.user.id=decode(o.user.id);
 if(o.excludeCredentials)o.excludeCredentials=o.excludeCredentials.map(c=>({...c,id:decode(c.id)}));
 const c=await flow.credentials('create',o),r=c.response;
 await flow.api('mail_register_verify',{credential:JSON.stringify({id:c.id,rawId:encode(c.rawId),type:c.type,response:{clientDataJSON:encode(r.clientDataJSON),attestationObject:encode(r.attestationObject),transports:r.getTransports?r.getTransports():[]}})});
 document.getElementById('mail-register').hidden=true;document.getElementById('mail-registered').hidden=false;
 }catch(e){throw new Error(flow.failure(e));}finally{flow.finish();}
}));
})();
{/literal}</script></body></html>
