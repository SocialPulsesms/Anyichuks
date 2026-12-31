/* Anyichuks Offline-First Field Agent Service Worker (Zero-Network Village Ready) */
const CACHE_NAME = 'anyichuks-agent-lite-v4';

const CORE_ASSETS = [
  '/css/agent-lite.css?v=1',
  '/js/ebonyi-wards.js?v=6',
  '/images/favicon.jpg',
  '/images/app-icon-192.png',
  '/images/app-icon-512.png',
  '/agent-manifest.json',
  '/agent-login',
];

const ALL_EBONYI_PU_FILES = [
  '/data/pu/abakaliki.json?v=1',
  '/data/pu/afikpo-north.json?v=1',
  '/data/pu/afikpo-south-edda.json?v=1',
  '/data/pu/ebonyi.json?v=1',
  '/data/pu/ezza-north.json?v=1',
  '/data/pu/ezza-south.json?v=1',
  '/data/pu/ikwo.json?v=1',
  '/data/pu/ishielu.json?v=1',
  '/data/pu/ivo.json?v=1',
  '/data/pu/izzi.json?v=1',
  '/data/pu/ohaozara.json?v=1',
  '/data/pu/ohaukwu.json?v=1',
  '/data/pu/onicha.json?v=1',
];

self.addEventListener('install', (event) => {
  event.waitUntil((async () => {
    const cache = await caches.open(CACHE_NAME);
    // Cache core assets + all 13 LGA official Polling Unit JSON files (2,946 PUs total ~180KB)
    await Promise.allSettled(
      [...CORE_ASSETS, ...ALL_EBONYI_PU_FILES].map((url) =>
        fetch(url, { credentials: 'same-origin' })
          .then((res) => (res && res.ok ? cache.put(url, res.clone()) : null))
          .catch(() => null)
      )
    );
    self.skipWaiting();
  })());
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(
      keys
        .filter((k) => k.startsWith('anyichuks-agent-lite-') && k !== CACHE_NAME)
        .map((k) => caches.delete(k))
    );
    await self.clients.claim();
  })());
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // NEVER intercept API calls or media uploads — always hit live network
  if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/uploads/')) {
    return;
  }

  // Cache-first for ultra-lite static assets and all 2,946 official Polling Units JSON files
  const isStaticAgentAsset =
    url.pathname === '/css/agent-lite.css' ||
    url.pathname === '/js/ebonyi-wards.js' ||
    url.pathname === '/agent-manifest.json' ||
    url.pathname === '/images/favicon.jpg' ||
    url.pathname.startsWith('/data/pu/');

  if (isStaticAgentAsset) {
    event.respondWith((async () => {
      const cache = await caches.open(CACHE_NAME);
      const cached = await cache.match(req, { ignoreSearch: false }) || await cache.match(url.pathname);
      if (cached) return cached;
      try {
        const net = await fetch(req);
        if (net && net.ok) cache.put(req, net.clone());
        return net;
      } catch {
        return new Response('{}', { status: 503, headers: { 'Content-Type': 'application/json' } });
      }
    })());
    return;
  }

  // Network-first (no-store) with Offline Cache fallback ONLY for /agent-portal and /agent-login
  if (url.pathname === '/agent-portal' || url.pathname === '/agent-login') {
    event.respondWith((async () => {
      const cache = await caches.open(CACHE_NAME);
      try {
        const net = await fetch(req, { cache: 'no-store' });
        if (net && net.ok && net.type === 'basic') {
          cache.put(url.pathname, net.clone());
        }
        return net;
      } catch {
        const cached = await cache.match(url.pathname) || await cache.match(req);
        if (cached) return cached;
        return new Response(
          '<!doctype html><html><body style="background:#050B08;color:#fff;font-family:sans-serif;padding:24px;"><h2>Offline</h2><p>Connect briefly once to open the Agent Portal, then it works 100% offline in villages.</p></body></html>',
          { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        );
      }
    })());
  }
});

// Background Sync: wake open agent portal tabs to auto-resume queued village videos, photos & files when signal returns
self.addEventListener('sync', (event) => {
  if (event.tag === 'anyichuks-outbox-sync') {
    event.waitUntil((async () => {
      const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
      for (const c of clients) {
        c.postMessage({ type: 'TRIGGER_OUTBOX_SYNC' });
      }
    })());
  }
});
