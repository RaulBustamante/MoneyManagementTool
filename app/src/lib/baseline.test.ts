import { describe, expect, it } from 'vitest'
import { baselineLead, baselineLines } from './baseline'
import type { Baseline } from './types'

const baseline = (data: Partial<Baseline>): Baseline => ({
  closed_weeks: 4, weeks: 2, goal_percent: -30, start: { unplanned_cents: 151_900, interest_cents: 0 }, recent: { unplanned_cents: 95_000, interest_cents: 0 }, change_percent: -37, ...data,
})

describe('baseline', () => {
  it('waits for the first two closed weeks', () => {
    expect(baselineLead(baseline({ closed_weeks: 1, start: null, recent: null, change_percent: null }))).toBe('Con tus primeras 2 semanas cerradas queda tu punto de partida. Te falta 1.')
    expect(baselineLines(baseline({ closed_weeks: 0, start: null, recent: null, change_percent: null }))).toEqual([])
  })

  it('shows where the person started before there is anything to compare', () => {
    const early = baseline({ closed_weeks: 3, recent: null, change_percent: null })
    expect(baselineLead(early)).toBe('Empezaste en $1,519 sin planear por semana. Con 4 semanas cerradas se compara contra cómo vas.')
    expect(baselineLines(early).map((line) => [line.label, line.value])).toEqual([['Sin planear al empezar', '$1,519'], ['Intereses por semana', '$0']])
  })

  it('compares the last two weeks with the first two', () => {
    expect(baselineLead(baseline({}))).toBe('Gastas 37 % menos sin planear que al empezar. La meta era 30 % menos: ya la pasaste.')
    expect(baselineLines(baseline({})).map((line) => [line.label, line.value])).toEqual([
      ['Sin planear al empezar', '$1,519'], ['Sin planear ahora', '$950'], ['Cambio', '−37 %'], ['Intereses por semana', '$0 a $0'],
    ])
  })

  it('says it plainly when it went the other way', () => {
    expect(baselineLead(baseline({ change_percent: -12 }))).toBe('Gastas 12 % menos sin planear que al empezar. La meta es 30 % menos.')
    expect(baselineLead(baseline({ change_percent: 8 }))).toBe('Gastas 8 % más sin planear que al empezar. La meta es 30 % menos.')
    expect(baselineLead(baseline({ change_percent: 0 }))).toBe('Gastas lo mismo sin planear que al empezar. La meta es 30 % menos.')
  })
})
