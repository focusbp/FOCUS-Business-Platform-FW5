{include file="$base_template_dir/_passkey_diagnostics.tpl"}
{* All authentication requests go to the application's own passkey implementation. *}
<form id="passkey_login_form" data-endpoint="{$passkey_login.endpoint|escape}" data-csrf="{$passkey_login.csrf|escape}" data-window="{$passkey_login.window|escape}" data-cookie-path="{$passkey_login.cookie_path|escape}" style="text-align:center;">
<button type="button" id="passkey-login"{if $passkey_login_error|default:''} disabled{/if} style="float:none;display:block;margin:10px auto 0;">パスキーでログインする</button>
<p class="error" role="status" aria-live="polite" style="white-space:pre-line;text-align:left;overflow-wrap:anywhere;line-height:1.7;"{if !$passkey_login_error|default:''} hidden{/if}>{$passkey_login_error|default:''|escape}</p>
</form>
<script>{literal}
(()=>{'use strict';
const form=document.getElementById('passkey_login_form');
if(!form||form.dataset.bound==='1')return;
form.dataset.bound='1';
const button=form.querySelector('button'),message=form.querySelector('[role=status]');
if(button.disabled)return;
let busy=false;
const decode=s=>Uint8Array.from(atob(s.replace(/-/g,'+').replace(/_/g,'/')),c=>c.charCodeAt(0));
const encode=b=>{let s='';for(const n of new Uint8Array(b))s+=String.fromCharCode(n);return btoa(s).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');};
function selectWindow(){document.cookie='windowID='+encodeURIComponent(form.dataset.window)+'; Path='+form.dataset.cookiePath+'; Secure; SameSite=Lax';}
button.addEventListener('click',async()=>{
    if(busy)return;
    message.hidden=true;message.textContent='';
    if(!window.isSecureContext||!window.PublicKeyCredential){
        message.textContent='このブラウザーではパスキーを利用できません。パスキーに対応したブラウザー・端末で開き直してください。';message.hidden=false;return;
    }
    busy=true;button.disabled=true;
    const flow=FbpPasskeyDiagnostics.create(form,'login');
    try{
        const{options:o}=await flow.api('login_start');
        o.challenge=decode(o.challenge);
        if(o.allowCredentials)o.allowCredentials=o.allowCredentials.map(c=>({...c,id:decode(c.id)}));
        const c=await flow.credentials('get',o),r=c.response;
        const credential={id:c.id,rawId:encode(c.rawId),type:c.type,response:{clientDataJSON:encode(r.clientDataJSON),authenticatorData:encode(r.authenticatorData),signature:encode(r.signature),userHandle:r.userHandle?encode(r.userHandle):null}};
        const result=await flow.api('login_verify',{credential:JSON.stringify(credential)});
        selectWindow();location.assign(result.redirect);
    }catch(e){
        message.textContent=flow.failure(e);
        message.hidden=false;
    }finally{flow.finish();busy=false;button.disabled=false;}
});
form.addEventListener('submit',e=>{e.preventDefault();button.click();});
})();
{/literal}</script>
