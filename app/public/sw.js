/**
 * Offline shell (D-01): the app opens without a network. The figures are not here: the app keeps the last
 * ones on its own and deletes them when signing out (OFF-01, src/lib/device.ts).
 * Pages go to the network first so a deploy is seen at once; hashed assets never change.
 * It also shows the notices of the server and opens their screen (D-09).
 */
const CACHE = 'solvencia-shell-v1'
const PAGE = '/index.html'
const MAX_ASSETS = 24
/** With a network this slow, the stored page opens first. */
const SLOW_MS = 4000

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

self.addEventListener('push', (event) => {
  const notice = read(event.data)
  // iPhone takes the permission away from an app that receives a notice and does not show it.
  event.waitUntil(self.registration.showNotification(notice.title, {
    body: notice.body, tag: notice.tag, lang: 'es-MX', icon: '/icons/icon-192.png', data: { path: notice.path },
  }))
})

self.addEventListener('notificationclick', (event) => {
  event.notification.close()
  event.waitUntil(openScreen(event.notification.data?.path))
})

function read(data) {
  const fallback = { title: 'Solvencia', body: 'Tienes algo pendiente.', path: '/hoy', tag: 'solvencia' }
  try {
    return { ...fallback, ...data?.json() }
  } catch {
    return fallback
  }
}

/** In the window that is already open, if there is one. Only screens of this app. */
async function openScreen(path) {
  const screen = typeof path === 'string' && /^\/[a-z]/.test(path) ? path : '/hoy'
  const [open] = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
  if (open === undefined) return self.clients.openWindow(screen)
  open.postMessage({ type: 'open', path: screen })
  return open.focus()
}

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
  const stored = await caches.match(PAGE)
  const network = new AbortController()
  const slow = stored === undefined ? undefined : setTimeout(() => network.abort(), SLOW_MS)
  try {
    const response = await fetch(request, { cache: 'no-cache', signal: network.signal })
    clearTimeout(slow) // it answered: the rest of the page can take its time
    if (response.ok && response.headers.get('content-type')?.includes('text/html')) {
      const cache = await caches.open(CACHE)
      await cache.put(PAGE, response.clone())
    }
    return response
  } catch (error) {
    clearTimeout(slow)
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
