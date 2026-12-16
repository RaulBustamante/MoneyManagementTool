import { useState } from 'react'
import { Columns } from '../components/Columns'
import { StatementLine as Line } from '../components/Figures'
import { MoneyRow, More, SelectRow } from '../components/form'
import { Money } from '../components/Money'
import { ScreenHead, Section } from '../components/ScreenHead'
import { api, ApiError } from '../lib/api'
import { closingBalance, decode, forCard, readStatement, toLines } from '../lib/csv'
import type { AmountMode, Mapping, StatementLine, Table } from '../lib/csv'
import { dayAndMonth } from '../lib/dates'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import { navigate } from '../lib/router'
import type { Day } from '../lib/dates'
import type { Account, AccountType, Category } from '../lib/types'
import { useLedgerState, useOverview } from '../state/ledger'
import { useUi } from '../state/ui'

type Status = 'new' | 'recorded' | 'imported' | 'before_start' | 'card_credit'

interface Preview {
  status: Status
  match: { id: number; on: Day } | null
  category_id: number | null
}

interface Row extends StatementLine, Preview {
  include: boolean
  uuid: string
}

interface Result {
  imported: number
  skipped: number
  balance_on: Day | null
  balance_cents: number | null
}

interface Loaded {
  name: string
  table: Table
  mapping: Mapping
}

const IMPORTABLE: AccountType[] = ['debit', 'cash', 'savings', 'credit_card']
const MAX_ROWS = 500

const LEFT_OUT: Record<Exclude<Status, 'new' | 'recorded'>, string> = {
  imported: 'Ya se importó',
  before_start: 'Ya está en tu saldo de la Foto de hoy',
  card_credit: 'Pago a la tarjeta: se registra desde la cuenta de donde salió',
}

const MODES: { value: AmountMode; label: string }[] = [
  { value: 'split', label: 'Cargos y abonos en columnas distintas' },
  { value: 'signed', label: 'Una columna, los cargos en negativo' },
  { value: 'inverted', label: 'Una columna, los cargos en positivo' },
]

