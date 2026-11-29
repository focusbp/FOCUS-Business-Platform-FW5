<div class="passkey-required-message">
<p>管理画面を引き続き利用するには、このサイトで使えるパスキーの登録が必要です。</p>
<p class="passkey-required-note">登録時に、ログインし直して本人確認が必要になる場合があります。</p>
<p><a class="button passkey-required-register" href="{$passkey_prompt_register_url|escape}">パスキーを登録する</a></p>
{include file="$base_template_dir/_passkey_consultation.tpl"}
</div>
<style>{literal}
html:has([data-passkey-required="1"]),body:has([data-passkey-required="1"]){overflow:hidden}
.multi_dialog[data-passkey-required="1"]{width:calc(100vw - 24px)!important;max-width:520px;height:auto!important;max-height:calc(100dvh - 24px)!important;overflow:hidden;left:50%!important;top:50%!important;transform:translate(-50%,-50%)}
.multi_dialog[data-passkey-required="1"] .multi_dialog_scroll{float:none;height:auto!important;max-height:calc(100dvh - 100px)!important;overflow-y:auto;scrollbar-width:none}
.multi_dialog[data-passkey-required="1"] .multi_dialog_scroll::-webkit-scrollbar{display:none}
.multi_dialog[data-passkey-required="1"] .multi_dialog_contents::after{display:none}
body:has([data-passkey-required="1"]) #sidemenu{z-index:0!important;pointer-events:none}
body:has([data-passkey-required="1"]) #multi_dialog_modal_cover{background:rgba(90,90,90,0.3)!important;position:fixed!important;inset:0!important;width:100vw!important;height:100dvh!important}
.passkey-required-message{padding:8px;line-height:1.8}.passkey-required-message .passkey-required-note{font-size:14px;color:#596579}.passkey-required-message .passkey-required-register{display:block;float:none;text-align:center;text-decoration:none;white-space:normal;line-height:1.5;margin:18px 0}.multi_dialog[data-passkey-required="1"] .multi_dialog_header_actions{display:none!important}
{/literal}</style>
<script>{literal}
setTimeout(function(){
 const dialogs=document.querySelectorAll('[data-dialog_name="passkey-required"]');
 const dialog=dialogs[dialogs.length-1];if(!dialog)return;
 dialog.dataset.passkeyRequired='1';dialog.setAttribute('role','dialog');dialog.setAttribute('aria-modal','true');dialog.setAttribute('aria-label','パスキーを登録してください');
 dialog.querySelectorAll('.multi_dialog_close,.multi_dialog_title').forEach(e=>e.setAttribute('tabindex','-1'));
 const focusable=()=>Array.from(dialog.querySelectorAll('a[href],button:not([disabled])')).filter(e=>e.getClientRects().length);
 const focus=()=>focusable()[0]?.focus();
 Array.from(document.body.children).forEach(e=>{if(!e.contains(dialog)&&e.id!=='multi_dialog_modal_cover'&&!['SCRIPT','STYLE','LINK'].includes(e.tagName))e.inert=true;});
 document.querySelectorAll('#multi_dialog .multi_dialog,#sidemenu').forEach(e=>{if(e!==dialog)e.inert=true;});
 const cover=document.getElementById('multi_dialog_modal_cover');if(cover)cover.style.background='rgba(90,90,90,0.3)';
 dialog.addEventListener('click',e=>{if(e.target.closest('.multi_dialog_close')){e.preventDefault();e.stopImmediatePropagation();}},true);
 document.addEventListener('keydown',function(e){
  if(!dialog.isConnected)return;
  if(e.key==='Escape'){e.preventDefault();e.stopImmediatePropagation();}
  if(e.key==='Tab'){const items=focusable();if(!items.length){e.preventDefault();return;}const index=items.indexOf(document.activeElement);if((e.shiftKey&&index<=0)||(!e.shiftKey&&(index===items.length-1||index<0))){e.preventDefault();items[e.shiftKey?items.length-1:0].focus();}}
 },true);
 document.addEventListener('focusin',e=>{if(dialog.isConnected&&!dialog.contains(e.target))focus();},true);
 focus();
},0);
{/literal}</script>
