import { useEffect } from 'react'
import { refreshDevice } from '../lib/push'
import { navigate } from '../lib/router'

/** Touching a notice opens its screen even when the app was already open (public/sw.js). */
export function useNoticeLinks(): void {
  useEffect(() => {
    void refreshDevice().catch(() => null)
    if (!('serviceWorker' in navigator)) return
    const onMessage = (event: MessageEvent<{ type?: string; path?: string } | null>) => {
      if (event.data?.type === 'open' && event.data.path !== undefined) navigate(event.data.path)
    }
    navigator.serviceWorker.addEventListener('message', onMessage)
    return () => navigator.serviceWorker.removeEventListener('message', onMessage)
  }, [])
}
