import { call, expect, figure, overviewOf, record, settle, signUp, test, toast, visit } from './support'

/** OFF-01, OFF-02 (TC-031, TC-056): airplane mode, two expenses and back without repeating any. */
test('opens without a network and sends once what was recorded', async ({ page, context }) => {
  await signUp(page)
  const home = await settle(page, 3)
  await page.goto('/hoy')
  // 4,350 in the bank, minus 650 of internet and 900 of groceries.
  await expect(figure(page)).toHaveText('$2,800')
  await page.evaluate(() => navigator.serviceWorker.ready.then(() => null))

  await context.setOffline(true)
  await page.reload()
  await expect(page.getByText(/^Sin conexión\. Ves tus datos/)).toBeVisible()
  await expect(figure(page)).toHaveText('$2,800')

  await record(page, '55', 'Café')
  await expect(toast(page)).toContainText('Guardado sin conexión. Te quedan $2,745 libres')
  await record(page, '340', 'Súper')
  await expect(figure(page)).toHaveText('$2,745') // groceries were already set aside
  await expect(page.getByText(/2 gastos se envían solos al volver la red/)).toBeVisible()

  // Closing the app does not lose them.
  await page.reload()
  await expect(figure(page)).toHaveText('$2,745')
  await visit(page, 'Movimientos')
  await expect(page.getByRole('heading', { name: 'Por enviar' })).toBeVisible()

  await context.setOffline(false)
  await expect(page.getByRole('heading', { name: 'Por enviar' })).toBeHidden({ timeout: 45_000 })
  await expect(page.getByText(/^Sin conexión/)).toHaveCount(0)
  await visit(page, 'Hoy')
  await expect(figure(page)).toHaveText('$2,745')

  const { data: movements } = await call<{ data: { type: string; amount_cents: number }[] }>(page, 'GET', `${home.url}/transactions?filter=all`)
  expect(movements.filter((movement) => movement.type === 'expense').map((movement) => movement.amount_cents).sort()).toEqual([34_000, 5_500])
  expect((await overviewOf(page, home.url)).free?.free_cents).toBe(274_500)
})
