import { useState } from 'react'
import { DateRow, Form, MoneyRow, More, Submit } from '../components/form'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { addDays } from '../lib/dates'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import type { Debt, Statement } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useAction } from '../state/useAction'

const DAYS_TO_PAY = 20

/** COM-02: the figures of the paper, in the order the paper has them. */
export function StatementSheet({ debt, statement }: { debt: Debt; statement?: Statement }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const [cut, setCut] = useState(statement?.cut_on ?? '')
  const [due, setDue] = useState(statement?.due_on ?? '')
  const [balance, setBalance] = useState(moneyInput(statement?.statement_balance_cents))
  const [noInterest, setNoInterest] = useState(moneyInput(statement?.no_interest_payment_cents))
  const [minimum, setMinimum] = useState(moneyInput(statement?.minimum_payment_cents))
  const [planned, setPlanned] = useState(moneyInput(statement?.planned_payment_cents))
  const [interest, setInterest] = useState(moneyInput(statement?.interest_cents || null))
  const [vat, setVat] = useState(moneyInput(statement?.interest_vat_cents || null))
  const [fees, setFees] = useState(moneyInput(statement?.fees_cents || null))
  const [limit, setLimit] = useState(moneyInput(statement?.credit_limit_cents))

  const noInterestCents = parseMoney(noInterest)
  const pays = parseMoney(planned) ?? noInterestCents
  const isReady = cut !== '' && due !== '' && parseMoney(balance) !== null && noInterestCents !== null

  const save = () => run((key) => {
    const body = {
      due_on: due, statement_balance_cents: parseMoney(balance), no_interest_payment_cents: noInterestCents,
      minimum_payment_cents: parseMoney(minimum), planned_payment_cents: parseMoney(planned),
      interest_cents: parseMoney(interest) ?? 0, interest_vat_cents: parseMoney(vat) ?? 0, fees_cents: parseMoney(fees) ?? 0,
      credit_limit_cents: parseMoney(limit) || null,
    }
    return statement === undefined
      ? api('POST', `${url}/debts/${debt.id}/statements`, { ...body, cut_on: cut }, key)
      : api('PUT', `${url}/debts/${debt.id}/statements/${statement.id}`, body)
  })

  return (
    <Sheet title={statement === undefined ? `Estado de ${debt.name}` : `Corregir estado de ${debt.name}`}>
      <Form onSubmit={() => void save()}>
        <div>
          {statement === undefined && (
            <DateRow
              label="Fecha de corte" value={cut} max={overview.today} min={addDays(overview.today, -365)}
              onChange={(value) => {
                setCut(value)
                if (due === '' && value !== '') setDue(addDays(value, DAYS_TO_PAY))
              }}
            />
          )}
          <DateRow label="Fecha límite de pago" value={due} onChange={setDue} min={cut || undefined} />
          <MoneyRow label="Saldo al corte" value={balance} onChange={setBalance} />
          <MoneyRow label="Pago para no generar intereses" value={noInterest} onChange={setNoInterest} />
          <MoneyRow label="Pago mínimo" value={minimum} onChange={setMinimum} placeholder="Opcional" />
          <MoneyRow label="Cuánto voy a pagar" hint="Si no puedes cubrir todo" value={planned} onChange={setPlanned} placeholder={noInterestCents === null ? 'Opcional' : formatMoney(noInterestCents, debt.currency)} />
        </div>
        <More summary="Intereses, comisiones y límite" open={statement !== undefined && (statement.interest_cents > 0 || statement.fees_cents > 0)}>
          <MoneyRow label="Intereses que te cobraron" value={interest} onChange={setInterest} />
          <MoneyRow label="IVA de intereses y comisiones" value={vat} onChange={setVat} />
          <MoneyRow label="Comisiones" value={fees} onChange={setFees} />
          <MoneyRow label="Límite de crédito" value={limit} onChange={setLimit} placeholder="Opcional" />
        </More>
        {pays !== null && noInterestCents !== null && pays < noInterestCents && <p className="effect">Pagar menos de {formatMoney(noInterestCents, debt.currency)} genera intereses.</p>}
        <Submit busy={busy} error={error} disabled={!isReady}>Guardar estado</Submit>
      </Form>
    </Sheet>
  )
}
