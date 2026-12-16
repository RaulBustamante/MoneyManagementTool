import type { AccountType, BenefitType, DebtType, Recurrence } from './types'

export const ACCOUNT_TYPES: Partial<Record<AccountType, string>> = {
  debit: 'Débito',
  cash: 'Efectivo',
  savings: 'Ahorro',
  investment: 'Inversión',
  retirement: 'Retiro: Afore o PPR',
  housing: 'Vivienda: INFONAVIT',
  voucher: 'Vales',
}

export const DEBT_TYPES: Record<DebtType, string> = {
  credit_card: 'Tarjeta de crédito',
  loan: 'Préstamo',
  payroll: 'Crédito por nómina',
  savings_bank: 'Caja de ahorro',
  fintech: 'Préstamo en línea',
  vendor_plan: 'Plan con un proveedor',
  family: 'Familiar o amistad',
  other: 'Otra',
}

export const RECURRENCES: Record<Recurrence, string> = {
  weekly: 'Cada semana',
  biweekly: 'Cada dos semanas',
  monthly: 'Cada mes',
  bimonthly: 'Cada dos meses',
  quarterly: 'Cada tres meses',
  yearly: 'Cada año',
}

export const BENEFIT_TYPES: Record<BenefitType, string> = {
  aguinaldo: 'Aguinaldo',
  ptu: 'Reparto de utilidades',
  vacation_premium: 'Prima vacacional',
  savings_fund: 'Fondo de ahorro',
}

export function optionsOf<K extends string>(labels: Partial<Record<K, string>>): { value: K; label: string }[] {
  return (Object.entries(labels) as [K, string][]).map(([value, label]) => ({ value, label }))
}
