((Drupal, drupalSettings, once) => {
  const settings = drupalSettings.pushApiPwa || null;

  const urlBase64ToUint8Array = (base64String) => {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = window.atob(base64);
    const output = new Uint8Array(raw.length);
    for (let i = 0; i < raw.length; i++) {
      output[i] = raw.charCodeAt(i);
    }
    return output;
  };

  const persistSubscription = async (subscription) => {
    await fetch(settings.subscribeUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify(subscription),
    });
  };

  const ensureSubscription = async () => {
    if (!settings || !('serviceWorker' in navigator) || !('PushManager' in window)) {
      return;
    }

    const registration = await navigator.serviceWorker.ready;
    let permission = Notification.permission;

    if (permission === 'default' && settings.autoRequestPermission) {
      permission = await Notification.requestPermission();
    }

    if (permission !== 'granted') {
      return;
    }

    let subscription = await registration.pushManager.getSubscription();
    if (!subscription) {
      subscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(settings.publicKey),
      });
    }

    await persistSubscription(subscription.toJSON());
  };

  Drupal.behaviors.pushApiPwa = {
    attach(context) {
      once('push-api-pwa', 'html', context).forEach(() => {
        void ensureSubscription();
      });
    },
  };
})(Drupal, drupalSettings, once);
