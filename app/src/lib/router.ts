import { useSyncExternalStore } from 'react'

/**
 * A few fixed screens do not need a routing library: the path is the state.
 */
const listeners = new Set<() => void>()

function subscribe(listener: () => void): () => void {
  listeners.add(listener)
  window.addEventListener('popstate', listener)
  return () => {
    listeners.delete(listener)
    window.removeEventListener('popstate', listener)
  }
}

export function usePath(): string {
  return useSyncExternalStore(subscribe, () => window.location.pathname)
}

export function navigate(path: string, options: { replace?: boolean } = {}): void {
  if (path === window.location.pathname) return
  window.history[options.replace ? 'replaceState' : 'pushState'](null, '', path)
  window.scrollTo(0, 0)
  listeners.forEach((listener) => listener())
}
