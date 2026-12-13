import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { api, ApiError, handleSignedOut } from './api'

const json = (status: number, body: unknown) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })
const calls = vi.fn<typeof fetch>()

beforeEach(() => {
  calls.mockReset()
  vi.stubGlobal('fetch', calls)
  vi.stubGlobal('document', { cookie: 'XSRF-TOKEN=abc%3D' })
})

afterEach(() => {
  vi.unstubAllGlobals()
  handleSignedOut(() => {})
})

describe('API client (D-06)', () => {
  it('says where it comes from, or Sanctum would ignore the session behind no-referrer', async () => {
    calls.mockResolvedValue(json(200, { data: 1 }))
    await expect(api('GET', '/api/me')).resolves.toEqual({ data: 1 })
    expect(calls.mock.calls[0][1]).toMatchObject({ referrerPolicy: 'same-origin', credentials: 'same-origin', cache: 'no-store' })
  })

  it('renews an expired token once and repeats the same request', async () => {
    calls.mockResolvedValueOnce(json(419, {})).mockResolvedValueOnce(new Response(null, { status: 204 })).mockResolvedValueOnce(json(201, { ok: true }))
    await expect(api('POST', '/api/movements', { client_uuid: 'x' })).resolves.toEqual({ ok: true })
    expect(calls.mock.calls.map(([path]) => path)).toEqual(['/api/movements', '/sanctum/csrf-cookie', '/api/movements'])
    expect(calls.mock.calls[2][1]?.headers).toMatchObject({ 'X-XSRF-TOKEN': 'abc=' })
  })

  it('sends the same key when the same form is retried (RN-01)', async () => {
    calls.mockResolvedValue(json(201, { data: { id: 1 } }))
    await api('POST', '/api/ledgers/1/accounts', { name: 'Efectivo' }, 'key-1')
    expect(calls.mock.calls[0][1]?.headers).toMatchObject({ 'Idempotency-Key': 'key-1' })
    await api('POST', '/api/ledgers/1/expenses', { client_uuid: 'x' })
    expect(calls.mock.calls[1][1]?.headers).not.toHaveProperty('Idempotency-Key')
  })

  it('tells apart no network, an ended session and a rule of the ledger', async () => {
    const signedOut = vi.fn()
    handleSignedOut(signedOut)

    calls.mockRejectedValueOnce(new TypeError('Failed to fetch'))
    const offline = await api('GET', '/api/summary').catch((error: unknown) => error)
    expect(offline).toBeInstanceOf(ApiError)
    expect((offline as ApiError).isOffline).toBe(true)
    expect(signedOut).not.toHaveBeenCalled()

    calls.mockResolvedValueOnce(json(401, { message: 'Unauthenticated.' }))
    await expect(api('GET', '/api/summary')).rejects.toThrow('Tu sesión terminó')
    expect(signedOut).toHaveBeenCalledOnce()

    calls.mockResolvedValueOnce(json(422, { message: 'x', errors: { amount_cents: ['Escribe un monto mayor que cero.'] } }))
    await expect(api('POST', '/api/movements', {})).rejects.toMatchObject({ status: 422, fields: { amount_cents: 'Escribe un monto mayor que cero.' } })
  })
})
