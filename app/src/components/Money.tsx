import { formatMoney } from '../lib/money'

type Tone = 'libre' | 'comprometido' | 'faltante' | 'muted'

/** An amount with the one meaning its color can have (DESIGN.md). */
export function Money({ cents, currency, tone, sign }: { cents: number; currency?: string; tone?: Tone; sign?: '+' | '−' }) {
  return <span className={tone === undefined ? 'num' : `num is-${tone}`}>{sign}{formatMoney(cents, currency)}</span>
}
