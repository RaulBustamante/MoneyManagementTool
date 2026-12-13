import { navigate } from '../lib/router'
import { useLedgerState } from '../state/ledger'
import { useUi } from '../state/ui'
import { Icon } from './Icon'

export function TopBar() {
  const { type, switchTo, failure } = useLedgerState()
  const { toast } = useUi()
  const name = type === 'personal' ? 'Personal' : 'Mi negocio'

  return (
    <header className="topbar">
      <button
        className="ledger-switch" type="button" aria-label={`Cambiar de libro. Ahora: ${name}`}
        onClick={() => {
          const next = type === 'personal' ? 'business' : 'personal'
          switchTo(next)
          navigate('/hoy')
          toast(next === 'personal' ? 'Libro Personal' : 'Libro Mi negocio: su dinero nunca se suma a tu libre.')
        }}
      >
        {name}<Icon name="chevronDown" small />
      </button>
      {failure !== null && <span className="offline-pill" role="status">Sin actualizar</span>}
      <button className="icon-button" type="button" onClick={() => navigate('/ajustes')} aria-label="Ajustes"><Icon name="settings" /></button>
    </header>
  )
}
