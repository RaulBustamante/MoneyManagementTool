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
export function formatMoney(cents: number): string {
  if (!Number.isSafeInteger(cents)) {
    throw new RangeError('Amounts are integer cents.')
  }

  return cents % 100 === 0 ? wholePesos.format(cents / 100) : pesosWithCents.format(cents / 100)
}
