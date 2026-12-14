import { describe, expect, it } from 'vitest'
import { hourText } from './dates'
import { bytesOf, reminderHours, supportOf } from './notices'

describe('notices (AVI-01, AVI-03)', () => {
  it('asks to install the app only on an iPhone that has not done it', () => {
    expect(supportOf({ hasPush: true, isApplePhone: true, isInstalled: true })).toBe('ready')
    expect(supportOf({ hasPush: false, isApplePhone: true, isInstalled: false })).toBe('install')
    expect(supportOf({ hasPush: false, isApplePhone: true, isInstalled: true })).toBe('unsupported') // before iOS 16.4
    expect(supportOf({ hasPush: false, isApplePhone: false, isInstalled: false })).toBe('unsupported')
  })

  it('reads the key of the server as bytes', () => {
    expect([...bytesOf('-_8A')]).toEqual([251, 255, 0])
    expect([...bytesOf('-_8')]).toEqual([251, 255]) // without its padding
  })

  it('offers the hours in which notices are allowed', () => {
    expect(hourText('18:00')).toBe('6:00 p.m.')
    expect(hourText('09:30')).toBe('9:30 a.m.')
    expect(hourText('12:00')).toBe('12:00 p.m.')
    expect(reminderHours('18:00')).toHaveLength(25)
    expect(reminderHours('18:00').at(-1)).toBe('21:00')
    expect(reminderHours('18:10')).toContain('18:10')
  })
})
