import type { MouseEvent, ReactNode } from 'react'
import { navigate } from '../lib/router'

/** A real link, so a PC can open it in another tab; a plain click stays inside the app. */
export function InternalLink({ path, className, isCurrent = false, children }: { path: string; className?: string; isCurrent?: boolean; children: ReactNode }) {
  const follow = (event: MouseEvent) => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) return
    event.preventDefault()
    navigate(path)
  }
  return <a className={className} href={path} aria-current={isCurrent ? 'page' : undefined} onClick={follow}>{children}</a>
}
