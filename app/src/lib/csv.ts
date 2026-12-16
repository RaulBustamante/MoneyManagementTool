/**
 * IMP-01: a bank statement read in the browser. The file never travels; only the lines the person
 * sees (date, description, amount) go to the app.
 */

export type AmountMode = 'split' | 'signed' | 'inverted'

export interface Mapping {
  date: number
  description: number
  /** One column with the amount: 'signed' keeps its sign, 'inverted' reads charges as positive. */
  amount: number
  charge: number
  credit: number
  balance: number
  mode: AmountMode
}

export interface Table {
  header: string[]
  rows: string[][]
}

export interface StatementLine {
  on: string
  description: string
  /** Money in is positive; money out, or a card charge, negative. */
  cents: number
  balance_cents: number | null
}

const MONTHS: Record<string, number> = {
  ene: 1, jan: 1, feb: 2, mar: 3, abr: 4, apr: 4, may: 5, jun: 6, jul: 7, ago: 8, aug: 8,
  sep: 9, set: 9, oct: 10, nov: 11, dic: 12, dec: 12,
}

const plain = (text: string) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim()

/** Banks still export in Windows-1252; UTF-8 is tried first. */
export function decode(bytes: BufferSource): string {
  try {
    return new TextDecoder('utf-8', { fatal: true }).decode(bytes).replace(/^﻿/, '')
  } catch {
    return new TextDecoder('windows-1252').decode(bytes)
  }
}

export function parseCsv(text: string): string[][] {
  const delimiter = guessDelimiter(text)
  const rows: string[][] = []
  let row: string[] = []
  let cell = ''
  let quoted = false
  const endRow = () => {
    row.push(cell.trim())
    if (row.some((value) => value !== '')) rows.push(row)
    row = []
    cell = ''
  }
  for (let index = 0; index < text.length; index++) {
    const char = text[index]
    if (quoted) {
      if (char !== '"') cell += char
      else if (text[index + 1] === '"') {
        cell += '"'
        index++
      } else quoted = false
    } else if (char === '"' && cell.trim() === '') {
      quoted = true
      cell = ''
    } else if (char === delimiter) {
      row.push(cell.trim())
      cell = ''
    } else if (char === '\n' || char === '\r') {
      if (char === '\r' && text[index + 1] === '\n') index++
      endRow()
    } else cell += char
  }
  endRow()
  return rows
}

function guessDelimiter(text: string): string {
  const sample = text.split(/\r?\n/).slice(0, 30).join('\n').replace(/"[^"]*"/g, '')
  return [',', ';', '\t', '|'].map((delimiter) => ({ delimiter, count: sample.split(delimiter).length }))
    .sort((a, b) => b.count - a.count)[0].delimiter
}

/** Statements often start with the bank's name and the period: the header is the first row that names a date. */
export function toTable(rows: string[][]): Table {
  const index = rows.slice(0, 20).findIndex((row) => row.some((cell) => /^(fecha|date)\b/.test(plain(cell))))
  if (index === -1) {
    const width = Math.max(0, ...rows.map((row) => row.length))
    return { header: Array.from({ length: width }, (_, column) => `Columna ${column + 1}`), rows }
  }
  return { header: rows[index].map((cell, column) => cell || `Columna ${column + 1}`), rows: rows.slice(index + 1) }
}

export function guessMapping(table: Table): Mapping {
  const names = table.header.map(plain)
  const taken: number[] = []
  // Patterns go from the best name to the weakest; "Fecha de cargo" is a date, never the charges.
  const find = (...patterns: RegExp[]) => {
    for (const pattern of patterns) {
      const found = names.findIndex((name, column) => !taken.includes(column) && (pattern.source.startsWith('^(fecha') || !/^(fecha|date)/.test(name)) && pattern.test(name))
      if (found !== -1) {
        taken.push(found)
        return found
      }
    }
    return -1
  }
  let date = find(/^(fecha|date|dia)/)
  if (date === -1) date = mostly(table, (value) => parseDay(value, 'dmy') !== null)
  if (date !== -1 && !taken.includes(date)) taken.push(date)
  const balance = find(/saldo|balance/)
  const charge = find(/cargo|retiro|debito|debit|withdraw|salida|egreso/)
  const credit = find(/abono|deposito|credito|credit|deposit|entrada|ingreso/)
  let amount = find(/importe|monto|amount|cantidad|valor/)
  let description = find(/descripcion|concepto|description|detalle|leyenda/, /movimiento|establecimiento|comercio/, /referencia/)

  if (amount === -1 && (charge === -1 || credit === -1)) amount = charge !== -1 ? charge : credit !== -1 ? credit : mostly(table, (value) => parseCents(value) !== null, taken)
  if (description === -1) description = longestText(table, [...taken, amount])
  const mode: AmountMode = charge !== -1 && credit !== -1 ? 'split' : amount === charge && charge !== -1 ? 'inverted' : 'signed'
  return { date, description, amount, charge, credit, balance, mode }
}

/** The column where most values pass a test. */
function mostly(table: Table, test: (value: string) => boolean, skip: number[] = []): number {
  const width = table.header.length
  let best = -1
  let bestCount = 0
  for (let column = 0; column < width; column++) {
    if (skip.includes(column)) continue
    const count = table.rows.filter((row) => test(row[column] ?? '')).length
    if (count > bestCount) {
      best = column
      bestCount = count
    }
  }
  return bestCount * 2 >= table.rows.length ? best : -1
}

