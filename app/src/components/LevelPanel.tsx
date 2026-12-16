import type { ReactNode } from 'react'
import { LEVELS, levelName, levelStatus } from '../lib/levels'
import { useOverview } from '../state/ledger'
import { Meter } from './Meter'

/** NIV-02: the level, how far along it is and what is missing for the next one. */
export function LevelPanel({ children }: { children?: ReactNode }) {
  const { overview } = useOverview()
  const { level, indicators } = overview
  if (level === null || indicators === null) return null

  const status = levelStatus(level, indicators, overview.ledger.setup_completed, new Map(overview.debts.map((debt) => [debt.id, debt.name])))
  return (
    <section className="section panel level-panel">
      <p className="panel-kicker">Nivel {level.current} de {LEVELS.length}</p>
      <h2 className="panel-title">{status.priority ?? levelName(level.current)}</h2>
      {status.progress !== null && <Meter value={status.progress.done} total={status.progress.goal} label={`Avance de ${levelName(level.current)}`} />}
      <p className="panel-text">{status.text}</p>
      {children}
    </section>
  )
}
