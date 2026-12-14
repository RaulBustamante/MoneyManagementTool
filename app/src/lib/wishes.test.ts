import { describe, expect, it } from 'vitest'
import type { WishItem } from './types'
import { isReady, notSpent, pauseText } from './wishes'

const wish = (data: Partial<WishItem> = {}): WishItem => ({
  id: 1, description: 'Tenis', amount_cents: 120000, currency: 'MXN', category_id: null, decide_after: '2026-12-15T18:00:00+00:00', decision: null, decided_at: null, ...data,
})
const at = (moment: string) => Date.parse(moment)

describe('24 hours before buying (TC-062, ALC-02)', () => {
  it('says how much is left to think', () => {
    expect(pauseText(wish(), at('2026-12-14T18:00:00Z'))).toBe('Faltan 24 horas para decidir')
    expect(pauseText(wish(), at('2026-12-15T15:10:00Z'))).toBe('Faltan 3 horas para decidir')
    expect(pauseText(wish(), at('2026-12-15T17:30:00Z'))).toBe('Falta menos de una hora para decidir')
  })

  it('asks again once the pause is over', () => {
    expect(isReady(wish(), at('2026-12-15T17:59:59Z'))).toBe(false)
    expect(isReady(wish(), at('2026-12-15T18:00:00Z'))).toBe(true)
    expect(pauseText(wish(), at('2026-12-16T09:00:00Z'))).toBe('Ya lo pensaste. ¿Todavía lo quieres?')
  })

  it('adds up only what was discarded', () => {
    expect(notSpent([wish({ decision: 'discarded' }), wish({ decision: 'bought' }), wish({ decision: 'set_aside' }), wish({ decision: 'discarded', amount_cents: 5000 })])).toBe(125000)
  })
})
