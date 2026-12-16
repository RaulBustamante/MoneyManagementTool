---
type: uat
project: solvencia
status: entregas-1-y-2-y-fase-2-por-confirmar
updated: 2026-12-16
---

# UAT Checklist: Solvencia

Estado: ⬜ sin probar · 🧪 pasa con datos ficticios (prueba automática o recorrido en el CI) y falta que el dueño lo confirme · ✅ pasa · ❌ falla · ⏸️ bloqueado. **Ninguna entrega se libera con un caso crítico en falla.**
Los casos de cálculo se automatizan además como pruebas (Pest y Vitest); aquí el dueño los confirma con la app real. **La UAT no detiene el código** (decisión del dueño, 16-dic): cada entrega sale con sus pruebas automáticas en verde y el dueño confirma los casos cuando los aplica.

## Criterios de aceptación

| Criterio | Medida | Quién firma |
|---|---|---|
| Las cifras son confiables | Todos los casos de "Motor y reglas" en ✅; conciliación del primer cierre real con diferencia ≤ $50 | Dueño |
| Capturar no cuesta | TC-010 en ✅ (≤ 3 toques y ≤ 10 s) | Dueño |
| Decidir es instantáneo | TC-013 en ✅ (< 200 ms) | Dueño |
| Es seguro | Todos los casos de "Seguridad" en ✅ antes de cargar datos reales | Dueño |
| El repo no expone nada | TC-036 en ✅ antes de cada push | Claude Code |

