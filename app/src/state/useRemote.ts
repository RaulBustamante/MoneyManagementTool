import { useCallback, useEffect, useState } from 'react'
import { api, ApiError } from '../lib/api'
import { keep, recall } from '../lib/device'
import { isUnreachable } from '../lib/outbox'
import { useLedgerState } from './ledger'
import { useUi } from './ui'

/**
 * Data of one screen that the overview does not carry. Reads again after every write and when the
 * network comes or goes; without one, it shows the last answer (OFF-01).
 */
export function useRemote<T>(path: string): { data: T | null; failure: string | null; reload: () => void } {
  const { version } = useUi()
  const { isOffline } = useLedgerState().connection
  const [attempt, setAttempt] = useState(0)
  const [state, setState] = useState<{ path: string; data: T | null; failure: string | null }>({ path, data: null, failure: null })

  useEffect(() => {
    let active = true
    const read = async () => {
      try {
        const data = await api<T>('GET', path)
        if (!active) return
        setState({ path, data, failure: null })
        await keep(`answer:${path}`, data)
      } catch (error) {
        const kept = isUnreachable(error) ? await recall<T>(`answer:${path}`) : null
        if (!active) return
        setState((previous) => ({
          path,
          data: previous.path === path && previous.data !== null ? previous.data : kept?.value ?? null,
          failure: kept !== null ? null : error instanceof ApiError ? error.message : 'No se pudo cargar.',
        }))
      }
    }
    void read()
    return () => {
      active = false
    }
  }, [path, version, attempt, isOffline])

  const reload = useCallback(() => setAttempt((current) => current + 1), [])
  const isCurrent = state.path === path
  return { data: isCurrent ? state.data : null, failure: isCurrent ? state.failure : null, reload }
}
