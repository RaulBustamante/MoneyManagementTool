import { useState } from 'react'
import { AmountField, Chips, DateRow, Form, MoneyRow, More, Segmented, SelectRow, Submit, TextRow } from '../components/form'
import { StatementLine } from '../components/Figures'
import { Money } from '../components/Money'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { addDays } from '../lib/dates'
import { formatMoney, moneyInput, parseMoney, vatIncluded, vatOn } from '../lib/money'
import { expenseCategories, moneyAccounts } from '../lib/rules'
import type { Commitment } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useAction } from '../state/useAction'

type Mode = 'sale' | 'expense'

/** NEG-01: VAT is split on the way in and on the way out, so it never looks like income or profit. */
export function BusinessRecordSheet({ mode: initial, payment }: { mode: Mode; payment?: Commitment }) {
  const { overview } = useOverview()
  const { open } = useUi()
  const [mode, setMode] = useState<Mode>(initial)
  const hasAccount = moneyAccounts(overview).length > 0

  return (
    <Sheet title={payment === undefined ? 'Registrar en mi negocio' : `Pagar ${payment.name ?? ''}`}>
      {payment === undefined && <Segmented<Mode> label="Qué vas a registrar" value={mode} onChange={setMode} options={[{ value: 'sale', label: 'Cobro' }, { value: 'expense', label: 'Gasto' }]} />}
      {!hasAccount && <div className="stack"><p className="empty">Primero agrega la cuenta del negocio.</p><button className="btn btn-primary btn-block" type="button" onClick={() => open({ kind: 'account' })}>Agregar la cuenta</button></div>}
      {hasAccount && (mode === 'sale' ? <SaleForm /> : <ExpenseForm payment={payment} />)}
    </Sheet>
  )
}

function SaleForm() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const accounts = moneyAccounts(overview)
  const [amount, setAmount] = useState('')
  const [typedVat, setTypedVat] = useState<string | null>(null)
  const [vatWithheld, setVatWithheld] = useState('')
  const [taxWithheld, setTaxWithheld] = useState('')
  const [accountId, setAccountId] = useState<number | null>(accounts[0]?.id ?? null)
  const [date, setDate] = useState(overview.today)
  const [note, setNote] = useState('')
  const subtotal = parseMoney(amount) ?? 0
  const vat = typedVat === null ? vatOn(subtotal) : parseMoney(typedVat) ?? 0
  const withheld = (parseMoney(vatWithheld) ?? 0) + (parseMoney(taxWithheld) ?? 0)
  const received = subtotal + vat - withheld
  const split = overview.business?.split
  // NEG-03: the estimate of the income tax leaves first, as in the summary of the month.
  const shared = subtotal - Math.round((subtotal * (overview.business?.income_tax_bp ?? 0)) / 10000)

  return (
    <Form onSubmit={() => void run((uuid) => api('POST', `${url}/sales`, {
      account_id: accountId, subtotal_cents: subtotal, vat_cents: vat, vat_withheld_cents: parseMoney(vatWithheld) ?? 0, income_tax_withheld_cents: parseMoney(taxWithheld) ?? 0,
      occurred_on: date, note: note.trim() || null, client_uuid: uuid,
    }))}
    >
      <AmountField value={amount} onChange={setAmount} label="Cuánto cobraste sin IVA, en pesos" />
      <div>
        <MoneyRow label="IVA" hint="16 %; pon 0 si no llevó" value={typedVat ?? (subtotal > 0 ? moneyInput(vat) : '')} onChange={setTypedVat} />
        <SelectRow label="Entra a" value={accountId} options={accounts.map((account) => ({ value: account.id, label: account.name }))} onChange={setAccountId} />
        <TextRow label="De quién" value={note} onChange={setNote} placeholder="Cliente o concepto" maxLength={140} />
      </div>
      <More summary="Retenciones y fecha">
        <MoneyRow label="IVA que te retuvieron" value={vatWithheld} onChange={setVatWithheld} />
        <MoneyRow label="ISR que te retuvieron" value={taxWithheld} onChange={setTaxWithheld} />
        <DateRow label="Fecha" value={date} onChange={setDate} min={addDays(overview.today, -365)} max={overview.today} />
      </More>
      {subtotal > 0 && (
        <ul className="statement">
          <StatementLine label="Entra a tu cuenta" value={<Money cents={received} />} />
          <StatementLine label="De eso, IVA del SAT" value={<Money cents={Math.max(vat - (parseMoney(vatWithheld) ?? 0), 0)} tone="comprometido" />} />
          {split !== undefined && split.owner_draw_bp > 0 && <StatementLine label="Tu retiro" detail={`${split.owner_draw_bp / 100} % de lo cobrado sin impuestos`} value={<Money cents={Math.round((shared * split.owner_draw_bp) / 10000)} />} />}
        </ul>
      )}
      <Submit busy={busy} error={error} disabled={subtotal <= 0 || received < 0}>Registrar cobro{received > 0 && ` de ${formatMoney(received)}`}</Submit>
    </Form>
  )
}

function ExpenseForm({ payment }: { payment?: Commitment }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const accounts = moneyAccounts(overview)
  const categories = expenseCategories(overview)
  const [amount, setAmount] = useState(moneyInput(payment?.remaining_cents))
  const [typedVat, setTypedVat] = useState<string | null>(null)
  const [categoryId, setCategoryId] = useState<number | null>(payment?.category_id ?? null)
  const [accountId, setAccountId] = useState<number | null>(accounts[0]?.id ?? null)
  const [date, setDate] = useState(overview.today)
  const [note, setNote] = useState('')
  const total = parseMoney(amount) ?? 0
  const vat = typedVat === null ? vatIncluded(total) : parseMoney(typedVat) ?? 0

  return (
    <Form onSubmit={() => void run((uuid) => api('POST', `${url}/business-expenses`, {
      account_id: accountId, category_id: categoryId, subtotal_cents: total - vat, vat_cents: vat, occurred_on: date, note: note.trim() || null, client_uuid: uuid,
      ...(payment === undefined ? {} : { scheduled_payment_id: payment.id }),
    }))}
    >
      <AmountField value={amount} onChange={setAmount} label="Cuánto pagaste en total, en pesos" autoFocus={payment === undefined} />
      <Chips label="Categoría" value={categoryId} options={categories.map((category) => ({ value: category.id, label: category.name }))} onChange={setCategoryId} />
      <div>
        <MoneyRow label="IVA incluido" hint="Pon 0 si no tienes factura" value={typedVat ?? (total > 0 ? moneyInput(vat) : '')} onChange={setTypedVat} />
        <SelectRow label="Desde" value={accountId} options={accounts.map((account) => ({ value: account.id, label: account.name }))} onChange={setAccountId} />
        <DateRow label="Fecha" value={date} onChange={setDate} min={addDays(overview.today, -365)} max={overview.today} />
        <TextRow label="Nota" value={note} onChange={setNote} placeholder="Opcional" maxLength={140} />
      </div>
      <Submit busy={busy} error={error} disabled={total <= 0 || vat >= total || categoryId === null}>{payment === undefined ? 'Registrar' : 'Pagar'}{total > 0 && ` ${formatMoney(total)}`}</Submit>
    </Form>
  )
}