## Motor y reglas

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-001 | Libre básico (RN-02) | Cuentas para vivir $6,000; pagos $950 (internet y préstamo); tarjeta con pago pendiente $1,250 y apartado $0; esencial $1,400; apartado de abono extra $800 | Libre = $1,600 y el desglose muestra cada renglón | Sí | E1 | 🧪 |
| TC-002 | Crédito por nómina (RN-06) | Cobro neto $7,850 con descuento de $520 (capital $420; interés con IVA $100) | No resta del Libre; ingreso por sueldo $8,370; la deuda baja $420; gasto Intereses $100; el compromiso del día queda pagado | Sí | E1 | 🧪 |
| TC-003 | Vence el día del cobro (RN-09) | Pago de $650 que vence el mismo jueves de cobro | Resta del Libre del ciclo que termina, no del siguiente | Sí | E1 | 🧪 |
| TC-004 | Compra con tarjeta después del corte (RN-02, RN-05) | Estado pendiente de $1,250 que vence antes del cobro; comida fuera $500 con tarjeta después del corte; después pagar el estado y $500 más | La compra baja el Libre $500 (reserva = $1,250 + $500); el gasto cuenta una vez. Los pagos no mueven el Libre y el apartado queda en $0 | Sí | E1 | 🧪 |
| TC-005 | Esencial reservado | Súper $640 con $900 reservados; luego otro súper de $400 | El primero no mueve el Libre; el segundo lo baja $140 | Sí | E1 | 🧪 |
| TC-006 | Prestación por cobrar (RN-03, PRE-01) | Aguinaldo esperado para el viernes | El Libre no cambia hasta registrar el depósito; al recibirlo es ingreso | Sí | E1 | 🧪 |
| TC-007 | Préstamo recibido (RN-04, MOV-04) | Préstamo de $3,000 depositado | Suben efectivo y pasivo; no aparece como ingreso; su primera cuota entra a la agenda | No | E1 | 🧪 |
| TC-008 | Abono a préstamo (RN-07) | Abono de $1,000: capital $800, interés $172.41, IVA $27.59 | La deuda baja $800; gastos de interés e IVA por $200 | Sí | E1 | 🧪 |
| TC-009 | Retiro de dueño (RN-08, RN-21) | Retirar $1,800 del negocio | Negocio: caja −$1,800 y Retiros del dueño +$1,800, utilidad sin cambio. Personal: +$1,800 como "Retiro de mi negocio". Las dos transacciones comparten grupo | Sí | E1 | 🧪 |
| TC-010 | Registrar en ≤ 3 toques (MOV-01) | Desde Hoy: + Registrar → (teclear 55) → Café → Registrar $55, con cronómetro | 3 toques y ≤ 10 s, con el aviso "Te quedan…" | Sí | E1 | 🧪 |
| TC-011 | Planeado por defecto (RN-13) | Súper; comida fuera dentro del tope; comida fuera pasado el tope; café | Planeado, planeado, improvisado, improvisado | No | E1 | 🧪 |
| TC-012 | Apartar más de lo libre (RN-12) | Libre $800; "Mejor lo aparto" sobre una compra de $4,000 | Se apartan $800 y el mensaje lo explica | No | E1 | 🧪 |
| TC-013 | ¿Me alcanza? (ALC-01) | $380 de comida fuera con Libre $1,600 y tope restante $500, en 4G | "Te quedarían $1,220" y "$120 para comida fuera", en < 200 ms | Sí | E1 | 🧪 |
| TC-014 | Libre negativo (MOT-03) | Saldos que dejan −$550 | "Te faltan $550…" en coral con una jugada sugerida | No | E1 | 🧪 |
| TC-015 | Inicio de ciclo (RN-09) | Jueves de cobro, sin el depósito registrado; después registrarlo | Antes: "Hoy cobras" con el Libre del ciclo que termina. Después: empieza el ciclo nuevo | Sí | E1 | 🧪 |
| TC-016 | Cobro movido (MOT-05) | Cobro adelantado a miércoles | El ciclo y el Libre usan la nueva fecha | No | E1 | 🧪 |
| TC-017 | Movimiento en USD (RN-10) | Gasto de USD 20 con tipo 18.20 | Se guardan $364, el tipo, la fecha y la fuente | No | E1 | 🧪 |
| TC-018 | Anular un gasto (RN-18) | Anular un gasto en débito | Deja de contar en todo y queda en la bitácora con motivo | No | E1 | 🧪 |
| TC-019 | Totales calculados (RN-19) | Editar el monto de un gasto de hace 3 días | El Libre y los topes se recalculan solos | Sí | E1 | 🧪 |
| TC-041 | Estado de tarjeta con compras apartadas (RN-02) | Compra de $500 con tarjeta el 14-dic (apartado $500); el estado del 3-ene trae un pago de $1,250 que la incluye y vence antes del cobro | El Libre resta $1,250, no $1,750. Al pagar $1,250, el apartado queda en $0 | Sí | E1 | 🧪 |
| TC-042 | Meses sin intereses (RN-05) | Celular de $7,800 a 12 meses | Gasto y pasivo de $7,800 ese día; el Libre baja $650 solo cuando la mensualidad entra al estado | Sí | E1 | 🧪 |
| TC-043 | Cargos al corte (RN-07) | Estado con intereses $172.41 e IVA $27.59 | Gastos registrados en la fecha de corte; el saldo de la app iguala al del banco | Sí | E1 | 🧪 |
| TC-044 | Cuenta en USD valuada a hoy (RN-10) | Cuenta para vivir con USD 100 registrados a 17.00; tipo de hoy 18.00 | El Libre la cuenta como $1,800 y muestra el tipo y su fecha; la diferencia va a "Diferencia cambiaria" | No | E1 | 🧪 |
| TC-045 | Colchón por transferencia (RN-14) | Transferir $785 a la cuenta de reserva | El Libre baja $785 una sola vez; no se crea apartado; los días de respaldo suben | No | E1 | 🧪 |
| TC-046 | Anular tarjeta y abono (RN-18) | Anular una compra con tarjeta; anular un abono | El apartado y el pasivo regresan; el compromiso vuelve a pendiente; sin doble reverso | Sí | E1 | 🧪 |
| TC-047 | Foto de hoy retomable (ONB-01, ONB-02) | Dejarla en el paso 3, cerrar la app y volver | Retoma en el paso 3; al terminar aparece la primera cifra Libre | Sí | E1 | 🧪 |

