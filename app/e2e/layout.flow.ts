import { randomUUID } from 'node:crypto'
import AxeBuilder from '@axe-core/playwright'
import { call, day, expect, settle, signUp, spent, test } from './support'

const GUIDE = ['foto', 'libre', 'registrar', 'cierre', 'reparto', 'deudas', 'niveles', 'numeros', 'patrimonio', 'negocio', 'escenarios', 'practicas'].map((topic) => `/guia/${topic}`)
const SCREENS = ['/hoy', '/movimientos', '/compromisos', '/plan', '/numeros', '/importar', '/clientes', '/patrimonio', '/quiero', '/ajustes', '/cierre', '/guia', ...GUIDE]
const WIDTHS = [320, 390, 768, 900, 1180, 1440, 2560]

test.use({ reducedMotion: 'reduce' })

/** NFR-07, NFR-13 (TC-037, TC-058): every screen fits from 320 to 2560 px and can be read in both themes. */
test('fits every screen and passes the accessibility rules', async ({ page }) => {
  await signUp(page)
  const home = await settle(page, 0)
  // A bit of everything, so no section is empty: a card, a purchase to think about and a week to close.
  await spent(page, home, { category: 'Comida fuera', cents: 42_000, on: day(-1), note: 'Se nos hizo tarde' })
  await call(page, 'POST', `${home.url}/debts`, { type: 'credit_card', name: 'Tarjeta Oro', balance_cents: 894_000, cat: 68 })
  await call(page, 'POST', `${home.url}/wish-items`, { description: 'Audífonos para correr', amount_cents: 129_900, category_id: home.categoryId('Otro') })
  await call(page, 'POST', `${home.url}/pay-deposits`, { net_cents: 785_000, occurred_on: day(), client_uuid: randomUUID(), deductions: [] })
  await spent(page, home, { category: 'Comida fuera', cents: 35_000, on: day() })
  const problems: string[] = []

  for (const screen of SCREENS) {
    await page.goto(screen)
    await expect(page.locator('main h1').first()).toBeAttached()
    await page.waitForLoadState('networkidle')

    for (const width of WIDTHS) {
      await page.setViewportSize({ width, height: 900 })
      const over = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)
      if (over > 0) problems.push(`${screen} at ${width} px: ${over} px too wide`)
    }

    for (const [width, colorScheme] of [[390, 'light'], [390, 'dark'], [1440, 'light'], [1440, 'dark']] as const) {
      await page.setViewportSize({ width, height: 900 })
      await page.emulateMedia({ colorScheme })
      const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze()
      problems.push(...violations.flatMap(({ id, nodes }) => nodes.map((node) => `${screen} ${width} ${colorScheme}: ${id} ${node.target.join(' ')} ${node.any[0]?.message ?? ''}`)))
    }
  }

  expect(problems).toEqual([])
})
