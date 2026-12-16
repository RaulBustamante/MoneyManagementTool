import { useState } from 'react'
import { AmountField, Form, Submit, TextRow } from '../components/form'
import { StatementLine } from '../components/Figures'
import { Money } from '../components/Money'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import type { Account } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useAction } from '../state/useAction'

/** CTA-04: the bank is right; the difference stays written with its reason. */
export function ReconcileSheet({ account, owed = false, target }: { account: Pick<Account, 'id' | 'name' | 'currency' | 'balance_cents'>; owed?: boolean; target?: number }) {
  const { url } = useOverview()
  const { run, busy, error } = useAction()
  // After importing a statement, it starts at what the bank says today (IMP-01).
  const [amount, setAmount] = useState(moneyInput(target ?? account.balance_cents))
  const [reason, setReason] = useState('')
  const cents = parseMoney(amount)
  const difference = cents === null ? 0 : cents - account.balance_cents

  return (
    <Sheet title={account.name}>
      <Form onSubmit={() => void run((uuid) => api('POST', `${url}/accounts/${account.id}/reconcile`, { balance_cents: cents, reason: reason.trim() || null, client_uuid: uuid }))}>
        <p className="screen-lead">{owed ? '¿Cuánto debes según tu banco?' : '¿Cuánto tiene según tu banco?'}</p>
        <AmountField value={amount} onChange={setAmount} label="Saldo según tu banco" currency={account.currency} />
        <ul className="statement">
          <StatementLine label="La app dice" value={<Money cents={account.balance_cents} currency={account.currency} />} />
          <StatementLine label="Diferencia" value={difference === 0 ? <span className="is-muted">Coincide</span> : <Money cents={Math.abs(difference)} currency={account.currency} sign={difference < 0 ? '−' : '+'} tone={(difference < 0) === owed ? 'libre' : 'faltante'} />} />
        </ul>
        {difference !== 0 && <div><TextRow label="Motivo" value={reason} onChange={setReason} placeholder="Comisión, propina, no sé" maxLength={140} /></div>}
        <Submit busy={busy} error={error} disabled={cents === null}>{difference === 0 ? 'Confirmar saldo' : `Ajustar a ${formatMoney(cents ?? 0, account.currency)}`}</Submit>
      </Form>
    </Sheet>
  )
}
