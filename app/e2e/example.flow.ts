import { expect, press, sheet, signUp, test, visit } from './support'

/** 4.1, 4.3: four made-up weeks to look around, then erased with one tap to start for real. */
test('shows the app with example weeks and erases them to start the Foto de hoy', async ({ page }) => {
  await signUp(page)

  await press(page, 'Ver primero con datos de ejemplo')
  const note = page.getByRole('note').filter({ hasText: 'Estás viendo datos de ejemplo.' })
  await expect(note).toBeVisible({ timeout: 30_000 })

  await visit(page, 'Plan')
  const baseline = page.locator('section').filter({ has: page.getByRole('heading', { name: 'Contra tu inicio' }) })
  await expect(baseline).toBeVisible()
  // The same weeks on any day: 1,519 a week without a plan at the start and 950 in the last two.
  await expect(baseline.getByText('Gastas 37 % menos sin planear que al empezar. La meta era 30 % menos: ya la pasaste.')).toBeVisible()
  await expect(baseline.getByText('$1,519', { exact: true })).toBeVisible()
  await expect(baseline.getByText('$950', { exact: true })).toBeVisible()
  await expect(page.locator('section').filter({ has: page.getByRole('heading', { name: 'Semanas cerradas' }) }).getByText(/^Semana \d+$/)).toHaveCount(4)

  // 5.1: the month as statements, and the months before it.
  await press(page, 'Ver tus números')
  await expect(page.getByRole('heading', { name: 'Tus números', level: 1 })).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Estado de resultados' })).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Flujo de efectivo' })).toBeVisible()
  await expect(page.getByRole('heading', { name: /^Patrimonio al / })).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Tu historia' })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Mes siguiente' })).toBeDisabled()
  const previous = page.getByRole('button', { name: 'Mes anterior' })
  if (await previous.isEnabled()) {
    await previous.click()
    await expect(page.getByRole('button', { name: 'Mes siguiente' })).toBeEnabled()
  }
  await page.locator('.screen-head').getByRole('button', { name: 'Plan' }).click()
  await expect(page.getByRole('heading', { name: 'Tu plan' })).toBeVisible()

  // 5.2: a bank statement in CSV, with the bank's preamble, brought in without typing it.
  await visit(page, 'Movimientos')
  await press(page, 'Importar estado de cuenta')
  await expect(page.getByRole('heading', { name: 'Importar estado de cuenta', level: 1 })).toBeVisible()
  const day = (back: number) => new Date(Date.now() - back * 86_400_000).toISOString().slice(0, 10).split('-').reverse().join('/')
  const csv = ['BANCO DE EJEMPLO', 'Fecha,Descripción,Cargo,Abono,Saldo', `${day(2)},FARMACIA DEL CENTRO,"123.45",,`, `${day(1)},"CAFE, LA ESQUINA","67.89",,`].join('\n')
  await page.locator('input[type="file"]').setInputFiles({ name: 'estado.csv', mimeType: 'text/csv', buffer: Buffer.from(csv) })
  await expect(page.getByText('FARMACIA DEL CENTRO')).toBeVisible()
  await page.getByLabel('Cargos sin categoría a').selectOption({ label: 'Café' })
  await press(page, 'Importar 2 movimientos')
  await expect(page.getByRole('heading', { name: 'Importaste 2 movimientos' })).toBeVisible()

  await note.getByRole('button', { name: 'Borrarlos' }).click()
  await sheet(page).getByRole('button', { name: 'Borrar y empezar mi Foto de hoy' }).click()
  await expect(page.getByRole('heading', { name: 'Empecemos con tu Foto de hoy' })).toBeVisible()
  await expect(page.getByRole('note')).toHaveCount(0)
})
