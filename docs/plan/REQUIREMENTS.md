---
type: requirements
project: solvencia
status: linea-base-propuesta
updated: 2026-12-13
---

# Requerimientos: Solvencia

**Prioridad:** M = Debe (Must) · S = Debería (Should) · C = Podría (Could).
**Entrega:** E1 = Orden · E2 = Ciclo · F2 = Estrategia · F3 = Patrimonio (fechas en [BUILD_PLAN.md](BUILD_PLAN.md)).
Los IDs son únicos en todo el proyecto: el código, las pruebas y los commits los citan. Los casos de aceptación usan `TC-0xx`; el tipo de cambio usa `FX-0x`.

## 1. Requisitos funcionales

### Foto de hoy y primer uso (ONB)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| ONB-01 | Al entrar por primera vez, la app guía la Foto de hoy en 5 pasos: cobro (monto neto, día y deducciones), cuentas (para vivir, reserva o inversión), deudas, lo que vence hasta el próximo cobro y gasto esencial semanal | M | E1 |
| ONB-02 | Cada paso se puede dejar a medias y retomar; al terminar aparece la primera cifra "Libre". Los saldos iniciales se registran contra "Patrimonio inicial" (RN-21) | M | E1 |
| ONB-03 | Ingreso extraordinario (aguinaldo, PTU, prima vacacional, fondo de ahorro): la app propone su destino según el nivel actual, en lugar de las reglas semanales | S | E2 |

### Prestaciones por cobrar (PRE)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| PRE-01 | Prestaciones por cobrar con tipo, monto esperado y fecha. Se muestran como "por cobrar" y no suman al Libre (RN-03); al registrar el depósito se convierten en ingreso | M | E1 |

### Libros (LIB)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| LIB-01 | Cada usuario tiene libros separados: "Personal" y uno de negocio (el nombre se configura) | M | E1 |
| LIB-02 | Cuentas, categorías, apartados, topes, reglas y reportes pertenecen a un solo libro | M | E1 |
| LIB-03 | Selector de libro visible en todas las pantallas; la cifra "Libre" solo existe en el libro Personal | M | E1 |
| LIB-04 | Retiro de dueño y aportación: dos transacciones ligadas, una en cada libro, contra las cuentas de capital (RN-08, RN-21) | M | E1 |
| LIB-05 | Patrimonio consolidado de ambos libros, con el dinero en el negocio en una línea aparte y sin duplicarse | S | F2 |

### Cuentas (CTA)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| CTA-01 | Tipos: débito, efectivo, ahorro, inversión, tarjeta de crédito, préstamo, vales y capital (patrimonio inicial, aportaciones y retiros del dueño) | M | E1 |
| CTA-02 | Cada cuenta marca si es "para vivir" (cuenta para el Libre) y si es líquida (cuenta como reserva para los días de respaldo) | M | E1 |
| CTA-03 | Moneda por cuenta (MXN o USD) | M | E1 |
| CTA-04 | Ajuste de saldo contra el banco con registro del ajuste, nunca editando el saldo a mano | M | E1 |

### Movimientos y captura (MOV)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| MOV-01 | Registrar un gasto en ≤ 3 toques. **Toque** = un tap fuera del teclado: abrir la hoja cuenta; escribir el monto no cuenta. Secuencia canónica: "+ Registrar → (teclear 55) → Café → Registrar $55" | M | E1 |
| MOV-02 | Accesos rápidos con los gastos más frecuentes del usuario, ordenados por uso | M | E1 |
| MOV-03 | Interruptor de un toque "planeado / improvisado" con el valor por defecto de RN-13 | M | E1 |
| MOV-04 | Tipos de movimiento: gasto, ingreso, transferencia entre cuentas, abono a deuda, préstamo recibido, retiro de dueño, aportación y ajuste | M | E1 |
| MOV-05 | Lista de movimientos por día con filtro "sin planear" | M | E1 |
| MOV-06 | Anular un movimiento deja rastro y lo quita de todos los cálculos (RN-18) | M | E1 |
| MOV-07 | Nota opcional de una línea ("salí tarde") que alimenta el Pareto | S | E2 |

