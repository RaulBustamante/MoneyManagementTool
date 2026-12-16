import { useEffect, useEffectEvent, type MouseEvent } from 'react'
import { navigate } from '../lib/router'
import { Segmented } from './form'
import { Icon, type IconName } from './Icon'
import { currentSection, LEDGER_NAMES, SECTIONS, useMenu } from './sections'

/** The menu of the PC: both ledgers, the sections and "Registrar" always in view. */
export function SideMenu({ path }: { path: string }) {
  const { type, changeTo, mark, record, canRecord } = useMenu()
  const current = currentSection(path)

  // With a modifier, so it never fires while typing nor gets in the way of a screen reader (WCAG 2.1.4).
  const onKey = useEffectEvent((event: KeyboardEvent) => {
    if (!event.altKey || event.ctrlKey || event.metaKey || event.code !== 'KeyN') return
    if (!canRecord || document.querySelector('dialog[open]') !== null) return
    event.preventDefault()
    record()
  })
  useEffect(() => {
    const listen = (event: KeyboardEvent) => onKey(event)
    window.addEventListener('keydown', listen)
    return () => window.removeEventListener('keydown', listen)
  }, [])

  return (
    <header className="side-menu">
      <p className="side-brand">Solvencia</p>
      <Segmented
        label="Libro" value={type} onChange={changeTo}
        options={[{ value: 'personal', label: LEDGER_NAMES.personal }, { value: 'business', label: LEDGER_NAMES.business }]}
      />
      <button className="btn btn-primary side-record" type="button" disabled={!canRecord} aria-keyshortcuts="Alt+N" onClick={record}>
        <Icon name="plus" small />Registrar<kbd aria-hidden="true">Alt N</kbd>
      </button>
      <nav className="side-links" aria-label="Secciones">
        {SECTIONS.map((section) => <SideLink key={section.path} {...section} isCurrent={!['/numeros', '/clientes', '/patrimonio'].includes(path) && current === section.path} />)}
        <SideLink path="/numeros" label="Números" icon="chart" isCurrent={path === '/numeros'} />
        {type === 'personal' && <SideLink path="/patrimonio" label="Patrimonio" icon="growth" isCurrent={path === '/patrimonio'} />}
        {type === 'business' && <SideLink path="/clientes" label="Clientes" icon="people" isCurrent={path === '/clientes'} />}
      </nav>
      <div className="side-foot">
        {mark !== null && <span className="offline-pill" role="status">{mark}</span>}
        <SideLink path="/guia" label="Guía" icon="book" isCurrent={path.startsWith('/guia')} />
        <SideLink path="/ajustes" label="Ajustes" icon="settings" isCurrent={current === '/ajustes'} />
      </div>
    </header>
  )
}

/** A real link, so a PC can open it in another tab. */
function SideLink({ path, label, icon, isCurrent }: { path: string; label: string; icon: IconName; isCurrent: boolean }) {
  const follow = (event: MouseEvent) => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) return
    event.preventDefault()
    navigate(path)
  }
  return <a className="side-link" href={path} aria-current={isCurrent ? 'page' : undefined} onClick={follow}><Icon name={icon} />{label}</a>
}
