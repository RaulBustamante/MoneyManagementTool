import { formatMoney } from './money'
import type { Baseline } from './types'

export interface BaselineLine {
  label: string
  value: string
  detail: string
}

const signed = (percent: number) => `${percent > 0 ? '+' : percent < 0 ? '−' : ''}${Math.abs(percent)} %`

/** 4.3: what is said above the figures, from no closed week at all to the full comparison. */
export function baselineLead(baseline: Baseline): string {
  const { closed_weeks: closed, weeks, start, recent, change_percent: change, goal_percent: goal } = baseline
  if (start === null) {
    const missing = weeks - closed
    return `Con tus primeras ${weeks} semanas cerradas queda tu punto de partida. ${missing === 1 ? 'Te falta 1' : `Te faltan ${missing}`}.`
  }
  if (recent === null || change === null) {
    return `Empezaste en ${formatMoney(start.unplanned_cents)} sin planear por semana. Con ${weeks * 2} semanas cerradas se compara contra cómo vas.`
  }
  if (change <= goal) return `Gastas ${Math.abs(change)} % menos sin planear que al empezar. La meta era ${Math.abs(goal)} % menos: ya la pasaste.`
  if (change < 0) return `Gastas ${Math.abs(change)} % menos sin planear que al empezar. La meta es ${Math.abs(goal)} % menos.`

  return `Gastas ${change === 0 ? 'lo mismo' : `${change} % más`} sin planear que al empezar. La meta es ${Math.abs(goal)} % menos.`
}

export function baselineLines(baseline: Baseline): BaselineLine[] {
  const { weeks, start, recent, change_percent: change, goal_percent: goal } = baseline
  if (start === null) return []
  const lines: BaselineLine[] = [{ label: 'Sin planear al empezar', value: formatMoney(start.unplanned_cents), detail: `Por semana, en tus primeras ${weeks} semanas cerradas` }]
  if (recent !== null) {
    lines.push({ label: 'Sin planear ahora', value: formatMoney(recent.unplanned_cents), detail: `Por semana, en tus últimas ${weeks} semanas cerradas` })
  }
  if (change !== null) lines.push({ label: 'Cambio', value: signed(change), detail: `La meta es ${signed(goal)}` })
  lines.push({
    label: 'Intereses por semana',
    value: recent === null ? formatMoney(start.interest_cents) : `${formatMoney(start.interest_cents)} a ${formatMoney(recent.interest_cents)}`,
    detail: recent === null ? 'Al empezar' : 'Al empezar y ahora',
  })

  return lines
}