function longestText(table: Table, skip: number[]): number {
  let best = -1
  let bestLength = 0
  table.header.forEach((_, column) => {
    if (skip.includes(column)) return
    const length = table.rows.reduce((total, row) => total + (/[a-z]/i.test(row[column] ?? '') ? (row[column] ?? '').length : 0), 0)
    if (length > bestLength) {
      best = column
      bestLength = length
    }
  })
  return best
}

/** Mexico writes day first; a file that has a 13th in the second place is month first. */
export function dayOrder(values: string[]): 'dmy' | 'mdy' {
  for (const value of values) {
    const match = /^(\d{1,2})[/.-](\d{1,2})[/.-]\d{2,4}/.exec(value.trim())
    if (match === null) continue
    if (Number(match[1]) > 12) return 'dmy'
    if (Number(match[2]) > 12) return 'mdy'
  }
  return 'dmy'
}

/** "15/12/2026", "2026-12-15", "15-DIC-2026" or "15 dic 26" to "2026-12-15". */
export function parseDay(value: string, order: 'dmy' | 'mdy'): string | null {
  const text = plain(value)
  let year: number
  let month: number
  let day: number
  let match = /^(\d{4})[/.-](\d{1,2})[/.-](\d{1,2})\b/.exec(text)
  if (match !== null) [year, month, day] = [Number(match[1]), Number(match[2]), Number(match[3])]
  else if ((match = /^(\d{1,2})[/. -]([a-z]{3,4})\.?[/. -](\d{2,4})\b/.exec(text)) !== null) {
    const name = MONTHS[match[2].slice(0, 3)]
    if (name === undefined) return null
    ;[day, month, year] = [Number(match[1]), name, Number(match[3])]
  } else if ((match = /^(\d{1,2})[/.-](\d{1,2})[/.-](\d{2,4})\b/.exec(text)) !== null) {
    const [first, second] = [Number(match[1]), Number(match[2])]
    ;[day, month, year] = order === 'dmy' ? [first, second, Number(match[3])] : [second, first, Number(match[3])]
  } else return null
  if (year < 100) year += 2000
  const date = new Date(Date.UTC(year, month - 1, day))
  if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) return null
  return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
}

/** "$1,234.56", "-1234.56", "(300.00)", "1.234,56" or "300.00-" to cents; null when it is not money. */
export function parseCents(value: string): number | null {
  let text = value.replace(/\s|\$|mxn|usd|m\.n\./gi, '')
  let negative = false
  if (/^\(.*\)$/.test(text)) {
    negative = true
    text = text.slice(1, -1)
  }
  if (text.endsWith('-')) {
    negative = !negative
    text = text.slice(0, -1)
  }
  if (text.startsWith('-')) {
    negative = !negative
    text = text.slice(1)
  } else if (text.startsWith('+')) text = text.slice(1)
  text = /,\d{1,2}$/.test(text) && !/\.\d{1,2}$/.test(text) ? text.replace(/\./g, '').replace(',', '.') : text.replace(/,/g, '')
  const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(text)
  if (match === null) return null
  const cents = Number(match[1]) * 100 + Number((match[2] ?? '0').padEnd(2, '0'))
  return negative ? -cents : cents
}

export function toLines(table: Table, mapping: Mapping): StatementLine[] {
  const order = dayOrder(table.rows.map((row) => row[mapping.date] ?? ''))
  const lines: StatementLine[] = []
  for (const row of table.rows) {
    const on = parseDay(row[mapping.date] ?? '', order)
    if (on === null) continue
    let cents: number | null
    if (mapping.mode === 'split') {
      const out = parseCents(row[mapping.charge] ?? '')
      const income = parseCents(row[mapping.credit] ?? '')
      cents = out === null && income === null ? null : Math.abs(income ?? 0) - Math.abs(out ?? 0)
    } else {
      const amount = parseCents(row[mapping.amount] ?? '')
      cents = amount === null ? null : mapping.mode === 'inverted' ? -amount : amount
    }
    if (cents === null || cents === 0) continue
    const description = (row[mapping.description] ?? '').replace(/\s+/g, ' ').trim().slice(0, 140)
    lines.push({ on, description: description === '' ? 'Sin descripción' : description, cents, balance_cents: mapping.balance === -1 ? null : parseCents(row[mapping.balance] ?? '') })
  }
  return lines
}

/** The bank's balance on the statement's last day, when the file brings a balance column. */
export function closingBalance(lines: StatementLine[]): { on: string; cents: number } | null {
  const withBalance = lines.filter((line) => line.balance_cents !== null)
  if (withBalance.length === 0) return null
  const ascending = withBalance[0].on <= withBalance[withBalance.length - 1].on
  const last = ascending ? withBalance[withBalance.length - 1] : withBalance[0]
  return { on: last.on, cents: last.balance_cents ?? 0 }
}

/** Card statements usually list charges as positive: when most lines are, they are read as charges. */
export function forCard(mapping: Mapping, lines: StatementLine[]): Mapping {
  if (mapping.mode !== 'signed') return mapping
  const positive = lines.filter((line) => line.cents > 0).length
  return positive * 2 > lines.length ? { ...mapping, mode: 'inverted' } : mapping
}

/** Everything in one step, as the screen needs it. */
export function readStatement(text: string): { table: Table; mapping: Mapping; lines: StatementLine[] } {
  const table = toTable(parseCsv(text))
  const mapping = guessMapping(table)
  return { table, mapping, lines: mapping.date === -1 ? [] : toLines(table, mapping) }
}
