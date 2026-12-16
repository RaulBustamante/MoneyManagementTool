import { expect, press, settle, sheet, signUp, test } from './support'

/** INV-01 to INV-05: the Afore at its value of today, a wealth goal and the simulator, apart from the records. */
test('follows the Afore at its value, a wealth goal and the simulator', async ({ page }) => {
  await signUp(page)
  await settle(page, 3)
  const write = (label: string, value: string) => sheet(page).getByLabel(label).fill(value)
  const save = async (name: string) => {
    await sheet(page).getByRole('button', { name, exact: true }).click()
    await expect(sheet(page)).toBeHidden()
  }
  const section = (title: string) => page.locator('section').filter({ has: page.getByRole('heading', { name: title, exact: true }) })

  await page.goto('/plan')
  await press(page, 'Ver tu patrimonio')
  await expect(page.getByRole('heading', { name: 'Patrimonio', level: 1 })).toBeVisible()

  const longTerm = section('Inversiones, retiro y vivienda')
  await longTerm.getByRole('button', { name: 'Agregar', exact: true }).click()
  await write('Cuánto tiene hoy', '100000')
  await write('Nombre', 'Afore')
  await sheet(page).getByLabel('Es deducible').check()
  await save('Agregar cuenta')
  await longTerm.getByRole('button', { name: /Afore/ }).click()
  await write('Valor de hoy', '110000')
  await save('Guardar el valor')
  await expect(longTerm.getByText(/Rinde \+10 %/)).toBeVisible()

  const goals = section('Metas de patrimonio')
  await goals.getByRole('button', { name: 'Nueva meta', exact: true }).click()
  await write('Qué quieres comprar', 'Enganche del terreno')
  await write('Cuánto necesitas', '50000')
  await sheet(page).getByLabel('Dónde lo guardas').selectOption({ label: 'Colchón' })
  await save('Guardar meta')
  await expect(goals.getByText('Enganche del terreno')).toBeVisible()

  const simulator = section('Simulador de interés compuesto')
  await expect(simulator.getByText(/^Hipotético/)).toBeVisible()
  await simulator.getByLabel('Pones cada mes').fill('1000')
  await expect(simulator.getByText('En 10 años tendrías')).toBeVisible()
})
