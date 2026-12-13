import { useState } from 'react'
import { AmountField, Form, MoneyRow, More, Segmented, SelectRow, Submit } from '../components/form'
import { StatementLine } from '../components/Figures'
import { Money } from '../components/Money'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import { debtPaymentSources, moneyAccounts } from '../lib/rules'
import type { Commitment, Debt } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useAction, whatIsLeft } from '../state/useAction'

/** COM-06, RN-03: paying a debt lowers it; it is never an expense. */
export function DebtPaymentSheet({ debtId, payment }: { debtId?: number; payment?: Commitment }) {
  const { overview } = useOverview()
  const debts = overview.debts.filter((debt) => !debt.payroll_deducted && debt.balance_cents > 0)
  const [selectedId, setSelectedId] = useState(payment?.debt_id ?? debtId ?? debts[0]?.id ?? null)
  const debt = debts.find((candidate) => candidate.id === selectedId)

  return (
    <Sheet title="Abonar a deuda">
      {debts.length > 1 && payment === undefined && (debts.length <= 3
        ? <Segmented label="Deuda" value={String(selectedId)} options={debts.map((item) => ({ value: String(item.id), label: item.name }))} onChange={(id) => setSelectedId(Number(id))} />
        : <SelectRow label="Deuda" value={selectedId} options={debts.map((item) => ({ value: item.id, label: item.name }))} onChange={setSelectedId} />)}
      {debt === undefined ? <p className="empty">No tienes deudas por pagar.</p> : <PaymentForm key={debt.id} debt={debt} payment={payment} />}
    </Sheet>
  )
}

function PaymentForm({ debt, payment }: { debt: Debt; payment?: Commitment }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const accounts = moneyAccounts(overview).filter((account) => account.currency === debt.currency)
  const extra = overview.envelopes.find((envelope) => envelope.type === 'debt_extra' && envelope.balance_cents > 0 && debt.currency === 'MXN') ?? null
  const next = payment ?? overview.agenda.find((commitment) => commitment.debt_id === debt.id)

  const [amount, setAmount] = useState(moneyInput(next?.remaining_cents ?? extra?.balance_cents))
  const [accountId, setAccountId] = useState<number | null>((accounts.find((account) => account.id === overview.pay?.account_id) ?? accounts[0])?.id ?? null)
  const [usesEnvelope, setUsesEnvelope] = useState(true)
  const [interest, setInterest] = useState('')
  const [vat, setVat] = useState('')
  const [insurance, setInsurance] = useState('')

  const cents = Math.max(parseMoney(amount) ?? 0, 0)
  const cost = [interest, vat, insurance].reduce((total, text) => total + (parseMoney(text) ?? 0), 0)
  const after = debt.balance_cents - cents + cost
  const envelope = usesEnvelope ? extra : null
  const sources = debtPaymentSources(overview, debt, cents, envelope)

  if (accounts.length === 0) return <p className="empty">No tienes una cuenta en {debt.currency} para pagar esta deuda.</p>

  return (
    <Form onSubmit={() => void run((uuid) => api('POST', `${url}/debts/${debt.id}/payments`, {
      account_id: accountId, amount_cents: cents, client_uuid: uuid,
      ...(payment === undefined ? {} : { scheduled_payment_id: payment.id }),
      ...(envelope === null || sources.envelope === 0 ? {} : { envelope_id: envelope.id }),
      ...(cost === 0 ? {} : { interest_cents: parseMoney(interest) ?? 0, vat_cents: parseMoney(vat) ?? 0, insurance_cents: parseMoney(insurance) ?? 0 }),
    }), (overviewNow) => `Abonaste ${formatMoney(cents, debt.currency)} a ${debt.name}. ${whatIsLeft(overviewNow).replace('Listo. ', '')}`)}
    >
      <AmountField value={amount} onChange={setAmount} currency={debt.currency} autoFocus={payment === undefined} />
      <ul className="statement">
        <StatementLine label="Debes hoy" value={<Money cents={debt.balance_cents} currency={debt.currency} />} />
        <StatementLine label="Quedarías debiendo" value={after < 0 ? <span className="is-faltante">Es más de lo que debes</span> : <Money cents={after} currency={debt.currency} tone="libre" />} />
      </ul>
      {extra !== null && (
        <Segmented
          label="De dónde sale" value={usesEnvelope ? 'envelope' : 'free'} onChange={(value) => setUsesEnvelope(value === 'envelope')}
          options={[{ value: 'envelope', label: `De mi apartado (${formatMoney(extra.balance_cents)})` }, { value: 'free', label: 'De mi libre' }]}
        />
      )}
      {cents > 0 && debt.currency === 'MXN' && <p className="effect">{describeSources(sources)}</p>}
      <div><SelectRow label="Pagar con" value={accountId} options={accounts.map((account) => ({ value: account.id, label: `${account.name} · ${formatMoney(account.balance_cents, account.currency)}` }))} onChange={setAccountId} /></div>
      {debt.type !== 'credit_card' && (
        <More summary="Mi recibo separa intereses">
          <MoneyRow label="Intereses" value={interest} onChange={setInterest} />
          <MoneyRow label="IVA" value={vat} onChange={setVat} />
          <MoneyRow label="Seguro" value={insurance} onChange={setInsurance} />
          <p className="fine-print">Esa parte es costo del crédito y no baja lo que debes.</p>
        </More>
      )}
      <Submit busy={busy} error={error} disabled={cents === 0 || after < 0 || cost > cents}>Abonar{cents > 0 && ` ${formatMoney(cents, debt.currency)}`}</Submit>
    </Form>
  )
}

function describeSources({ reserved, envelope, free }: { reserved: number; envelope: number; free: number }): string {
  const parts = [
    reserved > 0 ? `${formatMoney(reserved)} ya estaban separados para este pago` : null,
    envelope > 0 ? `${formatMoney(envelope)} salen de tu apartado` : null,
    free > 0 ? `${formatMoney(free)} salen de tu libre` : null,
  ].filter((part) => part !== null)
  const text = parts.length > 1 ? `${parts.slice(0, -1).join(', ')} y ${parts[parts.length - 1]}` : parts.join('')
  return `${text}.`
}
