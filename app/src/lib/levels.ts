import { formatMoney } from './money'
import type { Indicators, Level } from './types'

/** Exit criteria as written in docs/METODO.md. */
export const LEVELS = [
  { name: 'Foto y control', exit: 'Tu Foto de hoy está completa y llevas 4 cierres de jueves seguidos sin quedar en negativo.' },
  { name: 'Colchón inicial', exit: 'Tienes un mes de gasto esencial guardado aparte, fuera de tu cuenta de gasto.' },
  { name: 'Deuda cara a cero', exit: '$0 de saldo que genere intereses caros (CAT mayor a 30 %). Las compras a meses sin intereses al corriente no cuentan.' },
  { name: 'Reserva completa', exit: 'Tienes de 3 a 6 meses de gasto esencial: 90 días de respaldo o más.' },
  { name: 'Futuro con ventaja fiscal', exit: 'Aportas cada mes a tu retiro con deducción: un PPR o tu Afore.' },
  { name: 'Tu negocio con reglas', exit: 'El negocio lleva 3 meses seguidos con utilidad y te paga un retiro de dueño sin tocar tu sueldo.' },
  { name: 'Patrimonio', exit: 'Reúnes el enganche de tu terreno o casa sin deuda cara viva.' },
  { name: 'Deuda positiva y libertad', exit: 'Toda tu deuda es productiva y tu ingreso pasivo es igual o mayor a tu gasto esencial.' },
]

/** Levels 5 to 8 have no data to be measured with until Fase 3 (NIV-01). */
export const MEASURED_LEVELS = 4

export const levelName = (number: number) => LEVELS[Math.min(number, LEVELS.length) - 1].name

export interface LevelStatus {
  /** What to do, when it is not simply to go on: something that was reached and got lost (RN-15). */
  priority: string | null
  text: string
  progress: { done: number; goal: number } | null
}

/** NIV-02: how far along the level is and what is missing for the next one, in one sentence. */
export function levelStatus(level: Level, indicators: Indicators, setupCompleted: boolean, names: ReadonlyMap<number, string>): LevelStatus {
  if (level.recover !== null) return toRecover(level, indicators)
  const next = `para pasar a ${levelName(level.current + 1)}`

  switch (level.current) {
    case 1:
      return {
        priority: null, progress: { done: level.closes, goal: level.closes_goal },
        text: !setupCompleted
          ? 'Termina tu Foto de hoy y cierra 4 semanas seguidas sin quedar en negativo.'
          : `Llevas ${level.closes} de ${level.closes_goal} cierres seguidos sin quedar en negativo.`,
      }
    case 2:
    case 4: {
      const goal = level.reserve_goal_cents
      if (goal === null) return { priority: null, progress: null, text: 'Falta saber cuánto cuesta tu semana esencial. Ponla en Plan.' }
      const missing = Math.max(goal - indicators.reserve_cents, 0)
      return {
        priority: null, progress: { done: indicators.reserve_cents, goal },
        text: `Llevas ${formatMoney(indicators.reserve_cents)} de ${formatMoney(goal)}. Te faltan ${formatMoney(missing)} ${next}.`,
      }
    }
    case 3: {
      const unknown = level.expensive.unknown.map((id) => names.get(id) ?? 'una deuda')
      return {
        priority: null, progress: null,
        text: [
          level.expensive.cents > 0 ? `Te quedan ${formatMoney(level.expensive.cents)} de deuda cara ${next}.` : 'Ya no tienes deuda cara conocida.',
          ...(unknown.length === 0 ? [] : [`Captura el CAT de ${unknown.join(' y ')} para saber si es cara.`]),
        ].join(' '),
      }
    }
    default:
      return { priority: null, progress: null, text: 'Este nivel se mide en la Fase 3.' }
  }
}

function toRecover(level: Level, indicators: Indicators): LevelStatus {
  if (level.recover === 1) {
    return { priority: 'Vuelve a cerrar en positivo', progress: null, text: 'Tu última semana terminó en negativo. Cierra la siguiente sin que te falte.' }
  }
  if (level.recover === 3) {
    return { priority: 'Liquida la deuda cara nueva', progress: null, text: `Tienes ${formatMoney(level.expensive.cents)} que generan intereses altos.` }
  }
  const goal = level.reserve_goal_cents ?? 0
  return {
    priority: 'Recupera tu colchón', progress: goal > 0 ? { done: indicators.reserve_cents, goal } : null,
    text: `Usaste parte de tu colchón. Te faltan ${formatMoney(Math.max(goal - indicators.reserve_cents, 0))} para volver a tener un mes de gasto esencial.`,
  }
}