## Compromisos y movimientos

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-020 | Costo de la tarjeta (COM-07) | Saldo promedio diario $5,000; tasa ordinaria 54 % anual; periodo de 30 días | Interés estimado $225.00 + IVA $36.00 = $261.00, junto al pago sin intereses y el mínimo | No | E1 | 🧪 |
| TC-021 | Meses sin intereses (COM-03) | Compra a 12 meses, 4 pagadas | Mensualidad en el estado que toca, 4 de 12 y fecha de término | No | E1 | 🧪 |
| TC-022 | Agenda (COM-05) | 8 compromisos en 3 periodos, uno vencido | Agrupados por periodo; el vencido en coral con "Pagar ahora" | Sí | E1 | 🧪 |
| TC-048 | Servicio esencial (COM-08) | Luz bimestral marcada como esencial | Aparece en la agenda y entra al gasto esencial diario (RN-16) | No | E1 | 🧪 |
| TC-049 | Accesos rápidos (MOV-02) | Registrar 5 cafés y 2 súper | "Café" aparece primero | No | E1 | 🧪 |
| TC-050 | Filtro sin planear (MOV-05) | Semana con 3 gastos improvisados | El filtro muestra exactamente esos 3 | No | E1 | 🧪 |

## Libro del negocio

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-051 | Cobro con IVA (NEG-01, NEG-02) | Cobro de $6,000 + IVA $960, sin retenciones; ISR estimado de 1 % | Caja +$6,960; ingreso $6,000; IVA por pagar $960; apartado de impuestos $1,020 | Sí | E1 | 🧪 |

## Cierre del jueves

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-026 | Conciliación primero (CIE-04) | Saldo del banco distinto por $35 | Paso 1: ajuste de $35 con motivo, antes de repartir | Sí | E2 | 🧪 |
| TC-023 | Reparto en dos capas (RN-14, NFR-01) | Cobro $7,850.15; obligado $3,600.00; reglas 40/20/20/10/10 sobre el resto | Resto $4,250.15 → abono extra $1,700.06, colchón $850.03, Para ti $850.03, caridad $425.02, imprevistos $425.01 (suma exacta). El Libre resultante sube $1,275.04 (Para ti + imprevistos) | Sí | E2 | 🧪 |
| TC-024 | Tres cifras (CIE-02) | Semana con movimientos conocidos | Sin planear, abono real y sobrante coinciden con los movimientos | Sí | E2 | 🧪 |
| TC-025 | Pareto (CIE-03) | Sin planear: $1,050 / $250 / $150; una compra a meses de $650 al mes | Orden y porcentajes 72 / 17 / 10 %; la compra a meses cuenta $650 | No | E2 | 🧪 |
| TC-027 | Snapshot inmutable (CIE-05) | Editar un gasto de una semana ya cerrada | La semana cerrada conserva sus cifras y el cambio queda en la siguiente | No | E2 | 🧪 |
| TC-052 | Nombre del ciclo (RN-20) | Ciclo del jueves 10 al miércoles 16-dic-2026 | "Semana 51" | No | E2 | 🧪 |
| TC-059 | Primera semana (CIE-05) | Empezar a usar la app el domingo 13 y registrar el cobro del jueves 17 | Se puede cerrar la semana 51, con la nota de que cuenta desde que se empezó | No | E2 | 🧪 |
| TC-060 | Tres preguntas (CIE-06) | Cerrar una semana con un gasto sin planear, un pago vencido y deuda cara | Las respuestas vienen precargadas con los datos de la semana y se pueden cambiar | No | E2 | 🧪 |
| TC-061 | Un ajuste y su seguimiento (CIE-06) | Elegir un ajuste al cerrar; volver a cerrar la semana siguiente | El cierre siguiente pregunta si se cumplió | No | E2 | 🧪 |

