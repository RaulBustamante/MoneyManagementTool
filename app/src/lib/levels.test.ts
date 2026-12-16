import { describe, expect, it } from 'vitest'
import { levelStatus } from './levels'
import type { Indicators, Level } from './types'

const indicators: Indicators = {
  backup_days: 23, reserve_cents: 950000, essential_daily_cents: 39863, essential_is_estimate: false, interest_cents: 0, unplanned_percent: null, savings_percent: null,
}
const level = (data: Partial<Level>): Level => ({
  current: 1, reached_on: null, closes: 0, closes_goal: 4, reserve_goal_cents: null, expensive: { cents: 0, items: [], unknown: [] }, recover: null, top: false, future: null, ...data,
})
const names = new Map([[7, 'Préstamo en línea']])
const status = (data: Partial<Level>, setupCompleted = true) => levelStatus(level(data), indicators, setupCompleted, names)

describe('what is missing for the next level (NIV-02)', () => {
  it('counts closes in the first one', () => {
    expect(status({ closes: 2 })).toMatchObject({ progress: { done: 2, goal: 4 }, text: 'Llevas 2 de 4 cierres seguidos sin quedar en negativo.' })
    expect(status({}, false).text).toContain('Termina tu Foto de hoy')
  })

  it('says how much the reserve needs', () => {
    expect(status({ current: 2, reserve_goal_cents: 1200000 })).toMatchObject({
      progress: { done: 950000, goal: 1200000 }, text: 'Llevas $9,500 de $12,000. Te faltan $2,500 para pasar a Deuda cara a cero.',
    })
    expect(status({ current: 2 }).text).toContain('Falta saber cuánto cuesta tu semana esencial')
  })

  it('asks for the cost of a debt it cannot judge', () => {
    expect(status({ current: 3, expensive: { cents: 420000, items: [], unknown: [7] } }).text)
      .toBe('Te quedan $4,200 de deuda cara para pasar a Reserva completa. Captura el CAT de Préstamo en línea para saber si es cara.')
  })

  it('measures the last four from the data (Fase 3)', () => {
    const future = { retirement_months: 2, business_months: 1, goal: { name: 'el terreno', saved_cents: 4000000, target_cents: 10000000 }, crossing_percent: 40, unproductive: 1 }
    expect(status({ current: 5, future })).toMatchObject({ progress: { done: 2, goal: 3 }, text: 'Llevas 2 de 3 meses seguidos aportando a tu retiro con deducción (un PPR o tu Afore) para pasar a Tu negocio con reglas.' })
    expect(status({ current: 6, future }).progress).toEqual({ done: 1, goal: 3 })
    expect(status({ current: 7, future })).toMatchObject({ progress: { done: 4000000, goal: 10000000 }, text: 'Llevas $40,000 de $100,000 para el terreno.' })
    expect(status({ current: 8, future }).text).toBe('Tu ingreso pasivo cubre 40 % de tu gasto esencial. Una deuda todavía no pasa las cuatro condiciones de deuda positiva.')
    expect(status({ current: 8, top: true, future }).text).toContain('Llegaste')
  })
})

describe('a level that was reached and got lost (TC-054, RN-15)', () => {
  it('puts getting it back first', () => {
    expect(status({ current: 3, recover: 2, reserve_goal_cents: 1200000 })).toMatchObject({ priority: 'Recupera tu colchón', progress: { done: 950000, goal: 1200000 } })
    expect(status({ current: 4, recover: 3, expensive: { cents: 50000, items: [], unknown: [] } }).text).toBe('Tienes $500 que generan intereses altos.')
    expect(status({ current: 2, recover: 1 }).priority).toBe('Vuelve a cerrar en positivo')
  })
})