### Motor "Libre hasta el jueves" (MOT)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| MOT-01 | Calcular el Libre del ciclo según RN-02 en cada cambio | M | E1 |
| MOT-02 | Desglose "Cómo salió": cada renglón de la fórmula con sus partidas, tocable | M | E1 |
| MOT-03 | Libre negativo: mostrar cuánto falta y una jugada sugerida (mover de un apartado, posponer un abono extra) | M | E1 |
| MOT-04 | Si un saldo o el tipo de cambio lleva más de 7 días sin actualizarse, la cifra lo advierte | S | E1 |
| MOT-05 | Día de cobro editable por excepción (feriados o adelantos) y "Hoy cobras" hasta registrar el depósito (RN-09) | M | E1 |

### ¿Me alcanza? (ALC)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| ALC-01 | Escribir un monto y ver el Libre que quedaría y el efecto en el **tope** de su categoría. Aplica las mismas reglas que el motor (RN-02, RN-05, RN-13) | M | E1 |
| ALC-02 | Acciones: **Lo compro** (registra) y **Mejor lo aparto** (a deuda o meta, con el límite de RN-12) en E1; **Lo pienso 24 h** (lista con recordatorio) en E2 | M | E1 / E2 |
| ALC-03 | Lista "Lo quiero comprar" con precio, fecha y decisión final (compré, descarté, aparté) | S | E2 |

### Compromisos y deudas (COM)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| COM-01 | Deuda con acreedor (cifrado), tipo (tarjeta, préstamo, crédito por nómina, caja de ahorro, fintech, plan con proveedor, familiar), saldo, **tasa ordinaria anual** y **CAT** por separado, pago, frecuencia y moneda | M | E1 |
| COM-02 | Estado de cuenta de tarjeta: corte, fecha límite, saldo al corte, pago mínimo, pago para no generar intereses, intereses, IVA y comisiones cargados, límite y disponible. Los cargos del banco se registran **en la fecha de corte** (RN-07) | M | E1 |
| COM-03 | Compras a meses sin intereses dentro de la tarjeta: mensualidad, pagadas y total, y fecha de término; cada mensualidad entra al pago de la tarjeta del estado que le toca (RN-05) | M | E1 |
| COM-04 | Crédito por nómina: no cuenta como pago en el Libre; el cobro se registra antes del descuento y baja el saldo con su capital y su interés (RN-06) | M | E1 |
| COM-05 | Agenda única por fecha: hasta el próximo cobro, la semana siguiente y más adelante; lo vencido en coral con "Pagar ahora" | M | E1 |
| COM-06 | Abonar: deuda, monto y de dónde sale (apartado o Libre). En la tarjeta consume primero su apartado; en préstamos separa capital, interés, IVA y seguros con su tabla | M | E1 |
| COM-07 | Aviso del costo: interés estimado = saldo promedio diario × tasa ordinaria ÷ 360 × días del periodo, más 16 % de IVA | S | E1 |
| COM-08 | Pagos recurrentes que no son deuda (servicios, predial, suscripciones) en la misma agenda, con marca de esencial | M | E1 |
| COM-09 | Historial de deudas liquidadas con su costo total contra el monto original | C | F2 |

### Apartados, topes y reparto (APA)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| APA-01 | Apartados con nombre y monto (abono extra, caridad, meta, pago de tarjeta) que **salen** del Libre. Un apartado solo representa dinero que está en cuentas para vivir | M | E1 |
| APA-02 | Topes semanales por categoría (comida fuera, **Para ti**) que viven **dentro** del Libre y se ven al decidir | M | E1 |
| APA-03 | Apartado automático "Pago de [tarjeta]" con cada compra a crédito (RN-05) | M | E1 |
| APA-04 | Reparto del cobro en dos capas (RN-14): primero lo obligado hasta el próximo cobro y después reglas en % sobre el resto | M | E2 |
| APA-05 | "Caridad" como apartado de primera clase en las reglas; "Para ti" como tope de primera clase | S | E2 |

