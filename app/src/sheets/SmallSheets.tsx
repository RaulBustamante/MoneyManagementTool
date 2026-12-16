import { useState } from 'react'
import { Form, MoneyRow, NumberRow, SelectRow, Submit } from '../components/form'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { dayAndMonth } from '../lib/dates'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import { moneyAccounts } from '../lib/rules'
import { useOverview } from '../state/ledger'
import { useAction } from '../state/useAction'

/** CTA-03, RN-10: the rate of the day, kept with its date. */
export function RateSheet() {
  const { overview } = useOverview()
  const { run, busy, error } = useAction()
  const current = overview.fx.find((quote) => quote.currency === 'USD')
  const [rate, setRate] = useState(current?.rate == null ? '' : String(Number(current.rate)))
  const isValid = /^\d{1,3}(\.\d{1,6})?$/.test(rate.trim()) && Number(rate) > 0

  return (
    <Sheet title="Tipo de cambio del dólar">
      <Form onSubmit={() => void run(() => api('POST', '/api/fx-rates', { currency: 'USD', rate: rate.trim() }))}>
        <div><NumberRow label="Pesos por dólar" hint={current?.rate_on == null ? undefined : `El último es del ${dayAndMonth(current.rate_on)}${current.source === 'dof' ? ', FIX de Banxico' : ''}`} value={rate} onChange={setRate} decimal placeholder="18.50" /></div>
        <p className="fine-print">
          {current?.source === 'dof'
            ? 'El FIX de Banxico llega solo cada día hábil. Pon otro solo si quieres usar el de tu banco hoy; lo que ya registraste no cambia.'
            : 'El FIX de Banxico llega solo cada día hábil. Mientras, usa el que te da tu banco o casa de cambio hoy. Lo que ya registraste no cambia.'}
        </p>
        <Submit busy={busy} error={error} disabled={!isValid}>Guardar</Submit>
      </Form>
    </Sheet>
  )
}

/** NEG-02: share of every sale without VAT that is set aside for income tax. */
export function IncomeTaxSheet() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const [percent, setPercent] = useState(String((overview.business?.income_tax_bp ?? 0) / 100))
  const value = Number(percent)
  const isValid = percent.trim() !== '' && value >= 0 && value <= 35

  return (
    <Sheet title="ISR que se aparta">
      <Form onSubmit={() => void run(() => api('PATCH', url, { income_tax_bp: Math.round(value * 100) }))}>
        <div><NumberRow label="Porcentaje" hint="De lo cobrado sin IVA" value={percent} onChange={setPercent} decimal /></div>
        <p className="fine-print">Pregunta a tu contador cuál te toca según tu régimen. Es para apartar a tiempo, no sustituye tu declaración.</p>
        <Submit busy={busy} error={error} disabled={!isValid}>Guardar</Submit>
      </Form>
    </Sheet>
  )
}

export function TaxesSheet() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const accounts = moneyAccounts(overview)
  const [vat, setVat] = useState(moneyInput(Math.max(overview.business?.vat_due_cents ?? 0, 0)))
  const [incomeTax, setIncomeTax] = useState(moneyInput(overview.business?.income_tax_cents))
  const [accountId, setAccountId] = useState<number | null>(accounts[0]?.id ?? null)
  const total = (parseMoney(vat) ?? 0) + (parseMoney(incomeTax) ?? 0)

  return (
    <Sheet title="Pago de impuestos">
      <Form onSubmit={() => void run((uuid) => api('POST', `${url}/tax-payments`, { account_id: accountId, vat_cents: parseMoney(vat) ?? 0, income_tax_cents: parseMoney(incomeTax) ?? 0, client_uuid: uuid }))}>
        <div>
          <MoneyRow label="IVA" value={vat} onChange={setVat} />
          <MoneyRow label="ISR" value={incomeTax} onChange={setIncomeTax} />
          <SelectRow label="Desde" value={accountId} options={accounts.map((account) => ({ value: account.id, label: account.name }))} onChange={setAccountId} />
        </div>
        <p className="fine-print">Escribe lo que pagaste en tu declaración. Sale de lo apartado, no de tu utilidad.</p>
        <Submit busy={busy} error={error} disabled={total <= 0}>Registrar pago de {formatMoney(total)}</Submit>
      </Form>
    </Sheet>
  )
}