## Niveles e indicadores

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-028 | Nivel calculado (NIV-01) | Datos justo debajo y justo arriba del criterio del nivel 2 | Nivel 2 y luego nivel 3, sin intervención manual; los niveles 5 a 8 dicen "se mide en la Fase 3" | No | E2 | 🧪 |
| TC-029 | Días de respaldo (RN-16) | Reserva líquida $9,500; esenciales $8,400 en 4 semanas ($300 al día); agenda esencial $3,000 al mes ($98.63 al día) | 9,500 ÷ 398.63 = 23.8 → 23 días | No | E2 | 🧪 |
| TC-053 | Deuda cara (RN-17) | Tarjeta con CAT 68 % y saldo solo de meses al corriente y compras cubiertas; préstamo con CAT 30.0 %; otro con 30.1 % | La tarjeta y el préstamo al 30.0 % no son deuda cara; el de 30.1 % sí. Un totalero sale del nivel 3 | No | E2 | 🧪 |
| TC-054 | El nivel no baja (RN-15) | En nivel 3, usar el colchón para un imprevisto | Sigue en nivel 3 y aparece "Recupera tu colchón" como acción prioritaria | No | E2 | 🧪 |

## Avisos, sin conexión y rendimiento

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-030 | Avisos en iPhone (AVI-01, AVI-05) | Pago que vence mañana, con la PWA instalada | Llega el push con la app cerrada; si G5 falla, pasa con el correo de respaldo aprobado por el dueño | Sí | E2 | ⬜ |
| TC-031 | Captura sin red (OFF-02) | Modo avión: registrar 2 gastos y luego reconectar | El aviso usa el módulo de reglas; al sincronizar no hay duplicados y la cifra coincide con el servidor | Sí | E2 | 🧪 |
| TC-055 | Aviso del jueves (AVI-02) | Jueves de cobro | Llega "Hoy cobras: dale destino" | No | E2 | 🧪 |
| TC-056 | Abrir sin red (OFF-01) | Abrir la app en modo avión | Muestra los últimos datos y la marca "Sin conexión" | No | E2 | 🧪 |
| TC-062 | Lo pienso 24 horas (ALC-02, ALC-03) | "Lo pienso 24 horas" sobre una compra; volver antes y después del plazo | Antes dice cuántas horas faltan; después pide decidir: comprar, apartar (máximo lo Libre) o descartar. Esperar no mueve el Libre | No | E2 | 🧪 |
| TC-063 | Datos de ejemplo (D-41) | En una cuenta vacía, "Ver primero con datos de ejemplo"; después "Borrarlos" | Aparecen 4 semanas cerradas y el aviso "Estás viendo datos de ejemplo" en cada pantalla. Al borrar, los dos libros quedan vacíos y abre la Foto de hoy. En una cuenta con datos reales no se puede cargar ni borrar así | Sí | E3 | 🧪 |
| TC-064 | Contra tu inicio (D-42) | Semanas sin planear de $475 (3 días), $1,695, $1,020 y $880 | Al empezar $1,519 por semana; ahora $950; cambio −37 % contra una meta de −30 % | No | E3 | 🧪 |
| TC-057 | Carga de Hoy (NFR-02) | Abrir Hoy con red 4G | Lista en < 1.5 s | No | E1 | ⬜ |

## Seguridad

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-032 | Segundo factor (NFR-03), solo si se enciende | Entrar con contraseña correcta y sin código | Encendido: no entra sin el código TOTP. Apagado (hoy): entra con correo y contraseña | Sí | E1 | 🧪 |
| TC-033 | Aislamiento (NFR-05) | El usuario B pide por API una cuenta, un compromiso y un apartado del usuario A | 403 o 404; nunca devuelve datos de A | Sí | E1 | 🧪 |
| TC-034 | Cifrado por campo (NFR-04) | Leer las tablas en MySQL directo | Acreedores, instituciones, notas y nombres de compromisos ilegibles | No | E1 | 🧪 |
| TC-035 | Respaldo y restauración (NFR-06) | Restaurar el respaldo del día en una base temporal con la llave privada | Todas las tablas y el mismo Libre | Sí | E1 | ⬜ |
| TC-036 | Repo sin datos reales (NFR-11) | Hook de gitleaks y revisión de datos antes del push | Sin secretos, sin `.env`, sin hojas, CSV, PDF ni volcados reales | Sí | E1 | ⬜ |

