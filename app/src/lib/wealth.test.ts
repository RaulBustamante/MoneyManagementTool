import { describe, expect, it } from 'vitest'
import { debtConditions, returnText, simulate } from './wealth'

describe('the four conditions of a positive debt (INV-04)', () => {
  const numbers = { incomeCents: 125000, paymentCents: 100000, returnPercent: 12, costPercent: 10, bufferCents: 600000 }

  it('passes when the asset pays for the debt with margin and survives the worst case', () => {
    expect(debtConditions(numbers)).toEqual({ income: true, return: true, coverage: true, worst_case: true })
  })

  it('fails each condition on its own', () => {
    expect(debtConditions({ ...numbers, incomeCents: 0 })).toMatchObject({ income: false, coverage: false })
    expect(debtConditions({ ...numbers, returnPercent: 10 }).return).toBe(false)
    expect(debtConditions({ ...numbers, incomeCents: 124999 }).coverage).toBe(false)
    expect(debtConditions({ ...numbers, bufferCents: 599999 }).worst_case).toBe(false)
  })
})

describe('the compound interest simulator (INV-05)', () => {
  it('compounds each month and keeps what was put in apart', () => {
    const result = simulate(1000000, 0, 12, 1)
    expect(result.finalCents).toBe(1126825) // 1 % a month for 12 months
    expect(result).toMatchObject({ contributedCents: 1000000, interestCents: 126825, byYear: [{ year: 1, cents: 1126825 }] })
  })

  it('adds the monthly contribution and gives a point for each year', () => {
    const result = simulate(0, 100000, 0, 2)
    expect(result).toMatchObject({ finalCents: 2400000, contributedCents: 2400000, interestCents: 0 })
    expect(result.byYear.map((point) => point.cents)).toEqual([1200000, 2400000])
  })
})

describe('returns as people read them', () => {
  it('signs and rounds them', () => {
    expect(returnText(4.1)).toBe('+4.1 %')
    expect(returnText(-2)).toBe('−2 %')
    expect(returnText(0)).toBe('0 %')
    expect(returnText(null)).toBe('Sin dato')
  })
})
