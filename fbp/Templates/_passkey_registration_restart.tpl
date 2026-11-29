<!doctype html>
<html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>パスキー登録を再開する</title>
<style>{literal}body{margin:0;background:#f4f7fb;color:#182438;font:16px/1.7 system-ui,sans-serif}main{max-width:560px;margin:24px auto;padding:24px;background:white;border-radius:12px}h1{font-size:22px}button{display:block;width:100%;padding:12px;border:0;border-radius:6px;background:#1a5bc4;color:white;font:inherit;cursor:pointer}@media(max-width:600px){main{margin:12px}}{/literal}</style></head>
<body><main><h1>ログインし直してください</h1><p>ログイン状態を確認できないか、画面の有効期限が切れています。ログインし直して、パスキーを登録してください。</p>
<form method="post" action="{$passkey_restart_url|escape}"><input type="hidden" name="_registration_restart_csrf" value="{$passkey_restart_csrf|escape}"><input type="hidden" name="_windowcode" value="{$passkey_restart_window|escape}"><button type="submit">ログインし直す</button></form>
</main></body></html>
