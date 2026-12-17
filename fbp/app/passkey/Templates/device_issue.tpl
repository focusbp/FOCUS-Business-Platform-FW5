<div id="device-issue" data-endpoint="{$device_endpoint|escape}" data-csrf="{$device_csrf|escape}" data-window="{$device_window|escape}">
<p id="device-issue-message" role="status">登録用URLを発行しています…</p>
<div id="device-issued" hidden>
    {include file="share_url.tpl"}
    <p>確認コード　<strong id="device-pin" style="font-size:1.5em;letter-spacing:.2em"></strong></p>
    <p>URLと確認コードは他の人に渡さないでください。</p>
</div>
<p>登録済みパスキーとログイン状態を保持して、他の端末にパスキーを追加します。</p>
<p>有効期限は24時間です。再発行すると前のURLは無効になります。</p>
<div style="text-align:right"><button type="button" id="device-issue-button" disabled>再発行する</button></div>
</div>
<script>{literal}
(()=>{
    const root=document.getElementById('device-issue');
    const button=root.querySelector('#device-issue-button');
    const issued=root.querySelector('#device-issued');
    const message=root.querySelector('#device-issue-message');
    async function issue(){
        button.disabled=true;
        issued.hidden=true;
        message.textContent='登録用URLを発行しています…';
        try {
            const body=new FormData();
            body.set('action','transfer_issue');
            body.set('csrf',root.dataset.csrf);
            body.set('_windowcode',root.dataset.window);
            const response=await fetch(root.dataset.endpoint,{method:'POST',body,credentials:'same-origin',cache:'no-store'});
            const result=await response.json();
            if(!result.ok)throw Error(result.message);
            const link=root.querySelector('.fbp-share-url-text');
            link.href=link.textContent=result.url;
            const copy=root.querySelector('.fbp-share-url-copy');
            copy.dataset.copy=result.url;
            copy.title='URLをコピー';
            copy.setAttribute('aria-label',copy.title);
            copy.querySelector('.material-symbols-outlined').textContent='content_copy';
            const status=root.querySelector('.fbp-share-url-status');
            status.textContent='';
            status.classList.remove('is-error');
            root.querySelector('#device-pin').textContent=result.pin;
            message.textContent='';
            issued.hidden=false;
        } catch(error) {
            message.textContent=error.message;
        } finally {
            button.disabled=false;
        }
    }
    button.onclick=issue;
    issue();
})();
{/literal}</script>