### Cierre del jueves (CIE)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| CIE-01 | Flujo de 4 pasos: **1 Concilia** tus saldos con los bancos, **2 Reparte** el cobro (RN-14), **3 Tu semana** (3 cifras, Pareto y 3 preguntas precargadas) y **4 Ajusta** (una acción concreta). Unos 5 minutos | M | E2 |
| CIE-02 | 3 cifras: gasto sin planear, abono real a deuda (lo que bajó el saldo, sin intereses) y sobrante (el Libre justo antes de registrar el cobro) | M | E2 |
| CIE-03 | Pareto de lo no planeado por categoría y nota, ordenado por monto, con % del total. Las compras a meses cuentan por su mensualidad | M | E2 |
| CIE-04 | Conciliación antes del reparto: confirmar saldos contra los bancos y registrar ajustes | M | E2 |
| CIE-05 | Snapshot inmutable del ciclo ("semana N", RN-20) con sus cifras y el ajuste elegido. Lo que se corrige después aparece en el siguiente cierre, aparte de sus cifras. Se cierra la semana que acaba de terminar; la primera, aunque empiece a la mitad, también | M | E2 |
| CIE-06 | El siguiente cierre muestra si se cumplió el ajuste anterior | S | E2 |

### Niveles y plan (NIV)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| NIV-01 | Ocho niveles ([METODO.md](../METODO.md)). En E2 se calculan los niveles 1 a 4; desde la Fase 3 (16-dic) también los niveles 5 a 8, con INV-03, INV-04, INV-06 e INV-07 y NEG-05 | M | E2 |
| NIV-02 | En Hoy: nivel actual, avance y lo que falta para el siguiente | M | E2 |
| NIV-03 | Indicadores: días de respaldo, intereses al mes, % sin planear y tasa de ahorro (RN-16) | M | E2 |
| NIV-04 | Indicadores completos del director financiero y su historia | S | F2 |

### Libro del negocio (NEG)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| NEG-01 | Registrar cobro con subtotal, IVA trasladado, ISR e IVA retenidos y total recibido; y gasto del negocio con su IVA acreditable | M | E1 |
| NEG-02 | Apartado de impuestos = IVA neto por pagar (pasivo) + ISR estimado según régimen (configurable; por ejemplo, RESICO sobre lo cobrado sin IVA) | M | E1 |
| NEG-03 | Reparto de cada cobro **sin IVA**, estilo Profit First: retiro del dueño, utilidad y operación (los impuestos se apartan antes). La base es lo cobrado en el mes sin IVA menos el ISR estimado; es una guía, y lo que de verdad se puede retirar sigue siendo el efectivo sin comprometer | S | E2 |
| NEG-04 | Clientes y suscripciones con MRR | S | F2 |
| NEG-05 | Estado de resultados mensual del negocio, sin IVA; inversiones únicas aparte con su recuperación | S | F2 |

### Avisos (AVI)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| AVI-01 | Push "vence mañana" y "venció" | M | E2 |
| AVI-02 | Push del jueves: "Hoy cobras: dale destino" y recordatorio del cierre | M | E2 |
| AVI-03 | Recordatorio diario configurable para registrar (sugerido 18:00) | S | E2 |
| AVI-04 | Recordatorio de "Lo pienso 24 h" | S | E2 |
| AVI-05 | Aviso por correo de respaldo cuando el push no está disponible en el dispositivo | S | E2 |

Cómo se aplican los avisos: cada uno llega una sola vez, entre las 9:00 y las 22:00 de la hora del usuario, a todos sus dispositivos. Los vencimientos y "Hoy cobras" salen desde las 9:00; el cierre, desde las 19:00; el recordatorio diario, a la hora elegida y solo si ese día no se registró nada. **Un aviso nunca dice montos, nombres ni a quién se le debe**: puede verse en la pantalla bloqueada.