/** IMP-01: a bank statement brought in without typing it, with what was already recorded left out. */
export function Import() {
  const { overview, url } = useOverview()
  const { refresh } = useLedgerState()
  const { open, toast, bump } = useUi()
  const accounts = overview.accounts.filter((account) => IMPORTABLE.includes(account.type))
  const [accountId, setAccountId] = useState<number | null>(accounts[0]?.id ?? null)
  const [file, setFile] = useState<Loaded | null>(null)
  const [rows, setRows] = useState<Row[] | null>(null)
  const [closing, setClosing] = useState('')
  const [failure, setFailure] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const [result, setResult] = useState<Result | null>(null)
  const account = accounts.find((candidate) => candidate.id === accountId) ?? null
  const categories = overview.categories.filter((category) => category.system_key === null)

  /** Reads the lines with a mapping and asks the app which ones are new. */
  const look = async (next: Loaded, target: Account, keepClosing = false) => {
    const lines = toLines(next.table, next.mapping)
    setFile(next)
    setResult(null)
    setFailure(null)
    if (lines.length === 0) {
      setRows(null)
      setFailure('No encontramos movimientos con fecha y monto. Revisa las columnas o que sea el CSV del estado de cuenta.')
      return
    }
    if (lines.length > MAX_ROWS) {
      setRows(null)
      setFailure(`Son ${lines.length} movimientos. Importa un mes a la vez, hasta ${MAX_ROWS}.`)
      return
    }
    if (!keepClosing) {
      const last = closingBalance(lines)
      setClosing(last === null ? '' : moneyInput(last.cents))
    }
    setBusy(true)
    try {
      const answer = await api<{ data: Preview[] }>('POST', `${url}/imports/preview`, {
        account_id: target.id, rows: lines.map(({ on, description, cents }) => ({ on, description, cents })),
      })
      setRows(lines.map((line, index) => {
        const preview = answer.data[index]
        return { ...line, ...preview, include: preview.status === 'new', uuid: crypto.randomUUID() }
      }))
    } catch (error) {
      setRows(null)
      setFailure(error instanceof ApiError ? error.message : 'No pudimos revisar el archivo. Inténtalo otra vez.')
    } finally {
      setBusy(false)
    }
  }

  const pick = async (chosen: File | undefined) => {
    if (chosen === undefined || account === null) return
    const statement = readStatement(decode(await chosen.arrayBuffer()))
    const mapping = account.type === 'credit_card' ? forCard(statement.mapping, statement.lines) : statement.mapping
    await look({ name: chosen.name, table: statement.table, mapping }, account)
  }

  const chooseAccount = (id: number) => {
    setAccountId(id)
    const target = accounts.find((candidate) => candidate.id === id)
    if (file !== null && target !== undefined) void look(file, target, true)
  }

  const remap = (change: Partial<Mapping>) => {
    if (file !== null && account !== null) void look({ ...file, mapping: { ...file.mapping, ...change } }, account, true)
  }

  const update = (index: number, change: Partial<Row>) => setRows((current) => current?.map((row, at) => (at === index ? { ...row, ...change } : row)) ?? null)
  const fillAll = (kind: Category['kind'], categoryId: number) => setRows((current) => current?.map((row) => (
    row.include && row.category_id === null && (row.cents < 0) === (kind === 'expense') ? { ...row, category_id: categoryId } : row
  )) ?? null)

  const chosen = rows?.filter((row) => row.include) ?? []
  const missing = chosen.filter((row) => row.category_id === null).length
  const closingCents = parseMoney(closing)

  const bringIn = async () => {
    if (rows === null || account === null) return
    setBusy(true)
    setFailure(null)
    try {
      const answer = await api<{ data: Result }>('POST', `${url}/imports`, {
        account_id: account.id,
        rows: rows.map((row) => ({ on: row.on, description: row.description, cents: row.cents, include: row.include, category_id: row.category_id, client_uuid: row.uuid })),
      })
      setResult(answer.data)
      setRows(null)
      setFile(null)
      bump()
      await refresh().catch(() => null)
      toast(answer.data.imported === 1 ? 'Importaste 1 movimiento.' : `Importaste ${answer.data.imported} movimientos.`)
    } catch (error) {
      setFailure(error instanceof ApiError ? error.message : 'No se pudo importar. Inténtalo otra vez.')
    } finally {
      setBusy(false)
    }
  }

  const side = (
    <>
      {result !== null && account !== null && <Outcome result={result} account={account} closingCents={closingCents} onAdjust={(target) => open({ kind: 'reconcile', account, owed: account.type === 'credit_card', target })} />}
      {rows !== null && account !== null && (
        <Section title="Para cuadrar con tu banco">
          <MoneyRow label="Saldo final del estado de cuenta" hint={account.type === 'credit_card' ? 'Lo que debías al último día' : 'Lo que tenías al último día'} value={closing} onChange={setClosing} />
          <Summary rows={rows} />
          {failure !== null && <p className="form-error" role="alert">{failure}</p>}
          <button className="btn btn-primary btn-block import-submit" type="button" disabled={busy || chosen.length === 0 || missing > 0} onClick={() => void bringIn()}>
            {busy ? 'Importando…' : chosen.length === 1 ? 'Importar 1 movimiento' : `Importar ${chosen.length} movimientos`}
          </button>
          {missing > 0 && <p className="fine-print">{missing === 1 ? 'Falta la categoría de 1 movimiento.' : `Falta la categoría de ${missing} movimientos.`}</p>}
        </Section>
      )}
    </>
  )

  const main = (
    <>
      <Section title="El archivo">
        <SelectRow label="Cuenta" value={accountId} options={accounts.map((candidate) => ({ value: candidate.id, label: candidate.name }))} onChange={chooseAccount} />
        <label className={`btn btn-secondary btn-block file-pick${account === null || busy ? ' is-disabled' : ''}`}>
          <input type="file" accept=".csv,text/csv" disabled={account === null || busy} onChange={(event) => { void pick(event.target.files?.[0]); event.target.value = '' }} />
          {file === null ? 'Elegir el CSV del banco' : 'Elegir otro archivo'}
        </label>
        {file !== null && <p className="fine-print">{file.name}</p>}
        {accounts.length === 0 && <p className="empty">Primero agrega tu cuenta de banco o tu tarjeta en la Foto de hoy.</p>}
        {file !== null && <MappingEditor file={file} onChange={remap} />}
      </Section>
      {rows === null && failure !== null && <p className="empty" role="alert">{failure}</p>}
      {rows === null && result === null && failure === null && (
        <p className="empty">Descarga de tu banca en línea el estado de cuenta en CSV y elígelo aquí. Se lee en tu equipo; solo entran los movimientos que tú marques.</p>
      )}
      {rows !== null && <Lines rows={rows} categories={categories} currency={account?.currency} onChange={update} onFillAll={fillAll} />}
    </>
  )

  return (
    <>
      <ScreenHead title="Importar estado de cuenta" back={{ path: '/movimientos', label: 'Movimientos' }}>
        Los movimientos del banco entran sin teclearlos. Lo que ya registraste o ya importaste se queda fuera.
      </ScreenHead>
      <Columns main={main} side={side} />
    </>
  )
}

