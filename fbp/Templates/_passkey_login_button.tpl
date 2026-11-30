{* All authentication requests go to the application's own passkey implementation. *}
<form id="passkey_login_form" data-endpoint="{$passkey_login.endpoint|escape}" data-csrf="{$passkey_login.csrf|escape}" data-window="{$passkey_login.window|escape}" data-cookie-path="{$passkey_login.cookie_path|escape}" style="text-align:center;">
<button type="button" id="passkey-login" style="float:none;display:block;margin:10px auto 0;">パスキーでログインする</button>
<p class="error" role="status" aria-live="polite" hidden></p>
</form>
<script>{literal}
(()=>{'use strict';
const form=document.getElementById('passkey_login_form');
if(!form||form.dataset.bound==='1')return;
form.dataset.bound='1';
const button=form.querySelector('button'),message=form.querySelector('[role=status]');
let busy=false;
const decode=s=>Uint8Array.from(atob(s.replace(/-/g,'+').replace(/_/g,'/')),c=>c.charCodeAt(0));
const encode=b=>{let s='';for(const n of new Uint8Array(b))s+=String.fromCharCode(n);return btoa(s).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');};
function selectWindow(){document.cookie='windowID='+encodeURIComponent(form.dataset.window)+'; Path='+form.dataset.cookiePath+'; Secure; SameSite=Lax';}
async function api(action,values={}){
    selectWindow();
    const data=new FormData();data.set('action',action);data.set('csrf',form.dataset.csrf);data.set('_windowcode',form.dataset.window);
    for(const[k,v]of Object.entries(values))data.set(k,v);
    const response=await fetch(form.dataset.endpoint,{method:'POST',body:data,credentials:'same-origin',cache:'no-store'});
    const result=await response.json();
    // Starting a login clears the previous session proof, including its CSRF token.
    if(result.csrf)form.dataset.csrf=result.csrf;
    if(!result.ok)throw new Error(result.message||'ログインできませんでした。もう一度お試しください。');
    return result;
}
button.addEventListener('click',async()=>{
    if(busy)return;
    message.hidden=true;message.textContent='';
    if(!window.isSecureContext||!window.PublicKeyCredential){
        message.textContent='このブラウザーではパスキーを利用できません。パスキーに対応したブラウザー・端末で開き直してください。';message.hidden=false;return;
    }
    busy=true;button.disabled=true;
    try{
        const{options:o}=await api('login_start');
        o.challenge=decode(o.challenge);
        if(o.allowCredentials)o.allowCredentials=o.allowCredentials.map(c=>({...c,id:decode(c.id)}));
        const c=await navigator.credentials.get({publicKey:o}),r=c.response;
        const credential={id:c.id,rawId:encode(c.rawId),type:c.type,response:{clientDataJSON:encode(r.clientDataJSON),authenticatorData:encode(r.authenticatorData),signature:encode(r.signature),userHandle:r.userHandle?encode(r.userHandle):null}};
        const result=await api('login_verify',{credential:JSON.stringify(credential)});
        selectWindow();location.assign(result.redirect);
    }catch(e){
        message.textContent=e.name==='NotAllowedError'?'ログイン中に認証がキャンセルされたか、時間切れになりました。もう一度お試しください。':e.message;
        message.hidden=false;
    }finally{busy=false;button.disabled=false;}
});
form.addEventListener('submit',e=>{e.preventDefault();button.click();});
})();
{/literal}</script>
