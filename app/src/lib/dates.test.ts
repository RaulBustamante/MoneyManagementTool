import { describe, expect, it } from 'vitest'
import { addDays, dateColumn, dayName, dayRange, daysBetween, dueText, longDate, monthAndYear, nextWeekday, weekdayName } from './dates'

const today = '2026-12-14'

describe('dates (TC-040, NFR-09)', () => {
  it('names days as people do', () => {
    expect(dayName('2026-12-17')).toBe('jueves 17')
    expect(longDate(today)).toBe('lunes 14 de diciembre')
    expect(longDate('2027-01-15', today)).toBe('viernes 15 de enero de 2027')
    expect(monthAndYear('2027-08-03')).toBe('agosto de 2027')
    expect(dayRange('2026-12-18', '2026-12-24')).toBe('Del 18 al 24 de diciembre')
    expect(dayRange('2026-12-29', '2027-01-04')).toBe('Del 29 de diciembre al 4 de enero')
    expect(weekdayName(4)).toBe('jueves')
    expect(weekdayName(7)).toBe('domingo')
  })

  it('counts calendar days across months and years', () => {
    expect(addDays('2026-12-31', 1)).toBe('2027-01-01')
    expect(daysBetween('2026-12-14', '2027-01-01')).toBe(18)
  })

  it('says how far a due date is', () => {
    expect(dueText('2026-12-13', today)).toBe('venció ayer')
    expect(dueText('2026-12-10', today)).toBe('venció hace 4 días')
    expect(dueText('2026-12-14', today)).toBe('vence hoy')
    expect(dueText('2026-12-15', today)).toBe('vence mañana')
    expect(dueText('2026-12-17', today)).toBe('vence el jueves 17')
    expect(dueText('2027-01-31', today)).toBe('vence el 31 de enero')
  })

  it('shows the month when it is not this one', () => {
    expect(dateColumn('2026-12-17', today)).toEqual({ top: 'jue', number: 17 })
    expect(dateColumn('2027-01-31', today)).toEqual({ top: 'ene', number: 31 })
  })

  it('finds the next payday', () => {
    expect(nextWeekday(today, 4)).toBe('2026-12-17')
    expect(nextWeekday('2026-12-17', 4)).toBe('2026-12-17')
    expect(nextWeekday('2026-12-18', 4)).toBe('2026-12-24')
    expect(nextWeekday(today, 7)).toBe('2026-12-20')
  })
})
