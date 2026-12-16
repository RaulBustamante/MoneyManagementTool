/**
 * Serves dist as nginx does in production: same security headers (read from ops/nginx-site.conf), the app
 * for any path that is not a file and the API behind the same origin.
 */
import { createReadStream, existsSync, readFileSync, statSync } from 'node:fs'
import { createServer, request, type IncomingMessage, type ServerResponse } from 'node:http'
import { extname, join, normalize } from 'node:path'

const PORT = 4173
const API = { host: '127.0.0.1', port: 8000 }
const DIST = join(import.meta.dirname, '../dist')
const TYPES: Record<string, string> = {
  '.html': 'text/html; charset=utf-8', '.js': 'text/javascript', '.css': 'text/css', '.svg': 'image/svg+xml',
  '.png': 'image/png', '.webmanifest': 'application/manifest+json', '.json': 'application/json',
  '.pdf': 'application/pdf', // the manual (D-53); nginx sends it from its own mime.types
}

const site = readFileSync(join(import.meta.dirname, '../../ops/nginx-site.conf'), 'utf8')
const headers = Object.fromEntries(
  [...site.matchAll(/add_header (\S+) "([^"]+)" always;/g)]
    .map(([, name, value]) => [name, value])
    .filter(([name]) => name !== 'Strict-Transport-Security'), // here there is no HTTPS
)

const isApi = (path: string, method: string | undefined) => /^\/(api|sanctum|logout|user|up)(\/|$)/.test(path)
  || (method === 'POST' && /^\/(login|two-factor-challenge|register)$/.test(path))

function toApi(incoming: IncomingMessage, outgoing: ServerResponse): void {
  const call = request({ ...API, path: incoming.url, method: incoming.method, headers: incoming.headers }, (answer) => {
    outgoing.writeHead(answer.statusCode ?? 502, { ...answer.headers, ...headers })
    answer.pipe(outgoing)
  })
  call.on('error', () => outgoing.writeHead(502).end())
  incoming.pipe(call)
}

createServer((incoming, outgoing) => {
  const { pathname } = new URL(incoming.url ?? '/', `http://localhost:${PORT}`)
  if (isApi(pathname, incoming.method)) return toApi(incoming, outgoing)

  const asked = join(DIST, normalize(pathname))
  const file = asked.startsWith(DIST) && existsSync(asked) && statSync(asked).isFile() ? asked : join(DIST, 'index.html')
  outgoing.writeHead(200, { 'content-type': TYPES[extname(file)] ?? 'application/octet-stream', ...headers })
  createReadStream(file).pipe(outgoing)
}).listen(PORT)
