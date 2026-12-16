import { describe, expect, it } from 'vitest'
import { monthName, monthSentence, monthTitle, percentText, shiftMonth, versus } from './statements'
import type { MonthSummary } from './types'

const month = (data: Partial<MonthSummary>): MonthSummary => ({
  month: '2026-12', income_cents: 785_000, expenses_cents: 95_500, result_cents: 689_500, spent_cents: 95_500, unplanned_cents: 5_500,
  unplanned_percent: 6, savings_percent: 0, interest_cents: 0, debt_cents: 0, net_worth_cents: 2_654_500, ...data,
})

describe('statements', () => {
  it('names the months', () => {
    expect(monthTitle('2026-12')).toBe('Diciembre de 2026')
    expect(monthName('2026-11')).toBe('noviembre')
    expect(shiftMonth('2026-12', 1)).toBe('2027-01')
    expect(shiftMonth('2027-01', -1)).toBe('2026-12')
    expect(shiftMonth('2026-03', -14)).toBe('2025-01')
  })

  it('says the month in one sentence, against the one before (EST-03)', () => {
    const november = month({ month: '2026-11', expenses_cents: 170_000 })
    expect(monthSentence(month({}), november, true)).toBe('En lo que va de diciembre te entraron $7,850 y te quedaron $6,895. Gastaste $745 menos que en noviembre.')
    expect(monthSentence(november, null, false)).toBe('En noviembre te entraron $7,850 y te quedaron $6,895.')
    expect(monthSentence(month({ result_cents: -20_000, expenses_cents: 170_000 }), november, false)).toBe('En diciembre te entraron $7,850 y gastaste $200 más de lo que te entró. Gastaste lo mismo que en noviembre.')
  })

  it('compares figures and percents', () => {
    expect(versus(95_500, 170_000)).toBe('−$745')
    expect(versus(170_000, 95_500)).toBe('+$745')
    expect(versus(5, 5)).toBe('igual')
    expect(versus(5, undefined)).toBe('')
    expect(percentText(-12)).toBe('−12 %')
    expect(percentText(null)).toBe('—')
  })
})
