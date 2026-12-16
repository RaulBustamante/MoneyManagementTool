import { navigate } from '../lib/router'
import { useLedgerState } from '../state/ledger'
import { useUi } from '../state/ui'
import type { IconName } from './Icon'

/** The same sections on the phone and on the PC: only where they are drawn changes. */
export const SECTIONS: { path: string; label: string; icon: IconName }[] = [
  { path: '/hoy', label: 'Hoy', icon: 'home' },
  { path: '/movimientos', label: 'Movimientos', icon: 'list' },
  { path: '/compromisos', label: 'Compromisos', icon: 'calendar' },
  { path: '/plan', label: 'Plan', icon: 'steps' },
]

export const currentSection = (path: string) => (path.startsWith('/deudas/') ? '/compromisos' : path === '/quiero' ? '/hoy' : path === '/numeros' || path === '/clientes' || path === '/patrimonio' ? '/plan' : path === '/importar' ? '/movimientos' : path)

export const LEDGER_NAMES = { personal: 'Personal', business: 'Mi negocio' } as const

/** What both menus do: record in the open ledger and change ledgers. */
export function useMenu() {
  const { type, overview, switchTo, failure, connection } = useLedgerState()
  const { open, toast } = useUi()
  return {
    type,
    /** The discreet mark next to the menu; null while the figures are fresh. */
    mark: connection.isOffline ? 'Sin conexión' : failure !== null ? 'Sin actualizar' : null,
    canRecord: overview !== null,
    record: () => open(type === 'personal' ? { kind: 'record' } : { kind: 'businessRecord', mode: 'sale' }),
    changeTo: (next: typeof type) => {
      if (next === type) return
      switchTo(next)
      navigate('/hoy')
      toast(next === 'personal' ? 'Libro Personal' : 'Libro Mi negocio: su dinero nunca se suma a tu libre.')
    },
  }
}
