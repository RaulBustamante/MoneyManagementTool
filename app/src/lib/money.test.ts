import { describe, expect, it } from 'vitest'
import { formatMoney } from './money'

describe('formatMoney (TC-040, NFR-09)', () => {
  it('shows whole pesos when there are no cents', () => {
    expect(formatMoney(160000)).toBe('$1,600')
  })

  it('shows cents only when there are any', () => {
    expect(formatMoney(39250)).toBe('$392.50')
  })

  it('keeps the sign of a shortfall', () => {
    expect(formatMoney(-55000)).toBe('-$550')
  })

  it('refuses amounts that are not integer cents', () => {
    expect(() => formatMoney(10.5)).toThrow(RangeError)
  })
})
