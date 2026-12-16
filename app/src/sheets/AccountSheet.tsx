import { useState } from 'react'
import { AmountField, Form, SelectRow, Submit, TextRow, ToggleRow } from '../components/form'
import { Remove } from '../components/Remove'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { ACCOUNT_TYPES, optionsOf } from '../lib/labels'
import { formatMoney, parseMoney } from '../lib/money'
import type { Account, AccountType } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useAction } from '../state/useAction'

const FOR_LIVING: AccountType[] = ['debit', 'cash', 'voucher']

/** INV-01, INV-02: worth something, but never money to live on nor part of the reserve. */
const LONG_TERM: AccountType[] = ['investment', 'retirement', 'housing']

/** CTA-01, CTA-02: only what is for living counts in the free amount. */
export function AccountSheet({ account, reserve = false, longTerm = false }: { account?: Account; reserve?: boolean; longTerm?: boolean }) {
  return <Sheet title={account?.name ?? (reserve ? 'La cuenta de tu colchón' : 'Agregar una cuenta')}>{account === undefined ? <NewAccount reserve={reserve} longTerm={longTerm} /> : <EditAccount account={account} />}</Sheet>
}

function NewAccount({ reserve, longTerm }: { reserve: boolean; longTerm: boolean }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const isPersonal = overview.ledger.type === 'personal'
  const [amount, setAmount] = useState('')
  const [type, setType] = useState<AccountType>(reserve ? 'savings' : longTerm ? 'retirement' : 'debit')
  const [name, setName] = useState(reserve ? 'Colchón' : '')
  const [currency, setCurrency] = useState('MXN')
  const [chosenLiving, setChosenLiving] = useState<boolean | null>(null)
  const [chosenLiquid, setChosenLiquid] = useState<boolean | null>(null)
  const [deductible, setDeductible] = useState(false)
  const isLongTerm = LONG_TERM.includes(type)
  const isForLiving = !isLongTerm && (chosenLiving ?? FOR_LIVING.includes(type))
  const isLiquid = !isLongTerm && (chosenLiquid ?? true)
  const cents = parseMoney(amount)
  const fallback = type === 'cash' ? 'Efectivo' : ''

  return (
    <Form onSubmit={() => void run((key) => api('POST', `${url}/accounts`, {
      type, name: name.trim() || fallback, currency, balance_cents: cents, for_living: isPersonal && isForLiving, liquid: isLiquid, deductible: type === 'retirement' && deductible,
    }, key))}
    >
      <AmountField value={amount} onChange={setAmount} label="Cuánto tiene hoy" currency={currency} />
      <div>
        <SelectRow<AccountType> label="Tipo" value={type} options={optionsOf<AccountType>(ACCOUNT_TYPES)} onChange={setType} />
        <TextRow label="Nombre" value={name} onChange={setName} placeholder={type === 'cash' ? 'Efectivo' : type === 'retirement' ? 'Afore' : type === 'housing' ? 'Subcuenta de vivienda' : 'Banco Norte'} />
        <SelectRow label="Moneda" value={currency} options={[{ value: 'MXN', label: 'Pesos' }, { value: 'USD', label: 'Dólares' }]} onChange={setCurrency} />
        {isPersonal && !isLongTerm && <ToggleRow label="Es para vivir" hint="Cuenta en tu libre" checked={isForLiving} onChange={setChosenLiving} />}
        {isPersonal && !isLongTerm && !isForLiving && <ToggleRow label="La puedo usar el mismo día" hint="Cuenta como reserva" checked={isLiquid} onChange={setChosenLiquid} />}
        {type === 'retirement' && <ToggleRow label="Es deducible" hint="PPR o aportaciones a tu Afore que se quedan hasta los 65" checked={deductible} onChange={setDeductible} />}
      </div>
      <Submit busy={busy} error={error} disabled={cents === null || (name.trim() === '' && fallback === '')}>Agregar cuenta</Submit>
    </Form>
  )
}

function EditAccount({ account }: { account: Account }) {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const { run, busy, error } = useAction()
  const isPersonal = overview.ledger.type === 'personal'
  const [name, setName] = useState(account.name)
  const [isForLiving, setForLiving] = useState(account.for_living)
  const [isLiquid, setLiquid] = useState(account.liquid)
  const [deductible, setDeductible] = useState(account.deductible)
  const isLongTerm = LONG_TERM.includes(account.type)
  const flags = isLongTerm ? (account.type === 'retirement' ? { deductible } : {}) : isPersonal ? { for_living: isForLiving, liquid: isLiquid } : {}

  return (
    <Form onSubmit={() => void run(() => api('PATCH', `${url}/accounts/${account.id}`, { name: name.trim(), ...flags }))}>
      <p className="sheet-figure num">{formatMoney(account.balance_cents, account.currency)}</p>
      {isLongTerm && account.currency === 'MXN'
        ? <button className="btn btn-secondary btn-block" type="button" onClick={() => open({ kind: 'valuation', investment: { id: account.id, name: account.name, value_cents: account.balance_cents } })}>Actualizar su valor</button>
        : <button className="btn btn-secondary btn-block" type="button" onClick={() => open({ kind: 'reconcile', account })}>Confirmar o ajustar el saldo</button>}
      <div>
        <TextRow label="Nombre" value={name} onChange={setName} />
        {isPersonal && !isLongTerm && <ToggleRow label="Es para vivir" hint="Cuenta en tu libre" checked={isForLiving} onChange={setForLiving} />}
        {isPersonal && !isLongTerm && !isForLiving && <ToggleRow label="La puedo usar el mismo día" hint="Cuenta como reserva" checked={isLiquid} onChange={setLiquid} />}
        {account.type === 'retirement' && <ToggleRow label="Es deducible" hint="PPR o aportaciones a tu Afore que se quedan hasta los 65" checked={deductible} onChange={setDeductible} />}
      </div>
      <Submit busy={busy} error={error} disabled={name.trim() === ''}>Guardar</Submit>
      <Remove label="Archivar cuenta" confirm="Sí, archivarla" busy={busy} onConfirm={() => void run(() => api('PATCH', `${url}/accounts/${account.id}`, { archived: true }), () => 'Cuenta archivada. Su historial se conserva.')} />
    </Form>
  )
}
