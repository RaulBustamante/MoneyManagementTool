import { useState } from 'react'
import { DateRow, Form, MoneyRow, Submit, TextRow, ToggleRow } from '../components/form'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { moneyInput, parseMoney } from '../lib/money'
import type { Client } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useAction } from '../state/useAction'

/** NEG-04: a client and what it pays a month, without VAT. A client that leaves keeps its history. */
export function ClientSheet({ client }: { client?: Client }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const [name, setName] = useState(client?.name ?? '')
  const [monthly, setMonthly] = useState(moneyInput(client?.monthly_cents))
  const [startedOn, setStartedOn] = useState(client?.started_on ?? overview.today)
  const [left, setLeft] = useState(client?.ended_on != null)
  const [endedOn, setEndedOn] = useState(client?.ended_on ?? overview.today)
  const body = {
    name: name.trim(),
    monthly_cents: parseMoney(monthly) || null,
    started_on: startedOn,
    ...(client === undefined ? {} : { ended_on: left ? endedOn : null }),
  }

  return (
    <Sheet title={client?.name ?? 'Agregar un cliente'}>
      <Form onSubmit={() => void run((key) => (client === undefined ? api('POST', `${url}/clients`, body, key) : api('PATCH', `${url}/clients/${client.id}`, body)), () => 'Listo. Cliente guardado.')}>
        <div>
          <TextRow label="Nombre" value={name} onChange={setName} autoFocus={client === undefined} />
          <MoneyRow label="Paga al mes" hint="Sin IVA; vacío si no tiene suscripción" value={monthly} onChange={setMonthly} placeholder="Sin suscripción" />
          <DateRow label="Cliente desde" value={startedOn} onChange={setStartedOn} />
          {client !== undefined && <ToggleRow label="Ya se fue" hint="Deja de contar en tu ingreso recurrente" checked={left} onChange={setLeft} />}
          {client !== undefined && left && <DateRow label="Se fue el" value={endedOn} onChange={setEndedOn} min={startedOn} />}
        </div>
        <Submit busy={busy} error={error} disabled={name.trim() === '' || startedOn === ''}>Guardar</Submit>
      </Form>
    </Sheet>
  )
}
