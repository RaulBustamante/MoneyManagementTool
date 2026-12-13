/**
 * Offline shell (D-01): the app opens without a network, but nothing about money is ever stored here.
 * Pages go to the network first so a deploy is seen at once; hashed assets never change.
 */
const CACHE = 'solvencia-shell-v1'
const PAGE = '/index.html'
const MAX_ASSETS = 24

self.addEventListener('install', (event) => {
  event.waitUntil(storeShell().then(() => self.skipWaiting()))
})

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((names) => Promise.all(names.filter((name) => name !== CACHE).map((name) => caches.delete(name))))
      .then(() => self.clients.claim()),
  )
})

self.addEventListener('fetch', (event) => {
  const { request } = event
  const url = new URL(request.url)
  if (request.method !== 'GET' || url.origin !== self.location.origin) return

  if (request.mode === 'navigate') {
    event.respondWith(page(request))
  } else if (url.pathname.startsWith('/assets/') || url.pathname.startsWith('/icons/')) {
    event.respondWith(asset(request))
  }
  // Anything else, the API included, goes straight to the network.
})

/** The page and the files it names, so the first visit is enough to open offline later. */
async function storeShell() {
  const response = await fetch(PAGE, { cache: 'no-cache' })
  if (!response.ok) throw new Error('The shell could not be stored.')
  const html = await response.clone().text()
  const cache = await caches.open(CACHE)
  await cache.put(PAGE, response)
  await cache.addAll([...new Set(html.match(/\/assets\/[^"']+/g) ?? [])])
}

async function page(request) {
  try {
    const response = await fetch(request, { cache: 'no-cache' })
    if (response.ok && response.headers.get('content-type')?.includes('text/html')) {
      const cache = await caches.open(CACHE)
      await cache.put(PAGE, response.clone())
    }
    return response
  } catch (error) {
    const stored = await caches.match(PAGE)
    if (stored === undefined) throw error
    return stored
  }
}

async function asset(request) {
  const cache = await caches.open(CACHE)
  const stored = await cache.match(request)
  if (stored !== undefined) return stored

  const response = await fetch(request)
  if (response.ok) {
    await cache.put(request, response.clone())
    await dropOldest(cache)
  }
  return response
}

/** Files of earlier versions leave in the order they came. */
async function dropOldest(cache) {
  const assets = (await cache.keys()).filter((request) => new URL(request.url).pathname.startsWith('/assets/'))
  await Promise.all(assets.slice(0, Math.max(assets.length - MAX_ASSETS, 0)).map((request) => cache.delete(request)))
}
