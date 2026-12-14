import { useState } from 'react'
import { Form, MoneyRow, Submit, TextRow } from '../../components/form'
import { Money } from '../../components/Money'
import { api } from '../../lib/api'
import { bankRows } from '../../lib/close'
import { formatMoney, moneyInput } from '../../lib/money'
import { useOverview } from '../../state/ledger'
import { useUi } from '../../state/ui'
import { useAction } from '../../state/useAction'

/** CIE-04: nothing is closed over balances that the banks do not confirm. */
export function Reconcile({ onDone }: { onDone: () => void }) {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const { run, busy, error } = useAction()
  const [typed, setTyped] = useState<Record<number, string>>({})
  const [reasons, setReasons] = useState<Record<number, string>>({})
  const rows = bankRows(overview.accounts, typed)
  const off = rows.filter((row) => row.difference !== 0).length
  const isMissing = rows.some((row) => row.cents === null)

  const confirm = async () => {
    const ok = await run(async () => {
      // One by one, and safe to repeat: an account that was already adjusted has no difference left.
      for (const { account, cents } of rows) {
        await api('POST', `${url}/accounts/${account.id}/reconcile`, {
          balance_cents: cents, reason: (reasons[account.id] ?? '').trim() || null, client_uuid: crypto.randomUUID(),
        })
      }
    }, () => (off === 0 ? 'Tus saldos coinciden.' : off === 1 ? 'Ajuste registrado.' : 'Ajustes registrados.'))
    if (ok) onDone()
  }

  return (
    <>
      <p className="screen-lead" style={{ margin: '0 0 16px' }}>Abre la app de tu banco y escribe lo que dice hoy. Si es lo mismo, deja el saldo como está.</p>
      <Form onSubmit={() => void confirm()}>
        <ul className="bank-rows">
          {rows.map(({ account, difference }) => (
            <li key={account.id}>
              <MoneyRow
                label={account.name} hint={`La app dice ${formatMoney(account.balance_cents, account.currency)}`}
                value={typed[account.id] ?? moneyInput(account.balance_cents)}
                onChange={(text) => setTyped({ ...typed, [account.id]: text })}
              />
              {difference !== 0 && (
                <div className="bank-difference">
                  <p><Money cents={Math.abs(difference)} currency={account.currency} sign={difference < 0 ? '−' : '+'} tone={difference < 0 ? 'faltante' : 'libre'} /> contra lo que dice la app</p>
                  <TextRow label="Motivo" value={reasons[account.id] ?? ''} onChange={(text) => setReasons({ ...reasons, [account.id]: text })} placeholder="Comisión, propina, no sé" maxLength={140} />
                </div>
              )}
            </li>
          ))}
        </ul>
        {off > 0 && (
          <div className="note note-due">
            <p>¿Se te pasó registrar algo? Anótalo y la diferencia se acomoda sola. Si no sabes qué fue, se guarda como ajuste con su motivo.</p>
            <button className="btn btn-secondary" type="button" onClick={() => open({ kind: 'record' })}>Registrar lo que faltó</button>
          </div>
        )}
        <Submit busy={busy} error={error} disabled={isMissing}>
          {isMissing ? 'Escribe cada saldo para seguir' : off === 0 ? 'Todo coincide, seguir' : off === 1 ? 'Registrar el ajuste y seguir' : 'Registrar los ajustes y seguir'}
        </Submit>
      </Form>
    </>
  )
}
