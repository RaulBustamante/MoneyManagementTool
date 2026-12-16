import { StatementLine } from '../components/Figures'
import { Section } from '../components/ScreenHead'
import { baselineLead, baselineLines } from '../lib/baseline'
import type { Baseline as Data } from '../lib/types'

/** 4.3: where the person started and how far they are now, in money spent without a plan. */
export function Baseline({ data }: { data: Data }) {
  const lines = baselineLines(data)
  return (
    <Section title="Contra tu inicio">
      <p className="fine-print" style={{ marginTop: 0 }}>{baselineLead(data)}</p>
      {lines.length > 0 && (
        <ul className="statement">
          {lines.map((line) => <StatementLine key={line.label} label={line.label} value={line.value} detail={line.detail} />)}
        </ul>
      )}
    </Section>
  )
}