function MappingEditor({ file, onChange }: { file: Loaded; onChange: (change: Partial<Mapping>) => void }) {
  const columns = file.table.header.map((name, index) => ({ value: index, label: name }))
  const { mapping } = file
  return (
    <More summary="Columnas del archivo">
      <SelectRow label="Fecha" value={mapping.date === -1 ? null : mapping.date} options={columns} onChange={(date) => onChange({ date })} />
      <SelectRow label="Descripción" value={mapping.description === -1 ? null : mapping.description} options={columns} onChange={(description) => onChange({ description })} />
      <SelectRow label="Montos" value={mapping.mode} options={MODES} onChange={(mode) => onChange({ mode })} />
      {mapping.mode === 'split'
        ? (
          <>
            <SelectRow label="Cargos" value={mapping.charge === -1 ? null : mapping.charge} options={columns} onChange={(charge) => onChange({ charge })} />
            <SelectRow label="Abonos" value={mapping.credit === -1 ? null : mapping.credit} options={columns} onChange={(credit) => onChange({ credit })} />
          </>
        )
        : <SelectRow label="Monto" value={mapping.amount === -1 ? null : mapping.amount} options={columns} onChange={(amount) => onChange({ amount })} />}
    </More>
  )
}

function Summary({ rows }: { rows: Row[] }) {
  const count = (status: Status) => rows.filter((row) => row.status === status).length
  const items: [string, number][] = [
    ['Nuevos', count('new')],
    ['Parecen ya registrados', count('recorded')],
    ['Ya importados', count('imported')],
    ['En tu saldo inicial', count('before_start')],
    ['Pagos a la tarjeta', count('card_credit')],
  ]
  return (
    <ul className="statement">
      {items.filter(([, value]) => value > 0).map(([label, value]) => <Line key={label} label={label} value={value} />)}
    </ul>
  )
}

