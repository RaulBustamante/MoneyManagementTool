import { useCallback, useMemo, useRef, useState, type ReactNode } from 'react'
import { flushSync } from 'react-dom'
import { UiContext, type SheetRequest, type UiState } from './ui'

const CLOSE_MS = 200
const TOAST_MS = 4200

export function UiProvider({ children }: { children: ReactNode }) {
  const [sheet, setSheet] = useState<UiState['sheet']>(null)
  const [message, setMessage] = useState('')
  const [isToastVisible, setToastVisible] = useState(false)
  const [version, setVersion] = useState(0)
  const lastId = useRef(0)
  const closeTimer = useRef(0)
  const toastTimer = useRef(0)

  const open = useCallback((request: SheetRequest) => {
    window.clearTimeout(closeTimer.current)
    lastId.current += 1
    // Rendered inside the tap itself, so the phone lets the amount take the focus and shows its keyboard.
    flushSync(() => setSheet({ id: lastId.current, request, closing: false }))
  }, [])

  const close = useCallback(() => {
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    setSheet((current) => (current === null ? null : { ...current, closing: true }))
    window.clearTimeout(closeTimer.current)
    closeTimer.current = window.setTimeout(() => setSheet(null), still ? 0 : CLOSE_MS)
  }, [])

  const toast = useCallback((text: string) => {
    setMessage(text)
    setToastVisible(true)
    window.clearTimeout(toastTimer.current)
    toastTimer.current = window.setTimeout(() => setToastVisible(false), TOAST_MS)
  }, [])

  const bump = useCallback(() => setVersion((current) => current + 1), [])
  const value = useMemo<UiState>(() => ({ sheet, open, close, toast, version, bump }), [sheet, open, close, toast, version, bump])

  return (
    <UiContext value={value}>
      {children}
      <div className={isToastVisible ? 'toast is-visible' : 'toast'} role="status" aria-live="polite">{message}</div>
    </UiContext>
  )
}
