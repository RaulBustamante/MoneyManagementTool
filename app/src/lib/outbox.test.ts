import { describe, expect, it, vi } from 'vitest'
import { ApiError } from './api'
import { sendPending } from './outbox'
import type { PendingExpense } from './pending'

const item = (uuid: string, at: number, failure: string | null = null) => ({ uuid, at, failure }) as PendingExpense

async function run(items: PendingExpense[], answers: Record<string, ApiError> = {}) {
  const log: string[] = []
  const post = vi.fn(async ({ uuid }: PendingExpense) => {
    if (answers[uuid] !== undefined) throw answers[uuid]
  })
  await sendPending(items, {
    post,
    sent: async ({ uuid }) => log.push(`sent ${uuid}`),
    refused: async ({ uuid }, reason) => log.push(`refused ${uuid}: ${reason}`),
  })
  return { log, asked: post.mock.calls.map(([{ uuid }]) => uuid) }
}

describe('what was recorded without a network (TC-031, OFF-02)', () => {
  it('goes in the order it was recorded', async () => {
    expect((await run([item('b', 2), item('a', 1)])).log).toEqual(['sent a', 'sent b'])
  })

  it('stops and keeps the rest when nobody answers', async () => {
    for (const status of [0, 401, 419, 429, 503]) {
      expect(await run([item('a', 1), item('b', 2)], { a: new ApiError(status, 'x') })).toEqual({ log: [], asked: ['a'] })
    }
  })

  it('keeps what the server refuses with its reason, and sends the others', async () => {
    const { log } = await run([item('a', 1), item('b', 2)], { a: new ApiError(422, 'Ese apartado no tiene dinero.') })
    expect(log).toEqual(['refused a: Ese apartado no tiene dinero.', 'sent b'])
  })

  it('does not insist on what was already refused', async () => {
    expect(await run([item('a', 1, 'No se pudo.'), item('b', 2)])).toEqual({ log: ['sent b'], asked: ['b'] })
  })
})
