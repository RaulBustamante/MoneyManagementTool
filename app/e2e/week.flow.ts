import { day, expect, figure, press, settle, sheet, signUp, spent, test, toast, visit } from './support'

/** CIE-01 to CIE-06, APA-04: payday, the four steps of the close and the week kept as it was. */
test('registers the pay, gives it a destination and closes the week', async ({ page }) => {
  await signUp(page)
  const home = await settle(page, 0)
  await spent(page, home, { category: 'Comida fuera', cents: 50_000, on: day(-1), note: 'Salí tarde' })
  await spent(page, home, { category: 'Café', cents: 5_500, on: day(-1) })
  const go = (name: string | RegExp) => press(page, name)

  await page.goto('/hoy')
  await expect(page.getByText('Hoy cobras')).toBeVisible()
  await go('Registrar mi cobro')
  await sheet(page).getByRole('button', { name: 'Registrar $7,850' }).click()
  await expect(toast(page)).toContainText('Cobro registrado.')

  await go('Hacer el cierre')
  const bank = page.getByLabel(/^Banco Norte/)
  await expect(bank).toHaveValue('$11,645')
  await bank.click() // as a person does: what is typed replaces the balance that was there
  await page.keyboard.type('11610')
  await expect(bank).toHaveValue('11610')
  await page.getByLabel('Motivo').fill('Comisión')
  await go('Registrar el ajuste y seguir')

  // 7,850 of pay, minus 650 of internet and 900 of groceries, with the rules of level 1.
  await expect(page.getByRole('heading', { name: 'Cobraste $7,850. Dale destino.' })).toBeVisible()
  for (const part of ['$1,260', '$2,520', '$945', '$315']) await expect(page.getByText(part, { exact: true }).first()).toBeVisible()
  await go('Confirmar reparto')
  await expect(toast(page)).toContainText('Hoy pasa $2,520 a Colchón en tu banco.')

  await expect(page.getByRole('heading', { name: /^Tu semana/ })).toBeVisible()
  await expect(page.getByText('$2,895', { exact: true })).toBeVisible() // what was left before the pay
  await expect(page.getByText('90 % se fue en un solo lugar: Comida fuera.')).toBeVisible()
  await expect(page.getByText(/«Salí tarde»/)).toBeVisible()
  await expect(page.getByText('Te pasaste en Comida fuera ($200).')).toBeVisible()
  await go('Seguir')

  await go('Quedarme dentro de mi tope de Comida fuera')
  await go(/^Cerrar la semana/)
  await expect(toast(page)).toContainText(/Semana \d+ cerrada\./)
  await expect(page.getByText('Tu ajuste de esta semana:')).toBeVisible()
  // 11,610 in the bank, minus what is committed and the 4,095 that already have another destination.
  await expect(figure(page)).toHaveText('$5,965')

  await visit(page, 'Plan')
  await go(/^Semana \d+/)
  await expect(sheet(page).getByText('Te pasaste en Comida fuera ($200).')).toBeVisible()
})
