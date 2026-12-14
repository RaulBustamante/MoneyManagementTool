import { useCallback, useState } from 'react'
import { ApiError } from '../lib/api'
import { dayName } from '../lib/dates'
import { formatMoney } from '../lib/money'
import { knownFree } from '../lib/pending'
import type { Overview } from '../lib/types'
import { Queued, useLedgerState } from './ledger'
import { useUi } from './ui'

/**
 * One write: sends it once, refreshes the figures and says how things are now. The uuid stays the same
 * while the person retries the same form, so a lost answer never records it twice.
 */
export function useAction() {
  const { refresh } = useLedgerState()
  const { close, toast, bump } = useUi()
  const [uuid, setUuid] = useState(() => crypto.randomUUID())
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const run = useCallback(async (send: (uuid: string) => Promise<unknown>, done: (next: Overview) => string = whatIsLeft): Promise<boolean> => {
    setBusy(true)
    setError(null)
    let answer: unknown
    try {
      answer = await send(uuid)
    } catch (failure) {
      if (failure instanceof ApiError && failure.code === 'already_recorded') {
        setUuid(crypto.randomUUID())
        void refresh().catch(() => null) // shows what the first attempt did save
      }
      setError(failure instanceof ApiError ? failure.message : 'Algo falló. Inténtalo otra vez.')
      setBusy(false)
      return false
    }

    setUuid(crypto.randomUUID())
    const queued = answer instanceof Queued ? answer.overview : null
    const next = queued ?? await refresh().catch(() => null)
    if (queued === null) bump()
    setBusy(false)
    close()
    if (queued !== null) toast(whatIsLeft(queued).replace('Listo.', 'Guardado sin conexión.'))
    else toast(next === null ? 'Guardado. No pude actualizar la cifra: revisa tu conexión.' : done(next))
    return true
  }, [uuid, refresh, bump, close, toast])

  return { run, busy, error, setError }
}

/** "Listo. Te quedan $1,220 libres hasta el jueves 17." */
export function whatIsLeft(overview: Overview): string {
  if (overview.business !== null) {
    return `Listo. El negocio tiene ${formatMoney(overview.business.available_cents)} disponibles.`
  }
  const free = knownFree(overview)
  if (free === null || overview.cycle.next_payday === null) return 'Listo.'

  const payday = dayName(overview.cycle.next_payday)
  return free.free_cents >= 0
    ? `Listo. Te quedan ${formatMoney(free.free_cents)} libres hasta el ${payday}.`
    : `Listo. Te faltan ${formatMoney(-free.free_cents)} para llegar al ${payday}.`
}
