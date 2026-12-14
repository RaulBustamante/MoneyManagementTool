import { formatMoney, parseMoney } from './money'
import type { Account, Category, ParetoItem, WeekFigures, WeekItem, WeekQuestions, WeekReview } from './types'

export interface BankRow {
  account: Account
  /** What the bank says, or null while it is not an amount yet. */
  cents: number | null
  /** Bank minus app: negative when the bank has less. */
  difference: number
}

/** The balances to confirm before a week is closed (CIE-04): the same accounts the server asks for. */
export function bankRows(accounts: readonly Account[], typed: Readonly<Record<number, string>>): BankRow[] {
  return accounts.filter((account) => account.for_living || account.liquid).map((account) => {
    const text = typed[account.id]
    const cents = text === undefined ? account.balance_cents : parseMoney(text)
    return { account, cents, difference: cents === null ? 0 : cents - account.balance_cents }
  })
}

/** What was corrected in weeks already closed, in words; null when nothing was (TC-027). */
export function lateChanges(late: WeekFigures): string | null {
  const parts = [
    change(late.spent_cents, 'gastado'),
    change(late.unplanned_cents, 'sin planear'),
    change(late.debt_paid_cents, 'abonado a deuda'),
  ].filter((part) => part !== null)
  return parts.length === 0 ? null : parts.join(', ')
}

export interface Answer {
  question: string
  ok: boolean | null
  detail: string
}

/** The three questions of the close with what the movements of the week say (CIE-01). */
export function answers({ paid, caps, debt }: WeekQuestions): Answer[] {
  return [
    {
      question: '¿Pagaste todo lo que vencía?', ok: paid.ok,
      detail: !paid.ok ? `${paid.items.length === 1 ? 'Falta' : 'Faltan'} ${withAmounts(paid.items)}.`
        : paid.due === 0 ? 'No vencía nada.' : paid.due === 1 ? 'El pago de la semana está cubierto.' : `Los ${paid.due} pagos de la semana están cubiertos.`,
    },
    {
      question: '¿Respetaste tus topes?', ok: caps.ok,
      detail: caps.ok === null ? 'Todavía no tienes topes. Se ponen en Plan.' : caps.ok ? 'Ninguna categoría se pasó.' : `Te pasaste en ${withAmounts(caps.items)}.`,
    },
    {
      question: '¿Cero deuda cara nueva?', ok: debt.ok,
      detail: debt.ok ? 'No se sumó nada con intereses altos.' : `Se sumó ${withAmounts(debt.items)}, con intereses altos.`,
    },
  ]
}

const IDEAS = ['Llevar comida dos días', 'Esperar un día antes de comprar algo sin planear'] as const
const MAX_IDEAS = 3

/** Starting points for the one thing to change: first what this week left pending. */
export function adjustmentIdeas({ questions, pareto }: Pick<WeekReview, 'questions' | 'pareto'>, categories: readonly Pick<Category, 'id' | 'weekly_cap_cents'>[]): string[] {
  const top = pareto[0]
  const hasCap = categories.some((category) => category.id === top?.id && category.weekly_cap_cents !== null)
  return [
    ...(top === undefined || top.percent < HALF || hasCap ? [] : [`Ponerle tope a ${top.name ?? 'lo que más se fue'}`]),
    ...questions.caps.items.map((item) => `Quedarme dentro de mi tope de ${item.name ?? 'la semana'}`),
    ...questions.paid.items.map((item) => `Ponerme al corriente con ${item.name ?? 'lo que venció'}`),
    ...IDEAS,
  ].slice(0, MAX_IDEAS)
}

const HALF = 50

/** One sentence that says whether there is a single culprit. */
export function paretoHeadline(items: readonly ParetoItem[]): string {
  const [first, second] = items
  if (second === undefined) return `Todo se fue en ${first.name ?? 'una categoría'}.`
  if (first.percent >= HALF) return `${first.percent} % se fue en un solo lugar: ${first.name ?? 'una categoría'}.`
  return `Entre ${first.name ?? 'una categoría'} y ${second.name ?? 'otra'} se fue el ${first.percent + second.percent} %.`
}

const MAX_NAMES = 3

/** "Internet ($650), Luz ($420) y 2 más" */
function withAmounts(items: readonly WeekItem[]): string {
  const parts = items.slice(0, MAX_NAMES).map((item) => `${item.name ?? 'algo sin nombre'} (${formatMoney(item.cents, item.currency)})`)
  if (items.length > MAX_NAMES) parts.push(`${items.length - MAX_NAMES} más`)
  return parts.length === 1 ? parts[0] : `${parts.slice(0, -1).join(', ')} y ${parts[parts.length - 1]}`
}

function change(cents: number, what: string): string | null {
  return cents === 0 ? null : `${formatMoney(Math.abs(cents))} ${cents < 0 ? 'menos' : 'más'} ${what}`
}
