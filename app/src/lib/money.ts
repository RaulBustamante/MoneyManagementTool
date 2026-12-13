const wholePesos = new Intl.NumberFormat('es-MX', {
  style: 'currency',
  currency: 'MXN',
  minimumFractionDigits: 0,
  maximumFractionDigits: 0,
})

const pesosWithCents = new Intl.NumberFormat('es-MX', {
  style: 'currency',
  currency: 'MXN',
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
})

/**
 * Amounts travel as integer cents and show as whole pesos, with cents only when there are any
 * (D-24, NFR-09): $1,600 and $392.50.
 */
export function formatMoney(cents: number, currency = 'MXN'): string {
  if (!Number.isSafeInteger(cents)) {
    throw new RangeError('Amounts are integer cents.')
  }

  const text = cents % 100 === 0 ? wholePesos.format(cents / 100) : pesosWithCents.format(cents / 100)
  return currency === 'MXN' ? text : `${text} ${currency}`
}

/**
 * What a person types ("1,250.5", "$ 55") as integer cents, without going through floats.
 * Null while it is not an amount yet.
 */
export function parseMoney(text: string): number | null {
  const clean = text.replace(/[$,\s]/g, '')
  const match = /^(-?)(\d{0,9})(?:\.(\d{0,2}))?$/.exec(clean)
  if (match === null || (match[2] === '' && (match[3] ?? '') === '')) {
    return null
  }

  const cents = Number(match[2] || '0') * 100 + Number((match[3] ?? '').padEnd(2, '0'))
  return match[1] === '-' && cents !== 0 ? -cents : cents
}

/** Cents as the text an amount input starts with. */
export function moneyInput(cents: number | null | undefined): string {
  if (cents === null || cents === undefined) return ''
  return cents % 100 === 0 ? String(cents / 100) : (cents / 100).toFixed(2)
}

/** Share of a total that already includes a 16 % tax, in cents (NEG-01). */
export function vatIncluded(totalCents: number): number {
  return Math.round((totalCents * 16) / 116)
}

export function vatOn(subtotalCents: number): number {
  return Math.round((subtotalCents * 16) / 100)
}

export function sum<T>(items: readonly T[], value: (item: T) => number): number {
  return items.reduce((total, item) => total + value(item), 0)
}