## Accesibilidad y diseño

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-037 | Contraste y estados (NFR-07) | Revisar claro y oscuro | AA en texto; la cifra principal ≥ 7:1 en ambos temas; ningún estado solo por color | No | E1 | 🧪 |
| TC-058 | Versión para PC (NFR-13) | Recorrer la Foto de hoy, Hoy, Movimientos, Compromisos, Plan y Ajustes en una PC; registrar un gasto solo con el teclado | Menú lateral y dos columnas desde 1180 px, sin desbordes de 320 a 2560 px; mismas cifras que en el celular | Sí | E1 | 🧪 |
| TC-038 | Movimiento reducido | Activar "Reducir movimiento" en el iPhone | Sin animaciones; todo funciona | No | E1 | ⬜ |
| TC-039 | Instalar en iPhone | Safari → Compartir → Agregar a inicio | Abre a pantalla completa con ícono y nombre "Solvencia" | Sí | E1 | ⬜ |
| TC-040 | Formatos (NFR-09) | Ver montos y fechas | `$1,600` y `$392.50` cuando hay centavos; "jueves 17" en toda la app | No | E1 | 🧪 |

## Qué falta confirmar de la Entrega 1

| Caso | Qué falta |
|---|---|
| TC-010 | Los 3 toques están comprobados; falta cronometrar los 10 s con el celular en la mano |
| TC-013 | La respuesta se calcula en el teléfono, sin esperar al servidor; falta medirla en 4G |
| TC-035 | El 11-dic se restauraron las 29 tablas en una base temporal; falta comparar el Libre cuando haya datos |
| TC-036 | Se revisa antes de cada push (gitleaks y búsqueda de datos privados) |
| TC-038, TC-039 y TC-057 | Necesitan el iPhone del dueño |

## Qué falta confirmar de la Entrega 2

| Caso | Qué falta |
|---|---|
| TC-030 | Agregar la app a inicio en el iPhone, encender los avisos en Ajustes y tocar "Mandarme uno de prueba" (G5) |
| TC-055 | El contenido y la hora están comprobados; falta verlo llegar un jueves de cobro |
| TC-031, TC-056 | Pasan en el CI con Chromium; falta repetirlos en el iPhone con modo avión |
| TC-026 | El primer cierre con datos reales: diferencia de conciliación de $50 o menos |

## Fase 2 · Estrategia

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-065 | Tus números (EST-01 a EST-03, LIB-05) | Plan → "Ver tus números"; cambiar al mes anterior | Estado de resultados, flujo de efectivo y patrimonio del mes; en Personal, el negocio cuenta una sola vez (lo que vale, no lo que le pusiste). La frase de arriba compara el gasto con el mes anterior | No | F2 | 🧪 |
| TC-066 | Importar un estado de cuenta (IMP-01) | Movimientos → "Importar estado de cuenta"; elegir el CSV del banco; importar; volver a importar el mismo archivo | Lee la fecha, la descripción y el monto aunque el archivo traiga renglones del banco arriba. Lo ya registrado a mano sale marcado y sin palomita; lo anterior a la Foto de hoy, fuera. La segunda vez todo sale como "Ya se importó" | Sí | F2 | 🧪 |
| TC-067 | Cuadrar con el banco (IMP-01, CTA-04) | Escribir el saldo final del estado de cuenta e importar | Muestra Solvencia contra el banco al último día; con diferencia, "Ajustar la diferencia" abre el ajuste con el monto de hoy ya calculado | Sí | F2 | 🧪 |
| TC-068 | FIX de Banxico (FX-01) | Tener una cuenta en dólares y abrir Ajustes un día hábil | El tipo de cambio dice "FIX de Banxico" con su fecha y las cuentas en dólares se revalúan solas. Si pones uno a mano ese día, gana el tuyo | No | F2 | 🧪 |
| TC-069 | Clientes y MRR (NEG-04) | En Mi negocio, Plan → "Ver clientes"; agregar 2 clientes con suscripción y marcar que uno se fue | El ingreso recurrente suma solo los activos; "Nuevo" y "Se fue" del mes; la historia de 6 meses | No | F2 | 🧪 |
| TC-070 | Inversiones únicas y deudas liquidadas (NEG-05, COM-09) | Marcar una categoría del negocio como inversión única y registrar un gasto; liquidar y cerrar una deuda | En "Tus números" del negocio, la inversión va aparte del resultado de operación, con cuánto llevas recuperado. En Compromisos, la deuda cerrada dice cuánto pagaste por lo que pediste | No | F2 | 🧪 |

