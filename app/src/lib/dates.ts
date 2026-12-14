/**
 * Calendar days travel as "YYYY-MM-DD" and never become a moment in time: they are read in UTC so no
 * time zone can move them one day (D-16).
 */
export type Day = string

const WEEKDAYS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']
const MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']
const DAY_MS = 86_400_000

function read(day: Day): Date {
  return new Date(`${day}T00:00:00Z`)
}

export function addDays(day: Day, days: number): Day {
  return new Date(read(day).getTime() + days * DAY_MS).toISOString().slice(0, 10)
}

/** Whole days from one day to another; negative when the second one is before. */
export function daysBetween(from: Day, to: Day): number {
  return Math.round((read(to).getTime() - read(from).getTime()) / DAY_MS)
}

/** "jueves 17" */
export function dayName(day: Day): string {
  const date = read(day)
  return `${WEEKDAYS[date.getUTCDay()]} ${date.getUTCDate()}`
}

/** "lunes 14 de diciembre" and the year only when it is another one. */
export function longDate(day: Day, today?: Day): string {
  const date = read(day)
  const year = today !== undefined && today.slice(0, 4) !== day.slice(0, 4) ? ` de ${day.slice(0, 4)}` : ''
  return `${dayName(day)} de ${MONTHS[date.getUTCMonth()]}${year}`
}

/** "17 de diciembre" */
export function dayAndMonth(day: Day): string {
  const date = read(day)
  return `${date.getUTCDate()} de ${MONTHS[date.getUTCMonth()]}`
}

/** "Del 18 al 24 de diciembre", and both months when they are not the same. */
export function dayRange(from: Day, to: Day): string {
  return from.slice(0, 7) === to.slice(0, 7) ? `Del ${read(from).getUTCDate()} al ${dayAndMonth(to)}` : `Del ${dayAndMonth(from)} al ${dayAndMonth(to)}`
}

/** "agosto de 2027" */
export function monthAndYear(day: Day): string {
  return `${MONTHS[read(day).getUTCMonth()]} de ${day.slice(0, 4)}`
}

/** Top and bottom of the date column of a row: weekday this month, month name otherwise. */
export function dateColumn(day: Day, today: Day): { top: string; number: number } {
  const date = read(day)
  const top = day.slice(0, 7) === today.slice(0, 7) ? WEEKDAYS[date.getUTCDay()] : MONTHS[date.getUTCMonth()]
  return { top: top.slice(0, 3), number: date.getUTCDate() }
}

/** How far a due date is, in words. */
export function dueText(due: Day, today: Day): string {
  const days = daysBetween(today, due)
  if (days === 0) return 'vence hoy'
  if (days === 1) return 'vence mañana'
  if (days === -1) return 'venció ayer'
  if (days < 0) return `venció hace ${-days} días`
  return days <= 6 ? `vence el ${dayName(due)}` : `vence el ${dayAndMonth(due)}`
}

/** The calendar day, where the person is, of a moment in time sent by the server. */
export function dayOfMoment(moment: string): Day {
  const date = new Date(moment)
  const two = (part: number) => String(part).padStart(2, '0')
  return `${date.getFullYear()}-${two(date.getMonth() + 1)}-${two(date.getDate())}`
}

/** "18:30" is "6:30 p.m." */
export function hourText(hour: string): string {
  const [hours, minutes] = hour.split(':').map(Number)
  return `${hours % 12 === 0 ? 12 : hours % 12}:${String(minutes).padStart(2, '0')} ${hours < 12 ? 'a.m.' : 'p.m.'}`
}

/** How old something is: "de hoy a las 8:05 a.m.", "de ayer a las 9:40 p.m.", "del 10 de diciembre". */
export function momentText(at: number, now: number): string {
  const moment = new Date(at)
  const days = daysBetween(dayOfMoment(moment.toISOString()), dayOfMoment(new Date(now).toISOString()))
  const hour = hourText(`${moment.getHours()}:${moment.getMinutes()}`)
  if (days <= 0) return `de hoy a las ${hour}`
  return days === 1 ? `de ayer a las ${hour}` : `del ${dayAndMonth(dayOfMoment(moment.toISOString()))}`
}

export function weekdayName(isoWeekday: number): string {
  return WEEKDAYS[isoWeekday % 7]
}

/** First day on or after a date that falls on an ISO weekday (1 is Monday). */
export function nextWeekday(from: Day, isoWeekday: number): Day {
  const current = read(from).getUTCDay() || 7
  return addDays(from, (isoWeekday - current + 7) % 7)
}

export function capitalize(text: string): string {
  return text.charAt(0).toUpperCase() + text.slice(1)
}
