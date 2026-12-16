import { expect, settle, signUp, test } from './support'

/** GUI-01, GUI-02: the guide opens from the screen it explains, reads in order and the manual downloads. */
test('opens the guide from a screen, follows its topics and downloads the manual', async ({ page }) => {
  await signUp(page)
  await settle(page, 3)
  const title = (name: string) => page.getByRole('heading', { name, level: 1 })

  await page.goto('/plan')
  await page.getByRole('link', { name: 'Cómo funciona' }).click()
  await expect(title('El reparto del cobro')).toBeVisible()
  // 60 % of the $3,000 left once the obligatory is out, as level 3 suggests.
  await expect(page.locator('.share-amount').getByText('$1,800', { exact: true })).toBeVisible()

  await page.getByRole('link', { name: /^Sigue/ }).click()
  await expect(title('Deudas y tarjetas')).toBeVisible()

  await page.goto('/guia')
  await expect(title('Guía')).toBeVisible()
  await page.getByRole('link', { name: /Los 8 niveles/ }).first().click()
  await expect(title('Los 8 niveles')).toBeVisible()
  await expect(page.getByText('Vas aquí')).toBeVisible()

  await page.goto('/guia/escenarios')
  await page.getByText('Me quedé sin ingreso').click()
  await expect(page.getByText('Mira tus días de respaldo en Números: es cuánto aguantas.')).toBeVisible()

  const manual = await page.request.get('/manual-solvencia.pdf')
  expect(manual.ok()).toBe(true)
  expect(manual.headers()['content-type']).toContain('application/pdf')
})
