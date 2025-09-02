self.addEventListener('push', function (event) {
    if (event.data) {
        // Parse the data sent from the server
        const data = event.data.json();
        const options = {
            body: data.body,
            icon: data.icon,
            badge: data.badge,
            data: data.data
        };

        // Show the notification to the user
        event.waitUntil(
            self.registration.showNotification(data.title, options)
        );
    }
});

self.addEventListener('notificationclick', function(event) {
    event.notification.close();

    // Check if the notification has a URL
    if (event.notification.data && event.notification.data.url) {
        const urlToOpen = new URL(event.notification.data.url, self.location.origin).href;

        event.waitUntil(
            clients.matchAll({
                type: 'window',
                includeUncontrolled: true
            }).then(windowClients => {
                // If a window is already open with the target URL, focus it
                for (const client of windowClients) {
                    if (client.url === urlToOpen) {
                        return client.focus();
                    }
                }
                // Otherwise, open a new window
                return clients.openWindow(urlToOpen);
            })
        );
    }
});
