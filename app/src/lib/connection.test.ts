import { describe, expect, it } from 'vitest'
import { connectionText } from './connection'

const at = (day: number, hour: number, minute = 0) => new Date(2026, 11, day, hour, minute).getTime()
const now = at(14, 18)

describe('the line about the connection (TC-056, OFF-01)', () => {
  it('says nothing while everything is up to date', () => {
    expect(connectionText({ isOffline: false, at: now, waiting: 0 }, now)).toBeNull()
  })

  it('says from when the data is and what is waiting', () => {
    expect(connectionText({ isOffline: true, at: at(14, 8, 5), waiting: 0 }, now)).toBe('Sin conexión. Ves tus datos de hoy a las 8:05 a.m.')
    expect(connectionText({ isOffline: true, at: at(13, 21, 40), waiting: 1 }, now)).toContain('de ayer a las 9:40 p.m.')
    expect(connectionText({ isOffline: true, at: at(10, 9), waiting: 2 }, now)).toBe('Sin conexión. Ves tus datos del 10 de diciembre. 2 gastos se envían solos al volver la red.')
    expect(connectionText({ isOffline: true, at: null, waiting: 1 }, now)).toBe('Sin conexión. 1 gasto se envía solo al volver la red.')
  })

  it('says that it is sending them when the network is back', () => {
    expect(connectionText({ isOffline: false, at: now, waiting: 2 }, now)).toBe('Enviando 2 gastos…')
  })
})
