import { useCallback, useState } from 'react'
import { ApiError } from '../../lib/api'

/** Runs one request of an access form and keeps its error. */
export function useAccessForm() {
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const run = useCallback(async (send: () => Promise<void>): Promise<boolean> => {
    setBusy(true)
    setError(null)
    try {
      await send()
      return true
    } catch (failure) {
      setError(failure instanceof ApiError ? failure.message : 'Algo falló. Inténtalo otra vez.')
      return false
    } finally {
      setBusy(false)
    }
  }, [])
  return { busy, error, run }
}