function Lines({ rows, categories, currency, onChange, onFillAll }: {
  rows: Row[]
  categories: Category[]
  currency: string | undefined
  onChange: (index: number, change: Partial<Row>) => void
  onFillAll: (kind: Category['kind'], categoryId: number) => void
}) {
  const options = (kind: Category['kind']) => categories.filter((category) => category.kind === kind).map((category) => ({ value: category.id, label: category.name }))
  const open = rows.map((row, index) => ({ row, index })).filter(({ row }) => row.status === 'new' || row.status === 'recorded')
  const leftOut = rows.filter((row) => row.status !== 'new' && row.status !== 'recorded')
  const needs = (kind: Category['kind']) => open.some(({ row }) => row.include && row.category_id === null && (row.cents < 0) === (kind === 'expense'))

  return (
    <>
      <Section title="Por importar">
        {(needs('expense') || needs('income')) && (
          <div className="import-fill">
            {needs('expense') && <SelectRow label="Cargos sin categoría a" value={null} placeholder="Elige" options={options('expense')} onChange={(id) => onFillAll('expense', id)} />}
            {needs('income') && <SelectRow label="Abonos sin categoría a" value={null} placeholder="Elige" options={options('income')} onChange={(id) => onFillAll('income', id)} />}
          </div>
        )}
        {open.length === 0 && <p className="empty">Nada nuevo en este archivo.</p>}
        <ul className="import-lines">
          {open.map(({ row, index }) => (
            <li key={index} className={row.include ? undefined : 'is-off'}>
              <label className="import-check">
                <input type="checkbox" checked={row.include} onChange={(event) => onChange(index, { include: event.target.checked })} />
                <span className="import-text">
                  <span className="import-description">{row.description}</span>
                  <span className="import-sub">
                    {dayAndMonth(row.on)}
                    {row.status === 'recorded' && row.match !== null && ` · Parece el que registraste el ${dayAndMonth(row.match.on)}`}
                  </span>
                </span>
                <Money cents={Math.abs(row.cents)} currency={currency} sign={row.cents < 0 ? '−' : '+'} tone={row.cents < 0 ? undefined : 'libre'} />
              </label>
              {row.include && (
                <SelectRow
                  label={row.cents < 0 ? 'Gasto en' : 'Ingreso de'}
                  value={row.category_id} placeholder="Elige" options={options(row.cents < 0 ? 'expense' : 'income')}
                  onChange={(id) => onChange(index, { category_id: id })}
                />
              )}
            </li>
          ))}
        </ul>
      </Section>
      {leftOut.length > 0 && (
        <Section title="Se quedan fuera" small>
          <More summary={leftOut.length === 1 ? '1 movimiento' : `${leftOut.length} movimientos`}>
            <ul className="statement">
              {leftOut.map((row, index) => (
                <Line key={index} label={row.description} detail={`${dayAndMonth(row.on)} · ${LEFT_OUT[row.status as keyof typeof LEFT_OUT]}`} value={<Money cents={Math.abs(row.cents)} currency={currency} sign={row.cents < 0 ? '−' : '+'} />} />
              ))}
            </ul>
          </More>
        </Section>
      )}
    </>
  )
}

/** After the import: whether the app and the bank agree on the statement's last day. */
function Outcome({ result, account, closingCents, onAdjust }: { result: Result; account: Account; closingCents: number | null; onAdjust: (target: number) => void }) {
  const difference = closingCents === null || result.balance_cents === null ? null : closingCents - result.balance_cents
  return (
    <Section title={result.imported === 1 ? 'Importaste 1 movimiento' : `Importaste ${result.imported} movimientos`}>
      {result.balance_on !== null && result.balance_cents !== null && (
        <ul className="statement">
          <Line label={`Solvencia al ${dayAndMonth(result.balance_on)}`} value={<Money cents={result.balance_cents} currency={account.currency} />} />
          {closingCents !== null && <Line label="Tu banco dice" value={<Money cents={closingCents} currency={account.currency} />} />}
          {difference !== null && <Line label="Diferencia" value={difference === 0 ? 'Cuadra' : formatMoney(Math.abs(difference), account.currency)} total />}
        </ul>
      )}
      {difference !== null && difference !== 0 && (
        <>
          <p className="fine-print">Puede ser una comisión, un movimiento que falta o uno de más. Si el banco tiene razón, ajusta la diferencia y queda anotada.</p>
          <div className="head-actions"><button className="btn btn-secondary" type="button" onClick={() => onAdjust(account.balance_cents + difference)}>Ajustar la diferencia</button></div>
        </>
      )}
      <div className="head-actions"><button className="btn btn-secondary" type="button" onClick={() => navigate('/movimientos')}>Ver movimientos</button></div>
    </Section>
  )
}
