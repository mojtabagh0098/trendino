/*
 * Service worker of the web app. inc/pwa.php prints CONFIG in front of it.
 *
 * Pages always come from the network. Without a connection the offline page is shown. Only the theme's own files with a
 * version in their address, and its fonts, are kept.
 */
/* global CONFIG */
const PREFIX = `tno-pwa:${new URL(self.registration.scope).pathname}:`;
const CACHE = PREFIX + CONFIG.version;

self.addEventListener('install', (event) => {
	self.skipWaiting();
	if (!CONFIG.on) return;
	event.waitUntil((async () => {
		const cache = await caches.open(CACHE);
		await cache.add(new Request(CONFIG.offline, { cache: 'reload' }));
		await Promise.allSettled(CONFIG.precache.map((url) => cache.add(url)));
	})());
});

self.addEventListener('activate', (event) => {
	event.waitUntil((async () => {
		const names = await caches.keys();
		await Promise.all(names.filter((name) => name.startsWith(PREFIX) && (!CONFIG.on || name !== CACHE)).map((name) => caches.delete(name)));
		if (!CONFIG.on) {
			await self.registration.unregister();
			return;
		}
		if (self.registration.navigationPreload) await self.registration.navigationPreload.enable();
		await self.clients.claim();
	})());
});

const page = async (event) => {
	try {
		return (await event.preloadResponse) || (await fetch(event.request));
	} catch (error) {
		return (await caches.match(CONFIG.offline, { cacheName: CACHE })) || Response.error();
	}
};

const file = async (request) => {
	const cache = await caches.open(CACHE);
	const kept = await cache.match(request);
	if (kept) return kept;
	const response = await fetch(request);
	if (response.status === 200 && response.type === 'basic') {
		const { pathname } = new URL(request.url);
		const copy = response.clone();
		// A newer version of a file takes the place of the older one.
		cache.keys()
			.then((keys) => Promise.all(keys.filter((key) => new URL(key.url).pathname === pathname && key.url !== request.url).map((key) => cache.delete(key))))
			.then(() => cache.put(request, copy))
			.catch(() => {});
	}
	return response;
};

self.addEventListener('fetch', (event) => {
	const { request } = event;
	if (!CONFIG.on || request.method !== 'GET') return;
	const url = new URL(request.url);
	if (url.origin !== self.location.origin) return;

	if (request.mode === 'navigate') {
		if (!CONFIG.skip.some((path) => url.pathname.startsWith(path))) event.respondWith(page(event));
		return;
	}
	if (url.pathname.startsWith(CONFIG.assets) && !request.headers.has('range') && (url.searchParams.has('ver') || url.pathname.endsWith('.woff2'))) {
		event.respondWith(file(request));
	}
});
