import { day, expect, figure, press, record, sheet, signUp, test, toast, weekday } from './support'

/** ONB-01, MOV-01, ALC-01, ALC-02, ALC-03: from the invitation to the first decision. */
test('starts with the Foto de hoy, records an expense and thinks a purchase over', async ({ page }) => {
  await signUp(page)
  const save = async (name: string) => {
    await sheet(page).getByRole('button', { name, exact: true }).click()
    await expect(sheet(page)).toBeHidden()
  }
  const open = (name: string | RegExp) => press(page, name)
  const write = (label: string, value: string) => sheet(page).getByLabel(label).fill(value)

  await open('Empezar')
  await open(/La cuenta donde te pagan/)
  await write('Cuánto tiene hoy', '4350')
  await write('Nombre', 'Banco Norte')
  await save('Agregar cuenta')
  await open(/Día y monto/)
  await write('Cuánto te llega cada semana, en pesos', '7850')
  await sheet(page).getByLabel('Te pagan cada').selectOption(String(weekday(2)))
  await save('Guardar')
  await open('Seguir')

  await open('Agregar otra cuenta')
  await write('Cuánto tiene hoy', '9500')
  await sheet(page).getByLabel('Tipo', { exact: true }).selectOption('savings')
  await write('Nombre', 'Colchón')
  await save('Agregar cuenta')
  await open('Seguir')

  await open('Agregar una deuda')
  await write('Cuánto debes hoy', '8940')
  await write('Nombre', 'Tarjeta Oro')
  await sheet(page).getByText('Tasa, acreedor y más').click()
  await write('CAT', '68')
  await save('Agregar deuda')
  await open(/Tarjeta Oro/)
  await write('Fecha de corte', day(-10))
  await write('Fecha límite de pago', day(1))
  await write('Saldo al corte', '6250')
  await write('Pago para no generar intereses', '6250')
  await write('Cuánto voy a pagar', '1250')
  await save('Guardar estado')
  await open('Seguir')

  await open('Agregar un pago')
  await write('Monto en pesos', '650')
  await write('Qué es', 'Internet')
  await write('Vence', day(1))
  await sheet(page).getByLabel('Se repite').selectOption('monthly')
  await save('Guardar')
  await open('Seguir')

  await page.getByLabel('Súper').fill('900')
  await open('Ver cuánto tengo libre')
  // 4,350 in the bank, minus 650 of internet, 1,250 of the card and 900 of groceries.
  await expect(figure(page)).toHaveText('$1,550')

  await record(page, '55', 'Café')
  await expect(toast(page)).toContainText('Te quedan $1,495 libres')
  await expect(figure(page)).toHaveText('$1,495')

  await open('¿Me alcanza?')
  await write('Cuánto cuesta, en pesos', '380')
  await sheet(page).getByRole('button', { name: 'Comida fuera', exact: true }).click()
  await expect(sheet(page).getByText('$1,115')).toBeVisible()
  await sheet(page).getByRole('button', { name: 'Lo pienso 24 horas' }).click()
  await write('Qué es', 'Tenis')
  await save('Pensarlo 24 horas')
  await expect(figure(page)).toHaveText('$1,495')

  await open('Ver lista')
  await expect(page.getByRole('heading', { name: 'Lo quiero comprar', level: 1 })).toBeVisible()
  await open(/^Tenis/)
  await save('Ya no lo quiero')
  await expect(page.getByText(/Pensarlo un día te dejó/)).toContainText('$380')
})
