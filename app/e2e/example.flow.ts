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

  await note.getByRole('button', { name: 'Borrarlos' }).click()
  await sheet(page).getByRole('button', { name: 'Borrar y empezar mi Foto de hoy' }).click()
  await expect(page.getByRole('heading', { name: 'Empecemos con tu Foto de hoy' })).toBeVisible()
  await expect(page.getByRole('note')).toHaveCount(0)
})
