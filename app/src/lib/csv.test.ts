import { describe, expect, it } from 'vitest'
import { closingBalance, decode, forCard, parseCents, parseDay, readStatement, toLines } from './csv'

describe('parseCents', () => {
  it.each([
    ['$1,234.56', 123456], ['-1234.5', -123450], ['(300.00)', -30000], ['1.234,56', 123456],
    ['300.00-', -30000], ['+45', 4500], ['MXN 12.30', 1230], ['', null], ['N/A', null], ['1,234', 123400],
  ])('reads %s', (value, cents) => {
    expect(parseCents(value)).toBe(cents)
  })
})

describe('parseDay', () => {
  it.each([
    ['15/12/2026', 'dmy', '2026-12-15'], ['2026-12-15', 'dmy', '2026-12-15'], ['15-DIC-2026', 'dmy', '2026-12-15'],
    ['15 dic 26', 'dmy', '2026-12-15'], ['12/15/2026', 'mdy', '2026-12-15'], ['31/02/2026', 'dmy', null], ['Total', 'dmy', null],
  ] as const)('reads %s', (value, order, day) => {
    expect(parseDay(value, order)).toBe(day)
  })
})

describe('readStatement', () => {
  it('skips the bank preamble and reads charges and deposits in their own columns', () => {
    const { lines } = readStatement([
      'BANCO DE EJEMPLO',
      'Cuenta: ****1234',
      'Fecha,Descripción,Cargo,Abono,Saldo',
      '01/12/2026,SALDO INICIAL,,,"4,000.00"',
      '05/12/2026,"WALMART, SUPERCENTER","850.00",,"3,150.00"',
      '10/12/2026,SPEI RECIBIDO,,"2,000.00","5,150.00"',
    ].join('\r\n'))

    expect(lines).toEqual([
      { on: '2026-12-05', description: 'WALMART, SUPERCENTER', cents: -85000, balance_cents: 315000 },
      { on: '2026-12-10', description: 'SPEI RECIBIDO', cents: 200000, balance_cents: 515000 },
    ])
    expect(closingBalance(lines)).toEqual({ on: '2026-12-10', cents: 515000 })
  })

  it('reads semicolons, month names and a decimal comma', () => {
    const { lines } = readStatement('Fecha;Concepto;Importe\n15-DIC-2026;OXXO;-45,00\n16-DIC-2026;Devolución;120,50\n')

    expect(lines.map((line) => [line.on, line.description, line.cents])).toEqual([
      ['2026-12-15', 'OXXO', -4500], ['2026-12-16', 'Devolución', 12050],
    ])
  })

  it('takes "Fecha de cargo" as a date and reads the charges of a card as money out', () => {
    const { table, mapping, lines } = readStatement([
      'Fecha de operación,Fecha de cargo,Referencia,Descripción,Importe',
      '03/12/2026,05/12/2026,000123,RESTAURANTE,320.00',
      '04/12/2026,06/12/2026,000124,LIBRERIA,150.00',
      '08/12/2026,08/12/2026,000125,SU PAGO GRACIAS,-500.00',
    ].join('\n'))

    expect(mapping).toMatchObject({ date: 0, description: 3, amount: 4, mode: 'signed' })
    const card = toLines(table, forCard(mapping, lines))
    expect(card.map((line) => [line.description, line.cents])).toEqual([['RESTAURANTE', -32000], ['LIBRERIA', -15000], ['SU PAGO GRACIAS', 50000]])
  })
})

it('decodes a file saved in Windows-1252', () => {
  const bytes = Uint8Array.from('Descripción', (char) => char.charCodeAt(0))
  expect(decode(bytes.buffer)).toBe('Descripción')
})
