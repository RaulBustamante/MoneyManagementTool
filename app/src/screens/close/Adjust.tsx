import { useId, useState } from 'react'
import { Chips, Form, Segmented, Submit } from '../../components/form'
import { LevelPanel } from '../../components/LevelPanel'
import { api } from '../../lib/api'
import { movedToReserve } from '../../lib/allocation'
import { adjustmentIdeas } from '../../lib/close'
import { formatMoney } from '../../lib/money'
import type { EndedWeek, WeekReview } from '../../lib/types'
import { useOverview } from '../../state/ledger'
import { useAction } from '../../state/useAction'

/** CIE-01 step 4, CIE-05, CIE-06: what happened with the last adjustment, the next one, and the week is closed. */
export function Adjust({ week, review, onDone }: { week: EndedWeek; review: WeekReview; onDone: () => void }) {
  const { overview, url } = useOverview()
  const toReserve = movedToReserve(overview.allocation)
  const { run, busy, error } = useAction()
  const [met, setMet] = useState<boolean | null>(null)
  const [text, setText] = useState('')
  const inputId = useId()
  const ideas = adjustmentIdeas(review, overview.categories)

  const close = async () => {
    const body = { from: week.from, adjustment: text.trim() || null, previous_met: met }
    if (await run((key) => api('POST', `${url}/cycle-closes`, body, key), () => `Semana ${week.iso_week} cerrada.`)) onDone()
  }

  return (
    <Form onSubmit={() => void close()}>
      {review.previous_adjustment !== null && (
        <section className="panel">
          <p className="panel-text">La semana pasada dijiste:</p>
          <p className="panel-title">{review.previous_adjustment.text}</p>
          <p className="panel-text" style={{ margin: '12px 0 8px' }}>¿Lo cumpliste?</p>
          <Segmented
            label="¿Lo cumpliste?" value={met === null ? '' : met ? 'yes' : 'no'} onChange={(value) => setMet(value === 'yes')}
            options={[{ value: 'yes', label: 'Sí' }, { value: 'no', label: 'No' }]}
          />
        </section>
      )}
      <div>
        <label className="text-label" htmlFor={inputId}>Una sola cosa, concreta. La revisamos en tu siguiente cierre.</label>
        <input id={inputId} className="text-input" type="text" autoComplete="off" maxLength={140} placeholder={ideas[0]} value={text} onChange={(event) => setText(event.target.value)} />
      </div>
      <Chips label="Ideas para ajustar" value={text} onChange={setText} options={ideas.map((idea) => ({ value: idea, label: idea }))} />
      <LevelPanel>{toReserve > 0 && <p className="panel-text">Tu colchón recibió <strong className="num">{formatMoney(toReserve)}</strong> de este reparto.</p>}</LevelPanel>
      <p className="fine-print">Al cerrar, las cifras de esta semana ya no cambian. Si después corriges algo, el cambio aparece en el siguiente cierre.</p>
      <Submit busy={busy} busyText="Cerrando…" error={error}>Cerrar la semana {week.iso_week}</Submit>
    </Form>
  )
}
