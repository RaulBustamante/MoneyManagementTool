import { execFileSync } from 'node:child_process'
import { randomUUID } from 'node:crypto'
import { expect, test as base, type Page } from '@playwright/test'
import type { Ledger, Overview } from '../src/lib/types'

/** The day of these people decides their paydays and due dates (D-16); it is the one of the config. */
const TIMEZONE = 'America/Tijuana'
const DAY_MS = 86_400_000

/** Every flow also fails when the page breaks or the server does. */
export const test = base.extend<{ watch: void }>({
  watch: [async ({ page }, run) => {
    const problems: string[] = []
    page.on('pageerror', (error) => problems.push(error.message))
    page.on('response', (response) => {
      if (response.status() >= 500) problems.push(`${response.status()} ${response.url()}`)
    })
    await run()
    expect(problems).toEqual([])
  }, { auto: true }],
})

export { expect }

export const day = (offset = 0) => new Intl.DateTimeFormat('en-CA', { timeZone: TIMEZONE }).format(Date.now() + offset * DAY_MS)

/** 1 is Monday and 7 is Sunday, as the app counts them. */
export const weekday = (offset = 0) => new Date(`${day(offset)}T12:00:00Z`).getUTCDay() || 7

function artisan(...args: string[]): string {
  return execFileSync('php', ['artisan', ...args], { cwd: '../api', encoding: 'utf8' })
}

/** A new person, from the invitation to the door of the Foto de hoy. */
export async function signUp(page: Page): Promise<void> {
  const email = `persona-${randomUUID()}@example.com`
  const invitation = artisan('solvencia:invite', email).trim().split('\n').at(-1)?.trim() ?? ''
  artisan('cache:clear') // one address registers only a few people per hour, and here they all share it

  await page.goto('/invitacion')
  await page.getByLabel('Código de invitación').fill(invitation)
  await page.getByLabel('Tu nombre').fill('Persona de ejemplo')
  await page.getByLabel('Correo').fill(email)
  await page.getByLabel('Contraseña').fill('una frase larga de ejemplo')
  await page.getByRole('button', { name: 'Crear mi cuenta' }).click()
  await expect(page.getByRole('heading', { name: 'Empecemos con tu Foto de hoy' })).toBeVisible()
}

/** The API with the session of the page, to prepare what a flow is not about. */
export async function call<T = unknown>(page: Page, method: string, path: string, body?: unknown): Promise<T> {
  return page.evaluate(async (asked): Promise<T> => {
    const token = /(?:^|; )XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1] ?? ''
    const response = await fetch(asked.path, {
      method: asked.method, credentials: 'same-origin', referrerPolicy: 'same-origin',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token) },
      body: asked.body === undefined ? undefined : JSON.stringify(asked.body),
    })
    if (!response.ok) throw new Error(`${asked.method} ${asked.path}: ${response.status} ${await response.text()}`)
    return response.json() as Promise<T>
  }, { method, path, body })
}

export interface Home {
  /** Path of the personal ledger in the API. */
  url: string
  bankId: number
  categoryId: (name: string) => number
}

/**
 * The same made-up finances for every flow: $4,350 to live on, $9,500 apart, $650 of internet due
 * tomorrow, $900 a week of groceries and a cap of $300 for eating out.
 */
export async function settle(page: Page, payInDays: number): Promise<Home> {
  const { data: ledgers } = await call<{ data: Ledger[] }>(page, 'GET', '/api/ledgers')
  const url = `/api/ledgers/${ledgers.find((ledger) => ledger.type === 'personal')?.id}`
  await call(page, 'POST', `${url}/accounts`, { type: 'debit', name: 'Banco Norte', balance_cents: 435_000, for_living: true, liquid: true })
  await call(page, 'POST', `${url}/accounts`, { type: 'savings', name: 'Colchón', balance_cents: 950_000, for_living: false, liquid: true })
  const { accounts, categories } = await overviewOf(page, url)
  const home: Home = { url, bankId: idOf(accounts, 'Banco Norte'), categoryId: (name) => idOf(categories, name) }

  await call(page, 'PUT', `${url}/pay-schedule`, { weekday: weekday(payInDays), expected_net_cents: 785_000, account_id: home.bankId })
  await call(page, 'POST', `${url}/scheduled-payments`, { name: 'Internet', amount_cents: 65_000, due_on: day(1), essential: true, recurrence: 'monthly' })
  await call(page, 'PATCH', `${url}/categories/${home.categoryId('Súper')}`, { weekly_budget_cents: 90_000 })
  await call(page, 'PATCH', `${url}/categories/${home.categoryId('Comida fuera')}`, { weekly_cap_cents: 30_000 })
  await call(page, 'PATCH', url, { setup_completed: true })
  return home
}

export async function spent(page: Page, home: Home, expense: { category: string; cents: number; on: string; note?: string }): Promise<void> {
  await call(page, 'POST', `${home.url}/expenses`, {
    account_id: home.bankId, category_id: home.categoryId(expense.category), amount_cents: expense.cents, occurred_on: expense.on,
    planned: false, note: expense.note ?? null, client_uuid: randomUUID(),
  })
}

export async function overviewOf(page: Page, url: string): Promise<Overview> {
  return (await call<{ data: Overview }>(page, 'GET', `${url}/overview`)).data
}

function idOf(items: readonly { id: number; name: string }[], name: string): number {
  const found = items.find((item) => item.name === name)
  if (found === undefined) throw new Error(`There is no "${name}".`)
  return found.id
}

export const sheet = (page: Page) => page.getByRole('dialog')

/** The figure of Hoy. */
export const figure = (page: Page) => page.locator('.hero-amount')

export const toast = (page: Page) => page.locator('.toast')

/** A button of the screen, with its whole name or a pattern. */
export const press = (page: Page, name: string | RegExp) => page.getByRole('button', { name, exact: true }).click()

/** The menu of the phone has buttons and the one of the PC has links. */
export const visit = (page: Page, section: string) => page.getByRole('navigation', { name: 'Secciones' }).getByText(section, { exact: true }).click()

/** MOV-01: open, choose the category and register. The amount is already focused. */
export async function record(page: Page, pesos: string, category: string): Promise<void> {
  await press(page, 'Registrar')
  await expect(sheet(page).getByLabel('Monto en pesos')).toBeFocused()
  await page.keyboard.type(pesos)
  await sheet(page).getByRole('button', { name: category, exact: true }).click()
  await sheet(page).getByRole('button', { name: `Registrar $${pesos}`, exact: true }).click()
  await expect(sheet(page)).toBeHidden()
}
