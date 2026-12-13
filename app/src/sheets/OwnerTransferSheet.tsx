import { useEffect, useState } from 'react'
import { AmountField, Form, SelectRow, Submit } from '../components/form'
import { Sheet } from '../components/Sheet'
import { api, ApiError } from '../lib/api'
import { formatMoney, parseMoney } from '../lib/money'
import { moneyAccounts } from '../lib/rules'
import type { Account } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useAction } from '../state/useAction'

/** NEG-02, RN-21: the only door between both ledgers. It is never salary, income or expense. */
export function OwnerTransferSheet({ mode }: { mode: 'draw' | 'contribute' }) {
  const { overview, url, peek } = useOverview()
  const { run, busy, error } = useAction()
  const business = moneyAccounts(overview)
  const [personal, setPersonal] = useState<Account[] | null>(null)
  const [failure, setFailure] = useState<string | null>(null)
  const [amount, setAmount] = useState('')
  const [businessId, setBusinessId] = useState<number | null>(business[0]?.id ?? null)
  const [chosenPersonal, setChosenPersonal] = useState<number | null>(null)
  const isDraw = mode === 'draw'
  const available = overview.business?.available_cents ?? 0
  const cents = parseMoney(amount) ?? 0
  const personalId = chosenPersonal ?? personal?.[0]?.id ?? null

  useEffect(() => {
    let active = true
    peek('personal').then(
      (other) => active && setPersonal(moneyAccounts(other).filter((account) => account.currency === 'MXN')),
      (reason: unknown) => active && setFailure(reason instanceof ApiError ? reason.message : 'No pude leer tus cuentas personales.'),
    )
    return () => {
      active = false
    }
  }, [peek])

  return (
    <Sheet title={isDraw ? 'Retirarme del negocio' : 'Aportar al negocio'}>
      <Form onSubmit={() => void run((uuid) => api('POST', `${url}/${isDraw ? 'owner-draws' : 'contributions'}`, { business_account_id: businessId, personal_account_id: personalId, amount_cents: cents, client_uuid: uuid }))}>
        <AmountField value={amount} onChange={setAmount} />
        {isDraw && <p className="effect">Puedes retirar hasta <strong className="num is-libre">{formatMoney(available)}</strong> sin tocar impuestos ni pagos.</p>}
        {personal !== null && personal.length === 0 && <p className="empty">Agrega primero una cuenta en tu libro Personal.</p>}
        {personal !== null && personal.length > 0 && (
          <div>
            <SelectRow label={isDraw ? 'Sale de' : 'Entra a'} value={businessId} options={business.map((account) => ({ value: account.id, label: account.name }))} onChange={setBusinessId} />
            <SelectRow label={isDraw ? 'Entra a' : 'Sale de'} value={personalId} options={personal.map((account) => ({ value: account.id, label: `${account.name} (personal)` }))} onChange={setChosenPersonal} />
          </div>
        )}
        <p className="fine-print">{isDraw ? 'Es tu dinero de dueño: no cuenta como gasto del negocio ni como sueldo.' : 'Es dinero tuyo que entra al negocio: no cuenta como venta.'}</p>
        <Submit busy={busy} error={error ?? failure} disabled={cents <= 0 || personalId === null || (isDraw && cents > available)}>{isDraw ? 'Retirar' : 'Aportar'}{cents > 0 && ` ${formatMoney(cents)}`}</Submit>
      </Form>
    </Sheet>
  )
}
