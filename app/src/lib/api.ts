/**
 * Client for the API: same origin, session cookie and CSRF header (D-06). Every failure becomes an
 * ApiError with a sentence the person can act on.
 */
export class ApiError extends Error {
  readonly status: number
  readonly code: string | null
  readonly fields: Record<string, string>

  constructor(status: number, message: string, code: string | null = null, fields: Record<string, string> = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.code = code
    this.fields = fields
  }

  /** The request never got an answer: it may or may not have been recorded. */
  get isOffline(): boolean {
    return this.status === 0
  }
}

/** With a weak signal a request can hang for minutes: past this, it is the same as no network. */
const TIMEOUT_MS = { read: 10_000, write: 20_000 }

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'

const MESSAGES: Record<number, string> = {
  401: 'Tu sesión terminó. Entra otra vez.',
  403: 'No tienes acceso a eso.',
  404: 'Eso ya no existe o no es tuyo.',
  429: 'Demasiados intentos. Espera un momento.',
  503: 'Solvencia se está actualizando. Vuelve en un minuto.',
}

let onSignedOut: () => void = () => {}

/** What to do when the session ends in the middle of something. */
export function handleSignedOut(listener: () => void): void {
  onSignedOut = listener
}

/**
 * The key makes a retry safe when the body has no client_uuid: repeating it returns the first answer
 * instead of a second account or a second reserve.
 */
export async function api<T>(method: Method, path: string, body?: unknown, key?: string): Promise<T> {
  let response = await send(method, path, body, key)
  if (response.status === 419) {
    await refreshCsrf() // the token expired with the previous session
    response = await send(method, path, body, key)
  }
  if (response.ok) {
    return (response.status === 204 || response.headers.get('content-length') === '0' ? null : await response.json().catch(() => null)) as T
  }

  const error = await toError(response)
  if (response.status === 401 && path.startsWith('/api/') && path !== '/api/me') onSignedOut()
  throw error
}

export async function refreshCsrf(): Promise<void> {
  await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin', signal: AbortSignal.timeout(TIMEOUT_MS.read) }).catch(() => {
    throw offline()
  })
}

async function send(method: Method, path: string, body: unknown, key: string | undefined): Promise<Response> {
  if (method !== 'GET' && csrfToken() === null) await refreshCsrf()
  const headers: Record<string, string> = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
  const token = csrfToken()
  if (token !== null) headers['X-XSRF-TOKEN'] = token
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  if (key !== undefined) headers['Idempotency-Key'] = key

  try {
    return await fetch(path, {
      method, headers, credentials: 'same-origin', cache: 'no-store',
      // Pages are served with no-referrer, and Sanctum only opens the session of a request that says where it comes from.
      referrerPolicy: 'same-origin',
      signal: AbortSignal.timeout(method === 'GET' ? TIMEOUT_MS.read : TIMEOUT_MS.write),
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } catch {
    throw offline()
  }
}

function offline(): ApiError {
  return new ApiError(0, 'Sin conexión. Inténtalo otra vez cuando haya red.')
}

function csrfToken(): string | null {
  const match = /(?:^|; )XSRF-TOKEN=([^;]+)/.exec(document.cookie)
  return match === null ? null : decodeURIComponent(match[1])
}

async function toError(response: Response): Promise<ApiError> {
  const data = (await response.json().catch(() => null)) as { message?: string; code?: string; errors?: Record<string, string[]> } | null
  const fields = Object.fromEntries(Object.entries(data?.errors ?? {}).map(([field, messages]) => [field, messages[0]]))
  const spoken = response.status === 422 || response.status === 409 || data?.code !== undefined ? data?.message : undefined
  const message = Object.values(fields)[0] ?? spoken ?? MESSAGES[response.status] ?? 'Algo falló de nuestro lado. Inténtalo otra vez.'

  return new ApiError(response.status, message, data?.code ?? null, fields)
}
