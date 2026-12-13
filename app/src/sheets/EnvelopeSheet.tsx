import { useState } from 'react'
import { AmountField, DateRow, Form, MoneyRow, More, Segmented, SelectRow, Submit, TextRow } from '../components/form'
import { Remove } from '../components/Remove'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { addDays } from '../lib/dates'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import type { Envelope } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useAction, whatIsLeft } from '../state/useAction'

type NewType = 'goal' | 'charity' | 'custom'

/** APA-01, APA-03: money with a name that stays in the account but stops being free. */
export function EnvelopeSheet({ envelope }: { envelope?: Envelope }) {
  return <Sheet title={envelope?.name ?? 'Agregar un apartado'}>{envelope === undefined ? <NewEnvelope /> : <MoveMoney envelope={envelope} />}</Sheet>
}

function NewEnvelope() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const [name, setName] = useState('')
  const [type, setType] = useState<NewType>('goal')
  const [target, setTarget] = useState('')
  const [targetOn, setTargetOn] = useState('')

  return (
    <Form onSubmit={() => void run((key) => api('POST', `${url}/envelopes`, { name: name.trim(), type, target_cents: parseMoney(target) || null, target_on: targetOn || null }, key), () => 'Apartado listo. Tócalo para ponerle dinero.')}>
      <div>
        <TextRow label="Para qué es" value={name} onChange={setName} placeholder="Regalos de diciembre" autoFocus />
        <SelectRow<NewType> label="Tipo" value={type} options={[{ value: 'goal', label: 'Una meta' }, { value: 'charity', label: 'Ayudar a alguien' }, { value: 'custom', label: 'Otro' }]} onChange={setType} />
        <MoneyRow label="Cuánto necesitas" value={target} onChange={setTarget} placeholder="Opcional" />
        <DateRow label="Para cuándo" value={targetOn} onChange={setTargetOn} min={addDays(overview.today, 1)} />
      </div>
      <Submit busy={busy} error={error} disabled={name.trim() === ''}>Agregar apartado</Submit>
    </Form>
  )
}

function MoveMoney({ envelope }: { envelope: Envelope }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const [direction, setDirection] = useState<'reserve' | 'release'>('reserve')
  const [amount, setAmount] = useState('')
  const [name, setName] = useState(envelope.name)
  const [target, setTarget] = useState(moneyInput(envelope.target_cents))
  const cents = parseMoney(amount) ?? 0
  const free = Math.max(overview.free?.free_cents ?? 0, 0)
  const limit = direction === 'reserve' ? free : envelope.balance_cents

  return (
    <>
      <Form onSubmit={() => void run((key) => api('POST', `${url}/envelopes/${envelope.id}/${direction}`, { amount_cents: cents }, key), (next) => (
        direction === 'reserve' ? `Apartaste ${formatMoney(cents)}. ${whatIsLeft(next).replace('Listo. ', '')}` : `Regresaron ${formatMoney(cents)} a tu libre. ${whatIsLeft(next).replace('Listo. ', '')}`
      ))}
      >
        <p className="screen-lead" style={{ marginTop: 0 }}>Tiene <strong className="num is-comprometido">{formatMoney(envelope.balance_cents, envelope.currency)}</strong>{envelope.target_cents !== null && ` de ${formatMoney(envelope.target_cents, envelope.currency)}`}.</p>
        <Segmented
          label="Qué quieres hacer" value={direction} onChange={setDirection}
          options={[{ value: 'reserve', label: 'Apartar' }, { value: 'release', label: 'Regresar a mi libre' }]}
        />
        <AmountField value={amount} onChange={setAmount} currency={envelope.currency} />
        <p className="effect">{direction === 'reserve' ? `Tienes ${formatMoney(free)} libres para apartar.` : `Puedes regresar hasta ${formatMoney(envelope.balance_cents)}.`}</p>
        <Submit busy={busy} error={error} disabled={cents <= 0 || cents > limit}>{direction === 'reserve' ? 'Apartar' : 'Regresar'}{cents > 0 && ` ${formatMoney(cents)}`}</Submit>
      </Form>
      {envelope.type !== 'debt_extra' && (
        <More summary="Editar apartado">
          <TextRow label="Nombre" value={name} onChange={setName} />
          <MoneyRow label="Meta" value={target} onChange={setTarget} placeholder="Opcional" />
          <div className="choice-list" style={{ marginTop: 12 }}>
            <button className="btn btn-secondary btn-block" type="button" disabled={busy || name.trim() === ''} onClick={() => void run(() => api('PATCH', `${url}/envelopes/${envelope.id}`, { name: name.trim(), target_cents: parseMoney(target) || null }))}>Guardar cambios</button>
            {envelope.balance_cents === 0 && <Remove label="Archivar apartado" confirm="Sí, archivarlo" busy={busy} onConfirm={() => void run(() => api('PATCH', `${url}/envelopes/${envelope.id}`, { archived: true }))} />}
          </div>
        </More>
      )}
    </>
  )
}
