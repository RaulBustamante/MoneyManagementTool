import { ApiError } from './api'
import type { PendingExpense } from './pending'

/** The connection or the server is not there; what was asked could still be right. */
export function isUnreachable(error: unknown): boolean {
  return error instanceof ApiError && (error.status === 0 || error.status >= 500 || [401, 419, 429].includes(error.status))
}

/**
 * Sends what was recorded without a network, in order. It stops when nobody answers and keeps the rest;
 * what the server refuses stays in the list with its reason, so nothing disappears without a word. Its
 * uuid makes it safe to send the same one again (RN-01).
 */
export async function sendPending(items: readonly PendingExpense[], steps: {
  post: (item: PendingExpense) => Promise<unknown>
  sent: (item: PendingExpense) => Promise<unknown>
  refused: (item: PendingExpense, reason: string) => Promise<unknown>
}): Promise<void> {
  for (const item of items.filter(({ failure }) => failure === null).sort((a, b) => a.at - b.at)) {
    try {
      await steps.post(item)
    } catch (error) {
      if (isUnreachable(error)) return
      await steps.refused(item, error instanceof ApiError ? error.message : 'No se pudo guardar.')
      continue
    }
    await steps.sent(item)
  }
}
