// End-to-end check of the offline features in a real Chromium browser (Chrome or Edge),
// through the DevTools protocol: no npm dependency.
//
//   1. start a browser:  msedge --headless=new --remote-debugging-port=9333 --user-data-dir=<empty dir>
//   2. serve the app with demo content (php artisan db:seed) and offline mode on
//   3. node tests/browser/offline-smoke.mjs http://127.0.0.1:8000 9333 [mission-slug]
//
// It registers a new player, waits for the service worker, saves a mission for offline,
// cuts the network, reopens the mission from the cache, answers it, restores the network
// and checks that the answer reached the server exactly once. Exit code 1 on failure.

const [base = 'http://127.0.0.1:8000', port = '9333', slug = 'read-the-guide'] = process.argv.slice(2);

const target = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, { method: 'PUT' })).json();
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((resolve) => ws.addEventListener('open', resolve, { once: true }));

let id = 0;
const pending = new Map();
const errors = [];
ws.addEventListener('message', (event) => {
    const msg = JSON.parse(event.data);
    if (msg.id && pending.has(msg.id)) {
        pending.get(msg.id)(msg);
        pending.delete(msg.id);
    } else if (msg.method === 'Runtime.exceptionThrown') {
        errors.push(msg.params.exceptionDetails.exception?.description ?? msg.params.exceptionDetails.text);
    }
});
const send = (method, params = {}) =>
    new Promise((resolve, reject) => {
        const n = ++id;
        pending.set(n, (msg) => (msg.error ? reject(new Error(`${method}: ${msg.error.message}`)) : resolve(msg.result)));
        ws.send(JSON.stringify({ id: n, method, params }));
    });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const evaluate = async (expression) => {
    const { result, exceptionDetails } = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (exceptionDetails) throw new Error(exceptionDetails.exception?.description ?? exceptionDetails.text);
    return result.value;
};
const waitFor = async (label, expression, timeout = 15000) => {
    const end = Date.now() + timeout;
    while (Date.now() < end) {
        if (await evaluate(expression).catch(() => false)) return;
        await sleep(250);
    }
    throw new Error(`Timed out: ${label}`);
};
const go = async (path) => {
    await send('Page.navigate', { url: base + path });
    await waitFor(`load ${path}`, 'document.readyState === "complete" && !!document.getElementById("app")?.children.length');
    await sleep(400);
};
const props = () => evaluate('JSON.parse(document.getElementById("app").dataset.page).props');
const network = (offline) => send('Network.emulateNetworkConditions', { offline, latency: 0, downloadThroughput: -1, uploadThroughput: -1 });
const clickButton = (text) =>
    evaluate(`(() => {
        const button = [...document.querySelectorAll('button')].find((b) => b.textContent.trim().includes(${JSON.stringify(text)}) && !b.disabled);
        if (!button) return false;
        button.click();
        return true;
    })()`);
const queueSize = () =>
    evaluate(`new Promise((resolve) => {
        const open = indexedDB.open('engine-offline');
        open.onsuccess = () => {
            const db = open.result;
            if (!db.objectStoreNames.contains('queue')) return resolve(0);
            const count = db.transaction('queue').objectStore('queue').count();
            count.onsuccess = () => resolve(count.result);
        };
        open.onerror = () => resolve(-1);
    })`);

const steps = [];
const step = async (name, fn) => {
    await fn();
    steps.push(name);
    console.log(`ok  ${name}`);
};

try {
    await send('Page.enable');
    await send('Runtime.enable');
    await send('Network.enable');
    await send('Network.clearBrowserCookies');

    await step('register a new player', async () => {
        await go('/register');
        const email = `smoke-${Date.now()}@example.org`;
        const status = await evaluate(`(async () => {
            await fetch('/locale', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)[1]) }, body: JSON.stringify({ locale: 'en' }) });
            const token = decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)[1]);
            const r = await fetch('/register', { method: 'POST', credentials: 'same-origin', redirect: 'manual',
                headers: { 'Content-Type': 'application/json', 'X-XSRF-TOKEN': token, Accept: 'text/html' },
                body: JSON.stringify({ name: 'Smoke', email: ${JSON.stringify(email)}, password: 'smoke-password-1', password_confirmation: 'smoke-password-1' }) });
            return r.type === 'opaqueredirect' ? 302 : r.status;
        })()`);
        if (status !== 302) throw new Error(`registration answered ${status}`);
    });

    await step('service worker controls the page', async () => {
        await go('/dashboard');
        const p = await props();
        if (!p.modes.offline || !p.modes.offline_missions) throw new Error('turn on offline mode and offline missions in Administration > Settings');
        await waitFor('service worker ready', 'navigator.serviceWorker.ready.then(() => true)');
        await go('/dashboard');
        await waitFor('controller', '!!navigator.serviceWorker.controller');
    });

    let title;
    await step(`save mission "${slug}" for offline`, async () => {
        await go(`/missions/${slug}`);
        title = (await props()).mission.title;
        await waitFor('save button', `[...document.querySelectorAll('button')].some((b) => b.textContent.includes('Save for offline'))`);
        await clickButton('Save for offline');
        await waitFor('saved', `[...document.querySelectorAll('button')].some((b) => b.textContent.includes('Saved for offline'))`);
    });

    await step('offline: the saved mission and the saved list open from the cache', async () => {
        await network(true);
        await go('/dashboard'); // leave the page, then come back without network
        await go(`/missions/${slug}`);
        if (!(await evaluate(`document.body.innerText.includes(${JSON.stringify(title)})`))) throw new Error('mission not shown offline');
        await go('/offline/saved');
        if (!(await evaluate(`document.body.innerText.includes(${JSON.stringify(title)})`))) throw new Error('mission not listed in saved content');
        await go(`/missions/${slug}`);
    });

    await step('offline: the answer is kept on the device', async () => {
        await waitFor('player shown offline', `document.body.innerText.includes('offline')`);
        const clicked = await evaluate(`(() => {
            const form = document.querySelector('main form') ?? document.querySelector('form');
            const button = form?.querySelector('button[type="submit"]') ?? [...document.querySelectorAll('main button')].find((b) => /read|done|continue|complete/i.test(b.textContent));
            if (!button) return false;
            button.click();
            return true;
        })()`);
        if (!clicked) throw new Error('no answer button on the mission page');
        await waitFor('answer queued', `document.body.innerText.includes('Answer saved on this device')`);
        if ((await queueSize()) !== 1) throw new Error('expected exactly one answer in the queue');
    });

    await step('online again: the answer is sent once and the queue empties', async () => {
        await network(false);
        await evaluate('window.dispatchEvent(new Event("online"))');
        const end = Date.now() + 30000;
        while ((await queueSize()) !== 0) {
            if (Date.now() > end) throw new Error('the answer was not sent');
            await sleep(500);
        }
        await go(`/missions/${slug}`);
        const mission = (await props()).mission;
        const done = JSON.stringify(mission).match(/"(completed|is_completed|status)":\s*("completed"|true)/);
        if (!done) throw new Error('mission not completed on the server: ' + JSON.stringify(mission).slice(0, 300));
    });

    if (errors.length) throw new Error('page errors: ' + errors.join(' | ').slice(0, 500));
    console.log(`\nOffline smoke test passed (${steps.length} steps).`);
    ws.close();
    process.exit(0);
} catch (error) {
    await network(false).catch(() => undefined);
    console.error(`\nFAILED after ${steps.length} step(s): ${error.message}`);
    ws.close();
    process.exit(1);
}
