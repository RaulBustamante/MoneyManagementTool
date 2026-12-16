import { capitalize, monthAndYear } from './dates'
import { formatMoney } from './money'
import type { MonthSummary } from './types'

/** Names of the balance groups the API sends (BalanceSheet). */
export const GROUP_NAMES: Record<string, string> = {
  cash: 'Bancos y efectivo',
  savings: 'Ahorro',
  investments: 'Inversiones',
  retirement: 'Retiro',
  housing: 'Vivienda',
  vouchers: 'Vales',
  receivable: 'Por cobrar',
  business: 'Puesto en tu negocio',
  cards: 'Tarjetas',
  loans: 'Préstamos',
  payable: 'Por pagar',
}

/** How the money at hand moved, by kind of movement (CashFlow). */
export const FLOW_NAMES: Record<string, string> = {
  income: 'Ingresos',
  expense: 'Gastos',
  debt_payment: 'Pagos a deudas',
  transfer: 'Movido a otras cuentas',
  owner_draw: 'Retiros del negocio',
  capital_contribution: 'Aportaciones al negocio',
  loan_disbursement: 'Préstamos recibidos',
  adjustment: 'Ajustes con el banco',
  opening_balance: 'Saldos iniciales',
  fx_revaluation: 'Tipo de cambio',
  valuation: 'Cambio de valor',
  card_charges: 'Cargos del banco',
}

/** "Diciembre de 2026" */
export const monthTitle = (month: string) => capitalize(monthAndYear(`${month}-01`))

/** "Dic 2026", for the history table. */
export const monthShort = (month: string) => `${capitalize(monthName(month)).slice(0, 3)} ${month.slice(0, 4)}`

/** "noviembre" */
export const monthName = (month: string) => monthAndYear(`${month}-01`).split(' ')[0]

/** The month a number of months away, as "YYYY-MM". */
export function shiftMonth(month: string, months: number): string {
  const [year, number] = month.split('-').map(Number)
  const index = year * 12 + (number - 1) + months
  return `${Math.floor(index / 12)}-${String((index % 12) + 1).padStart(2, '0')}`
}

/** EST-03: the month in one sentence, and how it went against the one before. */
export function monthSentence(summary: MonthSummary, previous: MonthSummary | null, isCurrent: boolean): string {
  const start = isCurrent ? `En lo que va de ${monthName(summary.month)}` : `En ${monthName(summary.month)}`
  const kept = summary.result_cents >= 0 ? `te quedaron ${formatMoney(summary.result_cents)}` : `gastaste ${formatMoney(-summary.result_cents)} más de lo que te entró`
  const head = `${start} te entraron ${formatMoney(summary.income_cents)} y ${kept}.`
  if (previous === null) return head
  const difference = summary.expenses_cents - previous.expenses_cents
  if (difference === 0) return `${head} Gastaste lo mismo que en ${monthName(previous.month)}.`
  return `${head} Gastaste ${formatMoney(Math.abs(difference))} ${difference < 0 ? 'menos' : 'más'} que en ${monthName(previous.month)}.`
}

/** "+$1,200" or "−$300" against the month before; empty when there is nothing to compare. */
export function versus(current: number, previous: number | undefined): string {
  if (previous === undefined) return ''
  const difference = current - previous
  return difference === 0 ? 'igual' : `${difference > 0 ? '+' : '−'}${formatMoney(Math.abs(difference))}`
}

export const percentText = (value: number | null) => (value === null ? '—' : `${value} %`.replace('-', '−'))
