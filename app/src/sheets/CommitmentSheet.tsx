import { useState } from 'react'
import { AmountField, DateRow, Form, SelectRow, Submit, TextRow, ToggleRow } from '../components/form'
import { Remove } from '../components/Remove'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { dayAndMonth } from '../lib/dates'
import { optionsOf, RECURRENCES } from '../lib/labels'
import { moneyInput, parseMoney } from '../lib/money'
import { expenseCategories } from '../lib/rules'
import type { Commitment, Recurrence } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useAction } from '../state/useAction'

/** COM-05: a payment that comes, alone or in a series. */
export function CommitmentSheet({ commitment }: { commitment?: Commitment }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const categories = expenseCategories(overview)
  const isPersonal = overview.ledger.type === 'personal'
  const ofDebt = commitment !== undefined && commitment.debt_id !== null

  const [amount, setAmount] = useState(moneyInput(commitment?.amount_cents))
  const [name, setName] = useState(commitment?.name ?? '')
  const [due, setDue] = useState(commitment?.due_on ?? '')
  const [recurrence, setRecurrence] = useState<Recurrence | 'once'>(commitment?.recurrence ?? 'monthly')
  const [categoryId, setCategoryId] = useState(commitment?.category_id ?? 0)
  const [essential, setEssential] = useState(commitment?.essential ?? false)
  const [following, setFollowing] = useState(commitment?.recurrence != null)
  const cents = parseMoney(amount) ?? 0

  const save = () => run((key) => (commitment === undefined
    ? api('POST', `${url}/scheduled-payments`, { name: name.trim(), amount_cents: cents, due_on: due, essential, category_id: categoryId || null, recurrence: recurrence === 'once' ? null : recurrence }, key)
    : api('PATCH', `${url}/scheduled-payments/${commitment.id}`, {
      amount_cents: cents, due_on: due, following, ...(ofDebt ? {} : { name: name.trim(), essential, category_id: categoryId || null }),
    })))

  return (
    <Sheet title={commitment === undefined ? 'Agregar un pago' : `Editar ${commitment.name ?? 'pago'}`}>
      <Form onSubmit={() => void save()}>
        <AmountField value={amount} onChange={setAmount} currency={commitment?.currency} autoFocus={commitment === undefined} />
        <div>
          {!ofDebt && <TextRow label="Qué es" value={name} onChange={setName} placeholder="Internet y celular" />}
          <DateRow label="Vence" value={due} onChange={setDue} />
          {commitment === undefined && <SelectRow<Recurrence | 'once'> label="Se repite" value={recurrence} options={[{ value: 'once', label: 'Una sola vez' }, ...optionsOf(RECURRENCES)]} onChange={setRecurrence} />}
          {!ofDebt && categories.length > 0 && <SelectRow label="Categoría" value={categoryId} options={[{ value: 0, label: 'Elegir al pagar' }, ...categories.map((category) => ({ value: category.id, label: category.name }))]} onChange={setCategoryId} />}
          {!ofDebt && isPersonal && <ToggleRow label="Es esencial" hint="Renta, luz, medicinas: lo que no puede faltar" checked={essential} onChange={setEssential} />}
          {commitment?.recurrence != null && <ToggleRow label="Cambiar también los que siguen" checked={following} onChange={setFollowing} />}
        </div>
        <Submit busy={busy} error={error} disabled={cents <= 0 || due === '' || (!ofDebt && name.trim() === '')}>Guardar</Submit>
        {commitment !== undefined && !commitment.is_statement && (
          <Remove
            label={following ? 'Quitar este y los que siguen' : 'Quitar este pago'} confirm={`Sí, quitar desde el ${dayAndMonth(commitment.due_on)}`} busy={busy}
            onConfirm={() => void run(() => api('DELETE', `${url}/scheduled-payments/${commitment.id}`, { following }))}
          />
        )}
      </Form>
    </Sheet>
  )
}
