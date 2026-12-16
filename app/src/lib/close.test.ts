import { describe, expect, it } from 'vitest'
import { adjustmentIdeas, answers, bankRows, lateChanges, paretoHeadline } from './close'
import type { Account, ParetoItem, WeekItem, WeekQuestions } from './types'

const account = (data: Partial<Account>): Account => ({
  id: 1, type: 'debit', name: 'Banco Norte', institution: null, currency: 'MXN', for_living: true, liquid: true, deductible: false,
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

const item = (name: string, cents: number): WeekItem => ({ id: cents, name, cents, currency: 'MXN' })
const share = (name: string, percent: number): ParetoItem => ({ id: percent, name, cents: percent * 100, count: 1, percent })
const questions = (data: Partial<WeekQuestions> = {}): WeekQuestions => ({
  paid: { ok: true, due: 0, items: [] }, caps: { ok: null, items: [] }, debt: { ok: true, items: [] }, ...data,
})

describe('the three questions (TC-060, CIE-01)', () => {
  it('answers a quiet week without making up problems', () => {
    expect(answers(questions()).map((answer) => [answer.ok, answer.detail])).toEqual([
      [true, 'No vencía nada.'], [null, 'Todavía no tienes topes. Se ponen en Plan.'], [true, 'No se sumó nada con intereses altos.'],
    ])
  })

  it('says what is missing and how much', () => {
    const [paid, caps, debt] = answers(questions({
      paid: { ok: false, due: 5, items: [item('Internet', 65000), item('Luz', 42000)] },
      caps: { ok: false, items: [item('Comida fuera', 12000)] },
      debt: { ok: false, items: [item('Tarjeta Oro', 500000)] },
    }))
    expect(paid).toMatchObject({ ok: false, detail: 'Faltan Internet ($650) y Luz ($420).' })
    expect(caps).toMatchObject({ ok: false, detail: 'Te pasaste en Comida fuera ($120).' })
    expect(debt).toMatchObject({ ok: false, detail: 'Se sumó Tarjeta Oro ($5,000), con intereses altos.' })
  })

  it('does not list every payment of a bad week', () => {
    const items = ['A', 'B', 'C', 'D', 'E'].map((name, index) => item(name, (index + 1) * 100))
    expect(answers(questions({ paid: { ok: false, due: 5, items } }))[0].detail).toBe('Faltan A ($1), B ($2), C ($3) y 2 más.')
  })

  it('suggests first what the week left pending', () => {
    expect(adjustmentIdeas({ pareto: [], questions: questions({ caps: { ok: false, items: [item('Comida fuera', 12000)] } }) }, [])[0]).toBe('Quedarme dentro de mi tope de Comida fuera')
    expect(adjustmentIdeas({ pareto: [], questions: questions() }, [])).toHaveLength(2)
    const coffee = { pareto: [share('Café', 72)], questions: questions() }
    expect(adjustmentIdeas(coffee, [{ id: 72, weekly_cap_cents: null }])[0]).toBe('Ponerle tope a Café')
    expect(adjustmentIdeas(coffee, [{ id: 72, weekly_cap_cents: 20000 }])).not.toContain('Ponerle tope a Café')
  })
})

describe('where the unplanned money went (TC-025, CIE-03)', () => {
  it('says whether there is a single culprit', () => {
    expect(paretoHeadline([share('Comida fuera', 72), share('Casa', 17)])).toBe('72 % se fue en un solo lugar: Comida fuera.')
    expect(paretoHeadline([share('Café', 40), share('Casa', 35), share('Otro', 25)])).toBe('Entre Café y Casa se fue el 75 %.')
    expect(paretoHeadline([share('Café', 100)])).toBe('Todo se fue en Café.')
  })
})

describe('changes to weeks already closed (TC-027)', () => {
  it('says what changed and nothing else', () => {
    expect(lateChanges({ spent_cents: 0, unplanned_cents: 0, debt_paid_cents: 0 })).toBeNull()
    expect(lateChanges({ spent_cents: -30000, unplanned_cents: -20000, debt_paid_cents: 0 })).toBe('$300 menos gastado, $200 menos sin planear')
    expect(lateChanges({ spent_cents: 0, unplanned_cents: 0, debt_paid_cents: 50050 })).toBe('$500.50 más abonado a deuda')
  })
})
