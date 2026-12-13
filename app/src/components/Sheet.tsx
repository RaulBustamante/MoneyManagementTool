import { useEffect, useId, useLayoutEffect, useRef, type ReactNode } from 'react'
import { useUi } from '../state/ui'
import { Icon } from './Icon'

/**
 * Bottom sheet on the native dialog: focus stays inside, Escape closes it and the rest is inert. It
 * follows the visual viewport so the phone keyboard never covers the button that saves.
 */
export function Sheet({ title, children }: { title: string; children: ReactNode }) {
  const { sheet, close } = useUi()
  const dialog = useRef<HTMLDialogElement>(null)
  const heading = useRef<HTMLHeadingElement>(null)
  const touched = useRef(false)
  const titleId = useId()

  useLayoutEffect(() => {
    const element = dialog.current
    element?.showModal()
    const first = element?.querySelector<HTMLElement>('[data-autofocus]') ?? heading.current
    first?.focus({ preventScroll: true })
    return () => element?.close()
  }, [])

  useEffect(() => {
    const viewport = window.visualViewport
    if (viewport === null) return
    const follow = () => {
      const covered = Math.max(window.innerHeight - viewport.height - viewport.offsetTop, 0)
      dialog.current?.style.setProperty('--keyboard', `${covered}px`)
      dialog.current?.style.setProperty('--visible', `${viewport.height}px`)
    }
    follow()
    viewport.addEventListener('resize', follow)
    viewport.addEventListener('scroll', follow)
    return () => {
      viewport.removeEventListener('resize', follow)
      viewport.removeEventListener('scroll', follow)
    }
  }, [])

  return (
    <dialog
      ref={dialog}
      className={sheet?.closing === true ? 'sheet is-closing' : 'sheet'}
      aria-labelledby={titleId}
      onCancel={(event) => {
        event.preventDefault()
        close()
      }}
      onInput={() => {
        touched.current = true
      }}
      onClick={(event) => {
        // A tap on the backdrop closes it, unless something was typed: losing a form by accident hurts.
        if (event.target === dialog.current && !touched.current) close()
      }}
    >
      <div className="sheet-body">
        <div className="sheet-grabber" aria-hidden="true" />
        <div className="sheet-head">
          <h2 className="sheet-title" id={titleId} ref={heading} tabIndex={-1}>{title}</h2>
          <button className="icon-button" type="button" onClick={close} aria-label="Cerrar"><Icon name="x" /></button>
        </div>
        {children}
      </div>
    </dialog>
  )
}
