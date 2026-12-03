import { clearSaved } from './downloads';

/**
 * Registers the service worker in production builds when the offline
 * feature is on; otherwise removes any worker installed earlier (and the
 * Vite dev server never gets one, so hot reload keeps working).
 */
export function registerServiceWorker(enabled: boolean) {
    if (typeof navigator === 'undefined' || !('serviceWorker' in navigator)) return;

    if (!enabled || import.meta.env.DEV) {
        void navigator.serviceWorker.getRegistrations().then((registrations) => registrations.forEach((registration) => registration.unregister()));
        return;
    }

    const register = () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => undefined);
    if (document.readyState === 'complete') register();
    else window.addEventListener('load', register, { once: true });
}

const USER_KEY = 'engine-offline-user';

/**
 * Offline copies belong to one account: when another user signs in on this
 * browser, the previous user's saved content is removed (the worker does the
 * same for its caches).
 */
export async function claimOfflineData(userId: number) {
    const previous = localStorage.getItem(USER_KEY);
    if (previous !== null && previous !== String(userId)) {
        await clearSaved();
    }
    localStorage.setItem(USER_KEY, String(userId));

    const worker = navigator.serviceWorker?.controller;
    worker?.postMessage({ type: 'user', id: userId });
}
