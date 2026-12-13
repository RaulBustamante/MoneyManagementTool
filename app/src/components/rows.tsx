import type { ReactNode } from 'react'
import { dateColumn, dueText } from '../lib/dates'
import { formatMoney } from '../lib/money'
import { RECURRENCES } from '../lib/labels'
import type { Commitment, Movement } from '../lib/types'
import { Money } from './Money'

/** A list row: a button when it leads somewhere, plain text otherwise. */
export function Row({ onClick, children }: { onClick?: () => void; children: ReactNode }) {
  return <li>{onClick === undefined ? <div className="row">{children}</div> : <button className="row" type="button" onClick={onClick}>{children}</button>}</li>
}

export function RowText({ title, sub, tag }: { title: ReactNode; sub?: ReactNode; tag?: ReactNode }) {
  return (
    <span className="row-main">
      <span className="row-title">{title}{tag !== undefined && <> {tag}</>}</span>
      {sub !== undefined && <span className="row-sub">{sub}</span>}
    </span>
  )
}

export function CommitmentRow({ commitment, today, onClick }: { commitment: Commitment; today: string; onClick: () => void }) {
  const { top, number } = dateColumn(commitment.due_on, today)
  const tone = commitment.payroll_deducted ? 'muted' : commitment.overdue ? 'faltante' : 'comprometido'
  return (
    <Row onClick={onClick}>
      <span className="row-date"><span className="dow">{top}</span><span className="day num">{number}</span></span>
      <RowText title={commitment.name ?? 'Compromiso'} sub={commitmentDetail(commitment, today)} />
      <span className="row-amount">
        <Money cents={commitment.remaining_cents} currency={commitment.currency} tone={tone} />
        {commitment.overdue && !commitment.payroll_deducted && <span className="row-action">Pagar ahora</span>}
      </span>
    </Row>
  )
}

function commitmentDetail(commitment: Commitment, today: string): ReactNode {
  if (commitment.overdue && !commitment.payroll_deducted) {
    return <span className="is-faltante">{dueText(commitment.due_on, today)}</span>
  }
  if (commitment.payroll_deducted) return 'Por nómina: ya viene descontado de tu cobro'
  if (commitment.no_interest_cents !== null && commitment.no_interest_cents > commitment.amount_cents) {
    return `Tu plan. Sin intereses: ${formatMoney(commitment.no_interest_cents)}`
  }
  if (commitment.is_statement) return 'Para no generar intereses'
  if (commitment.sequence !== null && commitment.sequence_total !== null) return `Pago ${commitment.sequence} de ${commitment.sequence_total}`
  return commitment.recurrence === null ? dueText(commitment.due_on, today) : RECURRENCES[commitment.recurrence]
}

export function MovementRow({ movement, onClick }: { movement: Movement; onClick: () => void }) {
  // An opening balance already has the account in its title.
  const sub = [movement.type === 'opening_balance' ? 'con lo que empezaste' : movement.account?.name, movementNote(movement)].filter((part) => part !== undefined && part !== '').join(' · ')
  const sign = movement.direction === 'in' ? '+' : movement.direction === 'out' ? '−' : undefined
  return (
    <Row onClick={onClick}>
      <RowText title={movement.title} sub={movement.note === null ? sub : `${sub} · ${movement.note}`} />
      <span className={movement.voided ? 'row-amount is-voided' : 'row-amount'}>
        <Money cents={movement.amount_cents} sign={sign} tone={movement.voided ? 'muted' : movement.direction === 'in' ? 'libre' : undefined} />
      </span>
    </Row>
  )
}

function movementNote(movement: Movement): string {
  if (movement.voided) return 'anulado'
  if (movement.type === 'debt_payment') return 'baja tu deuda, no es gasto'
  if (movement.type === 'loan_disbursement') return 'es deuda, no ingreso'
  if (movement.installment_months !== null) return `${movement.installment_months} meses sin intereses`
  return movement.planned === false ? 'sin planear' : ''
}
