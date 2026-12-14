import { LevelPanel } from '../components/LevelPanel'
import { Section } from '../components/ScreenHead'
import { LEVELS, MEASURED_LEVELS } from '../lib/levels'
import { useOverview } from '../state/ledger'

/** NIV-01: the staircase of docs/METODO.md, with the level that the data says. */
export function Levels() {
  const { overview } = useOverview()
  const current = overview.level?.current ?? 1

  return (
    <Section title="Los 8 niveles">
      <LevelPanel />
      <ol className="levels">
        {LEVELS.map((level, index) => {
          const number = index + 1
          const state = number < current ? 'is-done' : number === current ? 'is-current' : 'is-future'
          return (
            <li className={`level ${state}`} key={level.name} aria-current={number === current ? 'step' : undefined}>
              <span className="level-index" aria-hidden="true">{number < current ? '✓' : number}</span>
              <div>
                <p className="level-name">{level.name}{number < current && <span className="visually-hidden">, completado</span>}</p>
                <p className="level-exit">{level.exit}{number > MEASURED_LEVELS && ' Se mide en la Fase 3.'}</p>
              </div>
            </li>
          )
        })}
      </ol>
    </Section>
  )
}
