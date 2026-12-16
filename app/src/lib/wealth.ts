/** Fase 3 · Patrimonio: the four conditions of a positive debt and the compound interest simulator. */

/** The worst case of condition 4: this many months without the asset's income (METODO.md, level 8). */
export const WORST_CASE_MONTHS = 6

export interface DebtNumbers {
  incomeCents: number
  paymentCents: number
  returnPercent: number
  costPercent: number
  bufferCents: number
}

export type Condition = 'income' | 'return' | 'coverage' | 'worst_case'

export const CONDITIONS: { key: Condition; text: string }[] = [
  { key: 'income', text: 'Compra algo que produce ingreso: una renta o un negocio que factura.' },
  { key: 'return', text: 'Lo que rinde, después de impuestos, es mayor que lo que cuesta la deuda.' },
  { key: 'coverage', text: 'Su ingreso cubre al menos 1.25 veces el pago.' },
  { key: 'worst_case', text: `Aguantas ${WORST_CASE_MONTHS} meses sin ese ingreso sin tocar tu reserva.` },
]

/** The same check the server makes before marking a debt productive (INV-04). */
export function debtConditions(numbers: DebtNumbers): Record<Condition, boolean> {
  return {
    income: numbers.incomeCents > 0,
    return: numbers.returnPercent > numbers.costPercent,
    coverage: numbers.incomeCents * 100 >= numbers.paymentCents * 125,
    worst_case: numbers.bufferCents >= numbers.paymentCents * WORST_CASE_MONTHS,
  }
}

export interface Simulation {
  finalCents: number
  contributedCents: number
  interestCents: number
  byYear: { year: number; cents: number }[]
}

/** INV-05: a starting amount plus a monthly contribution at a fixed yearly rate, compounded each month. */
export function simulate(initialCents: number, monthlyCents: number, yearlyPercent: number, years: number): Simulation {
  const rate = yearlyPercent / 100 / 12
  let balance = initialCents
  const byYear: { year: number; cents: number }[] = []
  for (let month = 1; month <= years * 12; month++) {
    balance = balance * (1 + rate) + monthlyCents
    if (month % 12 === 0) byYear.push({ year: month / 12, cents: Math.round(balance) })
  }
  const contributed = initialCents + monthlyCents * years * 12
  const finalCents = Math.round(balance)
  return { finalCents, contributedCents: contributed, interestCents: finalCents - contributed, byYear }
}

/** "+4.1 %", "−2 %" or "Sin dato". */
export function returnText(percent: number | null): string {
  if (percent === null) return 'Sin dato'
  const text = `${Math.abs(percent).toLocaleString('es-MX', { maximumFractionDigits: 1 })} %`
  return percent > 0 ? `+${text}` : percent < 0 ? `−${text}` : text
}

/** "Retiro" from "retirement": what kind of long-term account it is. */
export const LONG_TERM_NAMES: Record<string, string> = {
  investment: 'Inversión',
  retirement: 'Retiro',
  housing: 'Vivienda',
}
