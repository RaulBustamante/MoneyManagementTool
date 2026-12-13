import { describe, expect, it } from 'vitest'
import { formatMoney, moneyInput, parseMoney, vatIncluded, vatOn } from './money'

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

  it('names a currency that is not the peso', () => {
    expect(formatMoney(2000, 'USD')).toBe('$20 USD')
  })

  it('refuses amounts that are not integer cents', () => {
    expect(() => formatMoney(10.5)).toThrow(RangeError)
  })
})

describe('parseMoney', () => {
  it.each([
    ['55', 5500],
    ['1,250.5', 125050],
    ['$ 392.50', 39250],
    ['.5', 50],
    ['19.99', 1999],
    ['0', 0],
    ['-35', -3500],
  ])('reads %s as %d cents', (text, cents) => {
    expect(parseMoney(text)).toBe(cents)
  })

  it.each(['', '.', 'abc', '1.234', '--5', '12a'])('does not accept "%s"', (text) => {
    expect(parseMoney(text)).toBeNull()
  })

  it('goes back and forth', () => {
    expect(parseMoney(moneyInput(39250))).toBe(39250)
    expect(moneyInput(null)).toBe('')
  })
})

describe('VAT helpers (NEG-01)', () => {
  it('adds and takes out 16 %', () => {
    expect(vatOn(600000)).toBe(96000)
    expect(vatIncluded(696000)).toBe(96000)
  })
})
