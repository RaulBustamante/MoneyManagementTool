import { describe, expect, it } from 'vitest'
import { allocatedText, benefitDestination, committedCents, freeAfterAllocation, isWaiting, movedToReserve, parsePercent, percentsMissing, reserveAccounts } from './allocation'
import type { Account, Allocation, AllocationRules, Free, Level } from './types'

/** The example of TC-023, as the server answers it. */
const allocation = (data: Partial<Allocation> = {}): Allocation => ({
  allocated: false, pay_cents: 785015, due_payments_cents: 60000, card_reserve_cents: 0, essential_pending_cents: 300000, leftover_cents: 0, rest_cents: 425015,
  lines: [
    { to: 'debt_extra', bp: 4000, cents: 170006 }, { to: 'reserve_transfer', bp: 2000, cents: 85003 }, { to: 'weekly_cap', bp: 2000, cents: 85003 },
    { to: 'charity', bp: 1000, cents: 42502 }, { to: 'keep_free', bp: 1000, cents: 42501 },
  ],
  ...data,
})
const free = { free_cents: 425015 } as Free
const account = (data: Partial<Account>): Account => ({ id: 1, type: 'savings', name: 'Colchón', currency: 'MXN', for_living: false, liquid: true, ...data }) as Account

describe('the pay gets its destination (TC-023, RN-14)', () => {
  it('leaves free what is for the person and for the unexpected', () => {
    expect(committedCents(allocation())).toBe(360000)
    expect(freeAfterAllocation(free, allocation(), true)).toBe(127504)
    expect(freeAfterAllocation(free, allocation(), false)).toBe(127504 + 85003) // nowhere to send the reserve yet
  })

  it('asks for it only while there is something to share out', () => {
    expect(isWaiting(allocation())).toBe(true)
    expect(isWaiting(allocation({ rest_cents: null }))).toBe(true) // a missing rate is asked for, not skipped
    expect(isWaiting(allocation({ rest_cents: 0 }))).toBe(false)
    expect(isWaiting(allocation({ allocated: true }))).toBe(false)
    expect(isWaiting(null)).toBe(false)
  })

  it('reminds to move the money in the bank too', () => {
    const rules: AllocationRules = { shares: [], reserve_account_id: 1, cap_category_id: null, is_suggested: true }
    const done = allocation({ allocated: true, lines: [{ to: 'reserve_transfer', bp: 2000, cents: 85003, account_id: 1 }] })
    expect(allocatedText(done, rules, [account({})])).toBe('Reparto listo. Hoy pasa $850.03 a Colchón en tu banco.')
    expect(movedToReserve(allocation())).toBe(0)
    expect(allocatedText(allocation({ allocated: true }), rules, [account({})])).toBe('Reparto listo.')
  })
})

describe('rules of the split', () => {
  it('reads whole percentages and says what is missing', () => {
    expect([parsePercent('40'), parsePercent(' 5 % '), parsePercent(''), parsePercent('12.5'), parsePercent('101')]).toEqual([4000, 500, 0, null, null])
    expect(percentsMissing([4000, 2000, 2000, 1000, 1000])).toBeNull()
    expect(percentsMissing([4000, 2000])).toBe('Falta repartir 40 %.')
    expect(percentsMissing([9000, 2000])).toBe('Te pasaste 10 %.')
  })

  it('keeps the reserve apart from the money for living', () => {
    expect(reserveAccounts([account({}), account({ id: 2, for_living: true }), account({ id: 3, currency: 'USD' }), account({ id: 4, type: 'investment', liquid: false })]).map((item) => item.id)).toEqual([1])
  })
})

it('sends a bonus to what the level asks for (ONB-03)', () => {
  const level = (data: Partial<Level>) => ({ current: 1, recover: null, ...data }) as Level
  expect([1, 2, 3, 4].map((current) => benefitDestination(level({ current })))).toEqual(['reserve_transfer', 'reserve_transfer', 'debt_extra', 'reserve_transfer'])
  expect(benefitDestination(level({ current: 4, recover: 3 }))).toBe('debt_extra')
  expect(benefitDestination(level({ current: 3, recover: 2 }))).toBe('reserve_transfer')
})
