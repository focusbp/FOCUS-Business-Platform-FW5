self.addEventListener('push', event => {
    const {title,body,id,receipt,url} = event.data.json();
    event.waitUntil(self.registration.showNotification(title, {
        body, tag:'fbp-' + id, data:{id,receipt,url}
    }));
});
self.addEventListener('notificationclick', event => {
    event.notification.close();
    const {url,id,receipt} = event.notification.data;
    const target = new URL(url, self.registration.scope);
    if (!target.href.startsWith(self.registration.scope)) return;
    event.waitUntil(Promise.all([
        self.clients.openWindow(target.href),
        fetch(new URL('public_web_push*clicked', self.registration.scope), {
            method:'POST', body:new URLSearchParams({class:'public_web_push',function:'clicked',id,receipt})
        }).catch(()=>{})
    ]));
});