## Fase 3 · Patrimonio

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-071 | Afore, PPR e INFONAVIT (INV-02) | Patrimonio → "Agregar"; dar de alta tu Afore con su saldo | No aparece en tu Libre ni en tu reserva; en "Tus números" sale como Retiro o Vivienda | Sí | F3 | 🧪 |
| TC-072 | Valor de hoy y rendimiento real (INV-01) | Tocar la cuenta y escribir lo que dice su estado de cuenta | La diferencia cuenta como ganancia, no como dinero que pusiste. Muestra el rendimiento y, con la UDI, el rendimiento después de inflación | Sí | F3 | 🧪 |
| TC-073 | Retiro deducible (INV-07) | Marcar el PPR como deducible y transferirle dinero | "Retiro deducible" suma lo del año contra el tope (10 % de tus ingresos o 5 UMA) y cuenta los meses seguidos | No | F3 | 🧪 |
| TC-074 | Meta de patrimonio (INV-03) | "Nueva meta" con monto, cuenta y fecha | Dice cuánto poner cada semana para llegar a tiempo y su avance con el saldo de la cuenta | No | F3 | 🧪 |
| TC-075 | Deuda positiva y simulador (INV-04, INV-05) | Revisar una deuda con números que no cumplen una condición; usar el simulador | La deuda no se marca productiva y dice cuál condición falla. El simulador dice "Hipotético" y no cambia tus números | No | F3 | 🧪 |
| TC-076 | Ingreso pasivo y niveles 5 a 8 (INV-06, NIV-01) | Marcar una categoría de ingreso como pasiva y abrir Plan | Patrimonio muestra el punto de cruce; Plan mide el nivel en que estás con lo que le falta, sin "se mide en la Fase 3" | Sí | F3 | 🧪 |

## Guía y manual

| ID | Caso | Entrada | Resultado esperado | Crítico | Entrega | Estado |
|---|---|---|---|---|---|---|
| TC-077 | Guía en la app (GUI-01, GUI-02) | En Plan, tocar "Cómo funciona"; seguir con "Sigue"; abrir Guía desde el menú (PC) o el ícono del libro (celular) | Abre el tema del reparto con el ejemplo de $9,000; "Sigue" lleva al siguiente tema; en Los 8 niveles aparece "Vas aquí" en tu nivel; los escenarios se abren con un toque | No | E7 | 🧪 |
| TC-078 | Manual en PDF (GUI-02) | Guía o Ajustes → "Descargar el manual" | Baja un PDF de 14 páginas, un tema por hoja, con lo mismo que la guía | No | E7 | 🧪 |

## Qué falta confirmar del uso real (Etapa 4)

| Caso | Qué falta |
|---|---|
| TC-063 | Ver la app con los datos de ejemplo y borrarlos antes de hacer la Foto de hoy con los datos reales |
| TC-064 | La cifra real de "Contra tu inicio" sale con las 2 primeras semanas cerradas del dueño |
