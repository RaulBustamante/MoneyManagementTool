import { useCallback, useEffect, useMemo, useRef, useState, type ReactNode } from 'react'
import { api, ApiError } from '../lib/api'
import type { Ledger, LedgerType, Overview } from '../lib/types'
import { LedgerContext, type LedgerState } from './ledger'

const STALE_AFTER_MS = 60_000

/**
 * Keeps one overview per ledger in memory. Nothing is written to the phone in this delivery: offline
 * reading arrives with its own rules (OFF-01).
 */
export function LedgerProvider({ children }: { children: ReactNode }) {
  const [type, setType] = useState<LedgerType>('personal')
  const [overviews, setOverviews] = useState<Partial<Record<LedgerType, Overview>>>({})
  const [failure, setFailure] = useState<string | null>(null)
  const ids = useRef<Partial<Record<LedgerType, number>> | null>(null)
  const loadedAt = useRef(0)

  const load = useCallback(async (which: LedgerType): Promise<Overview> => {
    try {
      if (ids.current === null) {
        const { data } = await api<{ data: Ledger[] }>('GET', '/api/ledgers')
        ids.current = Object.fromEntries(data.map((ledger) => [ledger.type, ledger.id]))
      }
      const { data } = await api<{ data: Overview }>('GET', `/api/ledgers/${ids.current[which]}/overview`)
      setOverviews((previous) => ({ ...previous, [which]: data }))
      setFailure(null)
      loadedAt.current = Date.now()
      return data
    } catch (error) {
      setFailure(error instanceof ApiError ? error.message : 'No se pudo cargar.')
      throw error
    }
  }, [])

  // The first read, and the one of the other ledger when it is chosen.
  useEffect(() => {
    load(type).catch(() => null)
  }, [load, type])

  // Coming back to the app shows today's figures, not those of the last time it was open.
  useEffect(() => {
    const onVisible = () => {
      if (document.visibilityState === 'visible' && Date.now() - loadedAt.current > STALE_AFTER_MS) load(type).catch(() => null)
    }
    document.addEventListener('visibilitychange', onVisible)
    return () => document.removeEventListener('visibilitychange', onVisible)
  }, [load, type])

  const value = useMemo<LedgerState>(() => {
    const urlOf = (which: LedgerType) => `/api/ledgers/${overviews[which]?.ledger.id ?? 0}`
    return {
      type,
      overview: overviews[type] ?? null,
      failure,
      url: urlOf(type),
      urlOf,
      switchTo: setType,
      refresh: () => load(type),
      peek: load,
    }
  }, [type, overviews, failure, load])

  return <LedgerContext value={value}>{children}</LedgerContext>
}