### Sin conexión (OFF)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| OFF-01 | La app instalada abre sin red con los últimos datos | M | E2 |
| OFF-02 | Registrar gastos sin red; se sincronizan solos al volver la conexión, sin duplicados. El Libre sin red se calcula con el mismo módulo de reglas (D-08); si faltan datos dice "Libre por actualizar" | M | E2 |

Sin red se registran los gastos del libro Personal. Lo demás (cobros, abonos, cierres y el libro del negocio) espera la conexión, porque el servidor tiene que validarlo. Si el servidor rechaza un gasto al sincronizar, queda en "Por enviar" con su motivo; nunca desaparece solo.

### Fases 2 y 3 (EST, IMP, FX, INV)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| EST-01 | Balance personal (activos, pasivos y patrimonio neto) con fecha | M | F2 |
| EST-02 | Estado de resultados y flujo de efectivo personales por mes | M | F2 |
| EST-03 | Cierre mensual: resumen del mes, contra el mes anterior | S | F2 |
| IMP-01 | Importar estados de cuenta (CSV) con detección de duplicados y conciliación | S | F2 |
| FX-01 | Tipo de cambio FIX de Banxico diario con fecha y fuente; manual como respaldo | S | F2 |
| INV-01 | Inversiones con aportaciones, valor de mercado y rendimiento real (después de inflación) | M | F3 |
| INV-02 | INFONAVIT (subcuenta y crédito), Afore y PPR como activos de largo plazo, fuera del Libre | M | F3 |
| INV-03 | Metas de patrimonio (terreno, enganche) con aportación semanal sugerida | M | F3 |
| INV-04 | Calculadora de deuda positiva con las cuatro condiciones del método; marca `productiva` en la deuda | S | F3 |
| INV-05 | Simulador de interés compuesto marcado como hipotético, separado del registro | C | F3 |
| INV-06 | Ingreso pasivo por fuente (para el punto de cruce del nivel 8) | M | F3 |
| INV-07 | Aportaciones a retiro deducibles y al fondo de ahorro (para el nivel 5) | M | F3 |

### Guía (GUI)

| ID | Requisito | P | Entrega |
|---|---|---|---|
| GUI-01 | Guía dentro de la app, visual, para celular y PC: primeros pasos, la semana, dónde está cada cosa y 12 temas con ejemplos que cuadran, porcentajes sugeridos, rangos sanos, escenarios y mejores prácticas; marca el nivel en que vas | M | 16-dic |
| GUI-02 | Cada pantalla principal lleva a su tema ("Cómo funciona"); la guía se abre desde el menú y Ajustes, y el mismo contenido se descarga como manual en PDF | S | 16-dic |

## 2. Requisitos no funcionales

| ID | Requisito |
|---|---|
| NFR-01 | **Exactitud:** montos en centavos enteros, nunca flotantes. Repartos con redondeo al par (bancario) y el residuo al último renglón |
| NFR-02 | **Rendimiento:** Hoy carga en < 1.5 s en 4G; "¿Me alcanza?" responde en < 200 ms con los datos ya cargados |
| NFR-03 | **Seguridad:** contraseña (el segundo factor TOTP es opcional y está apagado desde el 13-dic); sesiones que expiran a los 30 días sin uso; CSRF; límite de intentos; cabeceras de seguridad |
| NFR-04 | **Privacidad:** acreedores, instituciones, notas y nombres de compromisos cifrados en la base; ningún dato personal en logs; los datos solo salen del servidor en respaldos cifrados |
| NFR-05 | **Multiusuario:** aislamiento estricto por usuario en todas las consultas (todas las tablas llevan `user_id` o `ledger_id`), verificado con pruebas; registro cerrado por invitación |
| NFR-06 | **Respaldo:** diario, cifrado con llave pública, con copia fuera del servidor y prueba de restauración mensual |
| NFR-07 | **Accesibilidad:** WCAG 2.2 AA; la cifra principal ≥ 7:1 en ambos temas |
| NFR-08 | **Zona horaria:** la del usuario (`users.timezone`) para ciclos, vencimientos y avisos |
| NFR-09 | **Idioma y formato:** español de México. Montos en pesos enteros (`$1,600`) y con centavos solo cuando los hay (`$392.50`); fechas como "jueves 17" |
| NFR-10 | **Portabilidad de marca:** el nombre "Solvencia" y el nombre del libro de negocio viven en configuración |
| NFR-11 | **Repo público:** ningún dato real ni secreto en git; datos de prueba sintéticos; revisión de secretos automática antes de cada commit |
| NFR-12 | **Llaves de acceso (passkeys)** como alternativa al segundo factor (F2) |
| NFR-13 | **Celular y PC:** las dos versiones completas, con las mismas funciones; en PC, menú lateral, dos columnas y uso con teclado |

