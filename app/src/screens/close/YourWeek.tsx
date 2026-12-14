import { RowsLoading } from '../../components/Loading'
import { WeekView } from '../../components/WeekView'
import { lateChanges } from '../../lib/close'
import { formatMoney } from '../../lib/money'
import type { WeekReview } from '../../lib/types'
import { useOverview } from '../../state/ledger'
import { useRemote } from '../../state/useRemote'

/** CIE-02, CIE-03: the week with its figures and its three questions already answered. */
export function YourWeek({ onDone }: { onDone: (review: WeekReview) => void }) {
  const { url } = useOverview()
  const { data, failure, reload } = useRemote<{ data: WeekReview | null }>(`${url}/cycle-closes/pending`)
  const review = data?.data ?? null

  if (review === null) {
    return failure === null
      ? <RowsLoading rows={4} />
      : <p className="empty">{failure} <button className="link" type="button" onClick={reload}>Intentar otra vez</button></p>
  }

  return (
    <>
      <WeekView week={review} />
      <Notes review={review} />
      <div className="submit"><button className="btn btn-primary btn-block" type="button" onClick={() => onDone(review)}>Seguir</button></div>
    </>
  )
}

/** Only what helps to read the figures of this week. */
function Notes({ review }: { review: WeekReview }) {
  const late = lateChanges(review.late)
  return (
    <>
      {review.leftover_cents !== null && <p className="fine-print">{review.leftover_cents < 0 ? 'Lo que te faltó' : 'Lo que te sobró'} es tu libre justo antes de registrar tu cobro.</p>}
      {review.is_first && <p className="fine-print">Es tu primera semana: cuenta desde el día en que empezaste a registrar.</p>}
      {review.bank_difference_cents > 0 && <p className="fine-print">La app y tus bancos no coincidían por <strong className="num">{formatMoney(review.bank_difference_cents)}</strong>. Ya quedó como ajuste.</p>}
      {late !== null && <p className="fine-print">Corregiste semanas ya cerradas: {late}. Sus cifras se quedan como estaban.</p>}
    </>
  )
}
