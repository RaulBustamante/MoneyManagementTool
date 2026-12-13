import { navigate } from '../lib/router'
import { useLedgerState } from '../state/ledger'
import { useUi } from '../state/ui'
import { Icon, type IconName } from './Icon'

const TABS: { path: string; label: string; icon: IconName }[] = [
  { path: '/hoy', label: 'Hoy', icon: 'home' },
  { path: '/movimientos', label: 'Movimientos', icon: 'list' },
  { path: '/compromisos', label: 'Compromisos', icon: 'calendar' },
  { path: '/plan', label: 'Plan', icon: 'steps' },
]

export function TabBar({ path }: { path: string }) {
  const { type, overview } = useLedgerState()
  const { open } = useUi()
  const current = path.startsWith('/deudas/') ? '/compromisos' : path
  const tab = ({ path: to, label, icon }: (typeof TABS)[number]) => (
    <button key={to} className="tab" type="button" aria-current={current === to ? 'page' : undefined} onClick={() => navigate(to)}>
      <Icon name={icon} />{label}
    </button>
  )

  return (
    <nav className="tabbar" aria-label="Secciones">
      {TABS.slice(0, 2).map(tab)}
      <button
        className="tab tab-add" type="button" disabled={overview === null}
        onClick={() => open(type === 'personal' ? { kind: 'record' } : { kind: 'businessRecord', mode: 'sale' })}
      >
        <span className="tab-add-circle"><Icon name="plus" /></span>Registrar
      </button>
      {TABS.slice(2).map(tab)}
    </nav>
  )
}
