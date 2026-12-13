import { describe, expect, it } from 'vitest'
import { bankRows, lateChanges } from './close'
import type { Account } from './types'

const account = (data: Partial<Account>): Account => ({
  id: 1, type: 'debit', name: 'Banco Norte', institution: null, currency: 'MXN', for_living: true, liquid: true,
  balance_cents: 217500, balance_mxn_cents: 217500, updated_on: null, stale: false, ...data,
})

describe('balances to confirm before closing a week (TC-026, CIE-04)', () => {
  it('agrees with the app until another amount is typed', () => {
    expect(bankRows([account({})], {})).toMatchObject([{ cents: 217500, difference: 0 }])
    expect(bankRows([account({})], { 1: '2,140' })).toMatchObject([{ cents: 214000, difference: -3500 }])
  })

  it('does not take half an amount as a difference', () => {
    expect(bankRows([account({})], { 1: '' })).toMatchObject([{ cents: null, difference: 0 }])
  })

  it('asks for the money to live on and the reserve, never for debts', () => {
    const rows = bankRows([
      account({}),
      account({ id: 2, type: 'savings', for_living: false }),
      account({ id: 3, type: 'investment', for_living: false, liquid: false }),
      account({ id: 4, type: 'credit_card', for_living: false, liquid: false }),
    ], {})
    expect(rows.map((row) => row.account.id)).toEqual([1, 2])
  })
})

describe('changes to weeks already closed (TC-027)', () => {
  it('says what changed and nothing else', () => {
    expect(lateChanges({ spent_cents: 0, unplanned_cents: 0, debt_paid_cents: 0 })).toBeNull()
    expect(lateChanges({ spent_cents: -30000, unplanned_cents: -20000, debt_paid_cents: 0 })).toBe('$300 menos gastado, $200 menos sin planear')
    expect(lateChanges({ spent_cents: 0, unplanned_cents: 0, debt_paid_cents: 50050 })).toBe('$500.50 más abonado a deuda')
  })
})