## 3. Reglas de negocio

| ID | Regla |
|---|---|
| RN-01 | **Cada peso se aparta una sola vez.** Ningún monto cuenta en dos lugares del cálculo |
| RN-02 | **Libre = cuentas para vivir (valuadas a hoy) − pagos pendientes hasta el próximo cobro (no por nómina) − reserva de tarjetas − esencial pendiente del ciclo − apartados.** Reserva de cada tarjeta = el **mayor** entre su pago del estado pendiente hasta el próximo cobro y la parte de su apartado de compras **anteriores al corte**, **más** la parte de compras **posteriores al corte** (irán en el siguiente estado). Nunca se suma un pago con las compras que ya incluye. El apartado se consume en orden de antigüedad; el pago de un estado solo consume las compras hasta el corte de ese estado |
| RN-03 | Las prestaciones por cobrar no suman al Libre ni al patrimonio líquido hasta recibirse; se ven como "por cobrar" con su fecha |
| RN-04 | Una deuda nunca es ingreso. Recibir un préstamo es entrada de efectivo más aumento de pasivo |
| RN-05 | Una compra con tarjeta cuenta desde que se hace: el gasto completo y el pasivo se registran ese día, y el monto pasa al apartado "Pago de [tarjeta]". **Excepción, meses sin intereses:** el gasto y el pasivo completos se registran el día de la compra, pero al apartado solo entra cada mensualidad en el ciclo en que se incluye en el estado de cuenta. Pagar la tarjeta es transferencia, no gasto, y consume primero su apartado |
| RN-06 | Un crédito por nómina no se presupuesta como pago. El cobro se registra **antes del descuento**: entra el neto a la cuenta, baja el pasivo por el capital y se registra el interés como gasto. Sin tabla de amortización, el saldo se marca como estimado |
| RN-07 | Los cargos de la tarjeta (intereses, su IVA y comisiones) son gasto **en la fecha de corte**, contra el pasivo de la tarjeta, y se fondean desde el Libre a su apartado o se marcan como faltante. En préstamos amortizables, cada abono separa capital, interés, IVA y seguros |
| RN-08 | Lo del negocio nunca toca el Libre personal. Solo cruzan libros el retiro de dueño y la aportación, como dos transacciones ligadas |
| RN-09 | El ciclo va de un cobro al siguiente. **El ciclo nuevo empieza cuando se registra el depósito**; mientras tanto la app muestra "Hoy cobras" y el Libre del ciclo que termina. Los pagos que vencen el día de cobro cuentan en el ciclo que termina. La fecha de cobro se puede mover por excepción |
| RN-10 | Cada cuenta lleva su moneda. En el Libre, una cuenta en USD vale su saldo en dólares por el tipo vigente (con fecha y fuente visibles); la diferencia contra el tipo histórico va a "Diferencia cambiaria". Agenda, apartados y esencial también llevan moneda |
| RN-11 | Un **tope** es un límite dentro del Libre; un **apartado** sale del Libre. "Para ti" es tope; "Caridad" es apartado |
| RN-12 | Solo se puede apartar lo que está libre. Si se descarta una compra de $4,000 con $800 libres, se apartan $800 |
| RN-13 | Planeado por defecto si la categoría es esencial o el gasto cabe en su tope; improvisado en otro caso. El usuario lo cambia con un toque |
| RN-14 | **Reparto en dos capas.** Capa 1, lo obligado hasta el próximo cobro: pagos pendientes, esencial del ciclo y faltante del apartado de tarjeta. Capa 2, el resto con reglas en puntos base que suman 10,000: abono extra → apartado `debt_extra`; colchón → **transferencia** a la cuenta de reserva (no es apartado); Para ti → monto del tope de la semana; caridad → apartado; imprevistos → se queda en el Libre. "Sin destino" = Libre después del reparto. Los ingresos extraordinarios usan ONB-03. El resto es lo menor entre el cobro menos lo obligado y el Libre menos lo que sobró de la semana anterior: ese sobrante ya es libre y no se reparte otra vez. Se reparte una vez por cobro. Mientras no haya reglas propias se usan las sugeridas para el nivel (METODO.md) |
| RN-15 | El nivel se calcula con datos; nadie lo marca a mano. Un nivel alcanzado no baja: si un criterio anterior deja de cumplirse (por ejemplo, se usó el colchón), la app lo muestra como la acción prioritaria hasta recuperarlo |
| RN-16 | **Días de respaldo** = reserva líquida ÷ gasto esencial diario, truncado a días. Reserva líquida = cuentas que no son para vivir y están marcadas como líquidas. Gasto esencial diario = (categorías esenciales de las últimas 4 semanas ÷ 28) + (pagos agendados esenciales, mínimos de deudas y descuentos por nómina, prorrateados × 12 ÷ 365). Antes de 4 semanas se usa la Foto de hoy |
| RN-17 | **Deuda cara = saldo que genera o generará intereses** con tasa sobre el umbral (por defecto CAT > 30 %, configurable). En tarjetas: el saldo al corte no liquidado a su fecha límite más los cargos no cubiertos por su apartado. No cuentan los meses sin intereses al corriente ni las compras del periodo cubiertas por su apartado. Sin CAT ni tasa capturados: una tarjeta se toma como cara, un préstamo familiar como sin costo, y cualquier otro préstamo queda "por confirmar" y no deja pasar del nivel 3 |
| RN-18 | Nada se borra. Un movimiento se anula marcándolo (fecha y motivo, con bitácora) y deja de contar en todo: saldos, apartados y el compromiso que pagó. No hay contramovimientos ni borrado suave |
| RN-19 | Todo total se calcula; ninguno se captura |
| RN-20 | Cada ciclo se nombra con la semana ISO de su último día ("semana 51"), por continuidad con el hábito anterior |
| RN-21 | Cada libro tiene cuentas de capital: Patrimonio inicial (saldos de apertura), Aportaciones del dueño y Retiros del dueño. Retiro de dueño: en el negocio, efectivo − / Retiros del dueño +; en Personal, efectivo + / ingreso "Retiro de mi negocio". Aportación: en Personal, efectivo − / activo "Inversión en mi negocio"; en el negocio, efectivo + / Aportaciones del dueño |

## 4. Casos de uso principales

| ID | Caso | Flujo corto |
|---|---|---|
| CU-01 | Decidir una compra | Hoy → ¿Me alcanza? → monto → ve el Libre y su tope → compra o lo aparta (o lo piensa 24 h, E2) |
| CU-02 | Registrar un gasto | + Registrar → (teclear el monto) → acceso rápido → Registrar: 3 toques |
| CU-03 | Pagar la tarjeta | Compromisos → tarjeta → ve pago sin intereses y costo → abonar; consume primero su apartado |
| CU-04 | Cobrar y repartir | Jueves: aviso → registra el depósito → cierre: concilia → reparte en dos capas |
| CU-05 | Ver qué vence antes del cobro | Hoy → "Hasta el jueves" |
| CU-06 | Retirarse dinero del negocio | Libro del negocio → Retirarme → dos transacciones ligadas (RN-21) |
| CU-07 | Primer uso | Foto de hoy en 5 pasos → primera cifra Libre |
| CU-08 | Cerrar la semana | Concilia, reparte, tu semana (3 cifras, Pareto y preguntas) y un ajuste |
