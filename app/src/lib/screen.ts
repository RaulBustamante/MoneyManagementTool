import { useSyncExternalStore } from 'react'

/**
 * Same breakpoints as index.css, set by the content: from `desk` there is room for a side menu and from
 * `wide` for two columns. Below that, or with a big zoom on a PC, the phone layout is the right one.
 */
export type ScreenSize = 'phone' | 'desk' | 'wide'

const DESK = '(min-width: 900px)'
const WIDE = '(min-width: 1180px)'

function subscribe(listener: () => void): () => void {
  const queries = [window.matchMedia(DESK), window.matchMedia(WIDE)]
  queries.forEach((query) => query.addEventListener('change', listener))
  return () => queries.forEach((query) => query.removeEventListener('change', listener))
}

function current(): ScreenSize {
  if (window.matchMedia(WIDE).matches) return 'wide'
  return window.matchMedia(DESK).matches ? 'desk' : 'phone'
}

export function useScreenSize(): ScreenSize {
  return useSyncExternalStore(subscribe, current)
}
