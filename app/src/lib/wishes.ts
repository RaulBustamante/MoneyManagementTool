import { sum } from './money'
import type { WishItem } from './types'

const HOUR_MS = 3_600_000

export const THINK_IT_OVER = 'Listo. Mañana a esta hora decides si todavía lo quieres.'

/** The 24 hours are over. A moment in time, not a calendar day, so it is compared with the clock. */
export function isReady(item: Pick<WishItem, 'decide_after'>, now: number): boolean {
  return item.decide_after === null || Date.parse(item.decide_after) <= now
}

/** How much of the pause is left, in words. */
export function pauseText(item: Pick<WishItem, 'decide_after'>, now: number): string {
  if (item.decide_after === null || isReady(item, now)) return 'Ya lo pensaste. ¿Todavía lo quieres?'
  const hours = Math.ceil((Date.parse(item.decide_after) - now) / HOUR_MS)
  return hours <= 1 ? 'Falta menos de una hora para decidir' : `Faltan ${hours} horas para decidir`
}

export const DECISIONS: Record<NonNullable<WishItem['decision']>, string> = {
  bought: 'Lo compraste',
  discarded: 'Ya no lo quisiste',
  set_aside: 'Apartaste para eso',
}

/** What did not leave the pocket because of the pause. */
export function notSpent(decided: readonly WishItem[]): number {
  return sum(decided.filter((item) => item.decision === 'discarded'), (item) => item.amount_cents)
}
