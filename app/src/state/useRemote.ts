import { useCallback, useEffect, useState } from 'react'
import { api, ApiError } from '../lib/api'
import { useUi } from './ui'

/** Data of one screen that the overview does not carry. Reads again after every write. */
export function useRemote<T>(path: string): { data: T | null; failure: string | null; reload: () => void } {
  const { version } = useUi()
  const [attempt, setAttempt] = useState(0)
  const [state, setState] = useState<{ path: string; data: T | null; failure: string | null }>({ path, data: null, failure: null })

  useEffect(() => {
    let active = true
    api<T>('GET', path).then(
      (data) => active && setState({ path, data, failure: null }),
      (error: unknown) => active && setState((previous) => ({
        path, data: previous.path === path ? previous.data : null, failure: error instanceof ApiError ? error.message : 'No se pudo cargar.',
      })),
    )
    return () => {
      active = false
    }
  }, [path, version, attempt])

  const reload = useCallback(() => setAttempt((current) => current + 1), [])
  const isCurrent = state.path === path
  return { data: isCurrent ? state.data : null, failure: isCurrent ? state.failure : null, reload }
}
