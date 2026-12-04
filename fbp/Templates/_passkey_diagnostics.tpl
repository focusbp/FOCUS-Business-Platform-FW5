{* Shared by standard authentication and app-owned passkey APIs. *}
<script>{literal}
(()=>{'use strict';
if(window.FbpPasskeyDiagnostics)return;
const names=['NotAllowedError','AbortError','SecurityError','InvalidStateError','NotSupportedError','TypeError','NetworkError','NetworkTimeout','ResponseError','ServerError','UnsupportedError'];
const error=(name,message='')=>Object.assign(new Error(message),{name});
function create(root,operation){
 const bytes=new Uint8Array(12);crypto.getRandomValues(bytes);
 const id=Array.from(bytes,n=>n.toString(16).padStart(2,'0')).join('');
 const started=performance.now();let stage='preflight',stageStarted=started,focusLost=false,activation=false,finished=false;
 const blur=()=>{focusLost=true;};window.addEventListener('blur',blur);
 const begin=value=>{stage=value;stageStarted=performance.now();};
 function data(action,values={}){
  const f=new FormData();for(const[k,v]of Object.entries({action,csrf:root.dataset.csrf,_windowcode:root.dataset.window,diagnostic_id:id,...values}))f.set(k,v);
  return f;
 }
 function selectWindow(){document.cookie='windowID='+encodeURIComponent(root.dataset.window)+'; Path='+root.dataset.cookiePath+'; Secure; SameSite=Lax';}
 function finish(){finished=true;window.removeEventListener('blur',blur);}
 async function api(action,values={}){
  begin(action.endsWith('_verify')?'verify':'prepare');selectWindow();
  const controller=new AbortController();let timedOut=false;
  const timer=setTimeout(()=>{timedOut=true;controller.abort();},20000);
  try{
   let response;
   try{response=await fetch(root.dataset.endpoint,{method:'POST',body:data(action,values),credentials:'same-origin',cache:'no-store',signal:controller.signal});}
   catch(e){throw error(timedOut?'NetworkTimeout':'NetworkError');}
   let result;try{result=await response.json();}catch(e){throw error(timedOut?'NetworkTimeout':'ResponseError');}
   if(!result||typeof result!=='object')throw error('ResponseError');
   if(typeof result.csrf==='string')root.dataset.csrf=result.csrf;
   if(!response.ok||result.ok!==true){const e=error('ServerError',typeof result.message==='string'?result.message:'');e.registrationRestart=result.registration_restart_required===true;throw e;}
   return result;
  }finally{clearTimeout(timer);}
 }
 async function credentials(method,options){
  begin('browser');activation=navigator.userActivation?.isActive===true;
  // The browser owns its timeout and UI; do not auto-retry or infer that a dialog appeared.
  const c=await navigator.credentials[method]({publicKey:options});
  if(!c)throw error('UnknownError');return c;
 }
 function failure(e){
  const elapsed=Math.min(600000,Math.max(0,Math.round(performance.now()-started)));
  const name=names.includes(e?.name)?e.name:'UnknownError';
  const payload={id,operation,stage,exception:name,elapsed_ms:elapsed,stage_ms:Math.min(600000,Math.max(0,Math.round(performance.now()-stageStarted))),focused:document.hasFocus(),focus_lost:focusLost,user_activation:activation,visibility:['visible','hidden'].includes(document.visibilityState)?document.visibilityState:'unknown',secure_context:window.isSecureContext,webauthn_available:!!window.PublicKeyCredential};
  if(!finished){
   finish();selectWindow();const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),5000);
   // Best effort only: reporting must never block retry or change authentication state.
   fetch(root.dataset.endpoint,{method:'POST',body:data('diagnostic',{diagnostic:JSON.stringify(payload)}),credentials:'same-origin',cache:'no-store',signal:controller.signal}).catch(()=>{}).finally(()=>clearTimeout(timer));
  }
  let message;
  const label=operation==='login'?'ログイン':operation==='register'?'登録':'本人確認';
  if(name==='UnsupportedError')message='このブラウザーではパスキーを利用できません。ChromeまたはSafariで開き直してください。';
  else if(name==='ServerError'&&e.message)message=e.message;
  else if(['NetworkTimeout','NetworkError','ResponseError'].includes(name))message=stage==='verify'?'認証結果をサーバーに確認できませんでした。処理が完了したか不明です。登録の場合は登録状況を確認してから操作してください。':'ログイン・登録の準備に必要な通信を完了できませんでした。接続状態を確認してから、もう一度操作してください。';
  else if(name==='InvalidStateError'&&operation==='register')message='このパスキーは登録済みです。';
  else if(stage==='browser'&&operation==='login')message="パスキーでのログインを完了できませんでした。\n\nパスキーを利用するには、先にこのサイトでの登録が必要です。まだ登録していない場合は、次のいずれかの方法で登録してください。\n\n1. 「IDとパスワードでログイン」からログインし、パスキーを登録する。\n2. 管理者にパスキー登録URLを発行してもらい、そのURLから登録する。\n\n登録済みの場合は、登録に使った端末・ブラウザーで再度お試しください。";
  else if(stage==='browser')message='パスキーによる'+label+'を完了できませんでした。ブラウザーの拒否・操作の中断・時間切れなどが考えられます。認証画面が表示されなかった場合は、その旨を設定相談でお知らせください。';
  else message='パスキーの'+label+'を開始できませんでした。画面を開き直しても続く場合は、設定相談でお知らせください。';
  return message+'\n確認番号：'+id;
 }
 return{api,credentials,failure,finish,id};
}
window.FbpPasskeyDiagnostics={create};
})();
{/literal}</script>
