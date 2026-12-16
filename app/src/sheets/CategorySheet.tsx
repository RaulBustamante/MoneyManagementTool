import { useState } from 'react'
import { Form, MoneyRow, Segmented, Submit, TextRow, ToggleRow } from '../components/form'
import { Remove } from '../components/Remove'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { moneyInput, parseMoney } from '../lib/money'
import type { Category } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useAction } from '../state/useAction'

/** APA-02, RN-02: an essential category reserves money; the others only have a cap. */
export function CategorySheet({ category }: { category?: Category }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const isPersonal = overview.ledger.type === 'personal'
  const [name, setName] = useState(category?.name ?? '')
  const [kind, setKind] = useState<'expense' | 'income'>(category?.kind ?? 'expense')
  const [essential, setEssential] = useState(category?.essential ?? false)
  const [oneOff, setOneOff] = useState(category?.one_off ?? false)
  const [passive, setPassive] = useState(category?.passive ?? false)
  const [amount, setAmount] = useState(moneyInput(category?.essential ? category.weekly_budget_cents : category?.weekly_cap_cents))
  const cents = parseMoney(amount) || null
  const isSpending = isPersonal && kind === 'expense'
  const isBusinessExpense = !isPersonal && kind === 'expense'
  const isPersonalIncome = isPersonal && kind === 'income'

  const body = {
    name: name.trim(),
    ...(isSpending ? { essential, weekly_budget_cents: essential ? cents : null, weekly_cap_cents: essential ? null : cents } : {}),
    ...(isBusinessExpense ? { one_off: oneOff } : {}),
    ...(isPersonalIncome ? { passive } : {}),
  }

  return (
    <Sheet title={category?.name ?? 'Agregar una categoría'}>
      <Form onSubmit={() => void run((key) => (category === undefined ? api('POST', `${url}/categories`, { ...body, kind }, key) : api('PATCH', `${url}/categories/${category.id}`, body)), () => 'Listo. Categoría guardada.')}>
        {category === undefined && isPersonal && <Segmented label="De qué es" value={kind} options={[{ value: 'expense', label: 'Gasto' }, { value: 'income', label: 'Ingreso' }]} onChange={setKind} />}
        <div>
          <TextRow label="Nombre" value={name} onChange={setName} autoFocus={category === undefined} />
          {isBusinessExpense && <ToggleRow label="Es inversión única" hint="Equipo, un curso o un sitio: se ve aparte, con cuánto llevas recuperado" checked={oneOff} onChange={setOneOff} />}
          {isPersonalIncome && <ToggleRow label="Es ingreso pasivo" hint="Llega sin trabajarlo, como una renta: cuenta para tu punto de cruce" checked={passive} onChange={setPassive} />}
          {isSpending && <ToggleRow label="Es esencial" hint="Se aparta cada semana antes de tu libre" checked={essential} onChange={setEssential} />}
          {isSpending && <MoneyRow label={essential ? 'Cuesta a la semana' : 'Tope a la semana'} hint={essential ? undefined : 'Te avisa; no aparta dinero'} value={amount} onChange={setAmount} placeholder={essential ? '$0' : 'Sin tope'} />}
        </div>
        <Submit busy={busy} error={error} disabled={name.trim() === ''}>Guardar</Submit>
        {category !== undefined && <Remove label="Archivar categoría" confirm="Sí, archivarla" busy={busy} onConfirm={() => void run(() => api('PATCH', `${url}/categories/${category.id}`, { archived: true }), () => 'Categoría archivada. Sus gastos siguen en tu historial.')} />}
      </Form>
    </Sheet>
  )
}
