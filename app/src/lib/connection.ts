import { momentText } from './dates'

/** One line about the connection, only when there is something to say (design-brief: discreet, never blocking). */
export function connectionText(connection: { isOffline: boolean; at: number | null; waiting: number }, now: number): string | null {
  const { isOffline, at, waiting } = connection
  if (!isOffline) return waiting === 0 ? null : `Enviando ${waiting === 1 ? '1 gasto' : `${waiting} gastos`}…`

  const moment = at === null ? '' : momentText(at, now)
  const from = moment === '' ? '' : ` Ves tus datos ${moment}${moment.endsWith('.') ? '' : '.'}` // "8:05 a.m." already ends in a period
  const queue = waiting === 0 ? '' : waiting === 1 ? ' 1 gasto se envía solo al volver la red.' : ` ${waiting} gastos se envían solos al volver la red.`
  return `Sin conexión.${from}${queue}`
}
