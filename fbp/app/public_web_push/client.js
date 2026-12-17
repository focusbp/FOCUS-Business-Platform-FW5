(() => {
    for (const button of document.querySelectorAll('[data-fbp-push]:not([data-initialized])')) {
        button.dataset.initialized = '1';
        setup(button).catch(() => button.textContent = '通知設定を確認できません。再読み込みしてください');
    }

    async function setup(button) {
        const cfg = JSON.parse(button.dataset.fbpPush);
        const ios = /iPad|iPhone|iPod/.test(navigator.userAgent) ||
            (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        if (ios && !navigator.standalone && !matchMedia('(display-mode: standalone)').matches) {
            button.textContent = '共有から「ホーム画面に追加」し、アイコンから開いてください';
            return;
        }
        if (!isSecureContext || !navigator.serviceWorker || !window.PushManager || !window.Notification) {
            button.textContent = 'このブラウザーでは通知を利用できません';
            return;
        }
        if (Notification.permission === 'denied') {
            button.textContent = 'ブラウザーの設定で通知を許可してください';
            return;
        }
        async function api(action, subscription) {
            const body = new URLSearchParams({class:cfg.management?'web_push_account':'public_web_push',_fbp_csrf:cfg.adminCsrf,function:'subscription',action, sub: JSON.stringify(subscription),
                csrf: cfg.csrf, management: cfg.management, _windowcode: cfg.window,
                device: navigator.userAgentData?.platform || navigator.platform});
            const response = await fetch(cfg.api, {method:'POST', body, redirect:'error'});
            if (!response.ok) throw new Error('Registration failed');
            return (await response.json()).registered;
        }
        const existing = await navigator.serviceWorker.getRegistration(cfg.scope);
        if (existing?.scope === cfg.scope && [existing.active,existing.waiting,existing.installing]
            .some(w => w && w.scriptURL !== cfg.worker)) {
            button.textContent = '既存のService Workerと競合しています';
            return;
        }
        await navigator.serviceWorker.register(cfg.worker, {scope:cfg.scope});
        const reg = await navigator.serviceWorker.ready;
        if (reg.scope !== cfg.scope || reg.active?.scriptURL !== cfg.worker) throw new Error('Invalid scope');
        let sub = await reg.pushManager.getSubscription();
        let registered = sub && await api('status', sub);
        function render() {
            button.disabled = false;
            button.textContent = registered ? '通知を停止する' : '通知を受け取る';
        }
        render();
        button.onclick = async () => {
            button.disabled = true;
            try {
                if (registered) {
                    if (await api('remove', sub)) throw new Error('Removal failed');
                    await sub.unsubscribe();
                    registered = false;
                    sub = null;
                } else {
                    if (await Notification.requestPermission() !== 'granted') {
                        button.textContent = 'ブラウザーの設定で通知を許可してください';
                        return;
                    }
                    const key = Uint8Array.from(atob(cfg.key.replace(/-/g,'+').replace(/_/g,'/')), c=>c.charCodeAt(0));
                    sub ||= await reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:key});
                    registered = await api('register', sub);
                }
                render();
            } catch {
                button.textContent = '設定できませんでした。再読み込みして登録状態をご確認ください';
            }
        };
    }
})();
