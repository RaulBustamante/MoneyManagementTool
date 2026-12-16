import { navigate } from '../lib/router'
import { Icon } from './Icon'
import { LEDGER_NAMES, useMenu } from './sections'

export function TopBar() {
  const { type, changeTo, mark } = useMenu()
  const name = LEDGER_NAMES[type]

  return (
    <header className="topbar">
      <button
        className="ledger-switch" type="button" aria-label={`Cambiar de libro. Ahora: ${name}`}
        onClick={() => changeTo(type === 'personal' ? 'business' : 'personal')}
      >
        {name}<Icon name="chevronDown" small />
      </button>
      {mark !== null && <span className="offline-pill" role="status">{mark}</span>}
      <span className="topbar-actions">
        <button className="icon-button" type="button" onClick={() => navigate('/guia')} aria-label="Guía"><Icon name="book" /></button>
        <button className="icon-button" type="button" onClick={() => navigate('/ajustes')} aria-label="Ajustes"><Icon name="settings" /></button>
      </span>
    </header>
  )
}
