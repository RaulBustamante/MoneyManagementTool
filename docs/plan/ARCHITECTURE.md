---
type: architecture
project: solvencia
status: linea-base-propuesta
updated: 2026-12-16
---

# Arquitectura: Solvencia

> Repositorio público: este documento describe el diseño, no la infraestructura concreta. Nombres de servidor, accesos, versiones del sistema y pendientes de seguridad viven en las notas privadas del dueño.

## 1. ¿Página web o aplicación?

**App web instalable (PWA).** Se instala desde el navegador a la pantalla de inicio del celular, abre como app, recibe avisos push y captura sin señal. No pasa por tiendas: no hay revisiones, costos de publicación ni esperas para corregir algo. Es el patrón que el autor ya opera en otra app propia.

## 2. Vista general

```mermaid
flowchart LR
  subgraph Celular
    PWA["React PWA<br/>(Vite + TypeScript)"]
    SW["Service worker<br/>caché + cola sin red (IndexedDB)"]
    RULES["Módulo de reglas compartido<br/>(mismas pruebas que el servidor)"]
  end
  subgraph Servidor["Servidor propio"]
    WEB["Servidor web<br/>HTTPS"]
    API["Laravel API<br/>(PHP)"]
    Q["Cola y tareas programadas"]
    DB[("MySQL<br/>base propia")]
  end
  BK[("Respaldo cifrado<br/>fuera del servidor")]
  PUSH["Servicios de push<br/>(Apple / Google)"]
  MAIL["Correo de respaldo"]

  PWA <--> SW
  PWA --- RULES
  SW <-->|HTTPS| WEB --> API --> DB
  Q --> DB
  Q -->|VAPID| PUSH --> PWA
  Q --> MAIL
  Q --> BK
```

## 3. Decisiones

| ID | Decisión | Alternativas | Por qué | Estado |
|---|---|---|---|---|
| D-01 | **PWA con Laravel API + React** | Laravel + Livewire; app nativa | Instalable, rápida, captura sin red y push. El autor ya opera este patrón | ✓ dueño, 9-dic |
| D-02 | **Laravel 13 sobre PHP 8.4** | Versiones anteriores | Stack vigente que el autor ya usa | ✓ |
| D-03 | **React + TypeScript + Vite**, service worker con cola en IndexedDB | Next.js; Livewire | Sin servidor de Node en producción: la PWA es estática | ✓ |
| D-04 | **Partida doble y centavos enteros** | Saldos sueltos por cuenta | Hace imposible contar un peso dos veces y deja listos los estados financieros de la Fase 2 | ✓ |
| D-05 | **Multiusuario desde el día uno.** Cada usuario es dueño de sus libros; todas las tablas llevan `user_id` o `ledger_id`; aislamiento con políticas y un *scope* global probado; registro cerrado por invitación | Un solo usuario | Puede volverse producto sin rehacer la base | ✓ |
| D-06 | **Sanctum (cookie de sesión) + Fortify; segundo factor TOTP opcional y apagado** desde el 13-dic (`SOLVENCIA_REQUIRE_TWO_FACTOR`); llaves de acceso en la Fase 2 (NFR-12) | Solo contraseña | Son datos financieros: el segundo factor no es opcional | ✓ |
| D-07 | **Cifrado por campo** (acreedores, instituciones, notas, nombres de compromisos) con *casts* cifrados. La `APP_KEY` vive solo en el entorno del proceso de Solvencia (archivo con permisos 600 de su usuario; la caché de configuración no es legible por otros usuarios), tiene copia de resguardo fuera del servidor y se rota con `APP_PREVIOUS_KEYS`. **Alcance honesto:** protege volcados y respaldos sueltos, no un servidor comprometido | Cifrado de disco solamente | Reduce el daño de una fuga de base o de respaldo | ✓ |
| D-08 | **El servidor es la fuente de verdad; el cliente aplica las mismas reglas** (RN-02, RN-05, RN-13) con un módulo compartido que pasa las mismas pruebas (TC-001 a TC-005) y se concilia con el servidor al sincronizar. Sin datos suficientes, la cifra dice "Libre por actualizar". Los casos viven en un solo archivo, `app/src/lib/rule-cases.json`, y las pruebas de los dos lados lo leen | El cliente solo resta | Una resta simple da cifras falsas con esenciales, tarjetas y gastos sin red | ✓ |
| D-09 | **Web Push con VAPID** y **correo de respaldo** (AVI-05) | SMS; WhatsApp | Gratis y nativo. En iPhone exige la PWA instalada (iOS 16.4 o posterior); se prueba en el equipo del dueño (G5) | ✓ |
| D-10 | **Despliegue aislado** en un servidor propio: usuario del sistema, proceso de PHP, base y usuario de base de datos con permisos solo sobre su base, sitio con HTTPS y script de despliegue | Contenedores | Patrón ya operado por el autor; no toca a otros sitios | ✓ |
| D-11 | **Subdominio de un dominio propio** (detalle en las notas privadas) | Dominio nuevo | Costo cero hoy; si se vuelve producto, se muda a dominio propio con redirección | Por confirmar en el Go (G4) |
| D-12 | **Respaldo diario cifrado con llave pública** (la privada vive fuera del servidor), copia fuera del servidor, retención de 30 días y prueba de restauración mensual | Solo respaldo del proveedor | Un respaldo robado no se puede leer | ✓ |
| D-13 | **Repo público mientras se construye, sin licencia abierta** (todos los derechos reservados), sin datos reales; revisión automática de secretos antes de cada commit | Privado desde ya | Decisión del dueño; se recomienda hacerlo privado antes de que la app tenga datos reales | ✓ / revisable |
| D-14 | **Entorno local tipo producción:** PHP 8.4 con `php.ini` de producción (OPcache, sin mostrar errores), Composer 2 y Node 26 LTS instalados en la PC; base de datos: el MySQL de XAMPP del dueño (MariaDB 10.4), con base y usuario propios; en su `my.ini` solo se ajustó que escuche en 127.0.0.1 y acepte paquetes de 64 MB, como producción. Producción usa MySQL 8: las migraciones y las pruebas de integración se corren también contra MySQL 8 antes de cada despliegue | Laragon; Docker / Sail | Decisión del dueño (10-dic): reutilizar su XAMPP y dejar el entorno como en producción (ver [ENTORNO.md](../ENTORNO.md)) | ✓ dueño, 10-dic |
| D-15 | **Pruebas:** Pest con al menos una prueba por regla de negocio (RN-01 a RN-21), Vitest en el cliente (incluido el módulo de reglas) y Playwright para los flujos críticos | Pruebas manuales | El motor de dinero no se libera sin sus pruebas en verde | ✓ |
| D-16 | **Zona horaria del usuario** (`users.timezone`) en el dominio y UTC en la base | Hora del servidor | Ciclos y avisos correctos aunque cambie el horario de verano | ✓ |
| D-17 | **Tipo de cambio manual en E1**; Banxico FIX en la Fase 2 (FX-01) | Banxico desde el inicio | Al principio el USD es ocasional | ✓ |
| D-18 | **Nombres en configuración:** "Solvencia" y el nombre del libro de negocio (`config/brand.php`) | En el código | Cambiar un nombre cuesta un archivo | ✓ |

### Decisiones de la revisión adversarial (10-dic)

| ID | Decisión | Requisito |
|---|---|---|
| D-19 | **Tarjeta:** reserva por tarjeta = máx(pago del estado pendiente, apartado de compras antes del corte) + apartado de compras después del corte; nunca un pago más las compras que ya incluye. Los meses sin intereses fondean solo cada mensualidad. Los cargos del banco se registran al corte. Pagar es transferencia y consume el apartado en orden de antigüedad (`CardReserveCalculator`) Pagar un estado consume del apartado solo las compras hasta su corte; un abono suelto, las más antiguas. | RN-02, RN-05, RN-07 |
| D-20 | **Cuentas de capital** por libro (Patrimonio inicial, Aportaciones y Retiros del dueño) y transacciones ligadas por `transfer_group_id` | RN-21, LIB-04 |
| D-21 | **Anular = marcar `voided_at`**: deja de contar en todo, incluidos apartados y compromisos. Sin contramovimientos ni borrado suave en transacciones y asientos | RN-18 |
| D-22 | **El ciclo empieza al registrar el depósito**; los pagos que vencen el día de cobro cuentan en el ciclo que termina | RN-09 |
| D-23 | **Reparto en dos capas** (obligado primero, porcentajes después); "Para ti" es tope, "Caridad" es apartado, el colchón es transferencia a la reserva e imprevistos se queda en el Libre | RN-11, RN-14 |
| D-24 | **Formato:** pesos enteros en la interfaz y centavos solo cuando los hay; cálculos en centavos con redondeo al par y residuo al último renglón | NFR-01, NFR-09 |
| D-25 | **Negocio:** el IVA cobrado es pasivo, no ingreso; el apartado de impuestos es IVA neto + ISR estimado según régimen; Profit First sobre lo cobrado sin IVA | NEG-01 a NEG-03 |

### Decisiones de la Entrega 1 (13-dic)

| ID | Decisión | Requisito |
|---|---|---|
| D-26 | **Reintentos seguros.** Un movimiento lleva su `client_uuid` en el libro; todo lo demás que agrega algo (cuentas, deudas, compromisos, apartar dinero) lleva la cabecera `Idempotency-Key`. Repetir la petición devuelve la primera respuesta durante 24 horas; la misma llave con otros datos se rechaza | RN-01, OFF-02 |
| D-27 | **La app declara su origen.** Las páginas se sirven con `no-referrer`; las peticiones de la app a su propia API usan `same-origin`, porque Sanctum solo abre la sesión de un origen conocido | NFR-03, D-06 |
| D-28 | **Un resumen por libro.** Una sola lectura (`/overview`) trae lo que pintan Hoy, Compromisos y Plan; "¿Me alcanza?" responde con esos datos, sin ir al servidor | NFR-02, ALC-01 |
| D-29 | **El service worker solo guarda el cascarón** (página, estilos, código e íconos). Los datos sin conexión los guarda la app por su cuenta (D-39) | D-01, NFR-04 |

### Decisiones de la Entrega 2 (13-dic)

| ID | Decisión | Requisito |
|---|---|---|
| D-30 | **El sobrante se guarda al registrar el depósito.** Es el Libre de ese momento, el mismo que Hoy muestra como "del ciclo que termina". Después del depósito ya no se puede reconstruir: cambian el horizonte, el esencial y los apartados | CIE-02 |
| D-31 | **Cerrar exige saldos confirmados.** El servidor rechaza el cierre si alguna cuenta para vivir o de reserva no se confirmó después de que terminó la semana | CIE-04 |
| D-32 | **Una semana cerrada no se recalcula.** Como un movimiento nunca se edita en su lugar (RN-18), lo que cambió después es lo agregado con id mayor al último del cierre, menos lo anulado después de su hora; eso va aparte en el siguiente cierre | CIE-05 |
| D-33 | **El snapshot guarda ids y montos, nunca nombres.** Los nombres están cifrados (D-07) y se ponen al leer la semana (`WeekLabels`); las notas solo se ven mientras la semana se revisa | CIE-05, D-07 |
| D-34 | **El reparto se confirma con la cifra que la persona vio.** Si el resto cambió entre verlo y confirmarlo, el servidor lo rechaza y la app muestra el nuevo. Un bloqueo por libro evita que dos toques, o el teléfono y la PC, repartan dos veces | APA-04, RN-01 |
| D-35 | **El nivel se evalúa al leer el resumen**, con los datos del momento; solo se guarda el más alto alcanzado y su fecha | NIV-01, RN-15 |
| D-36 | **Cada aviso tiene una clave única por persona** (`sent_notices`). Una tarea corre cada 5 minutos, reclama la clave antes de enviar y la suelta si nadie lo recibió, para intentarlo otra vez | AVI-01 a AVI-05 |
| D-37 | **El servidor solo envía avisos a los servicios de push conocidos** (Apple, Google, Mozilla y Microsoft): la dirección la da el navegador y sin esa lista serviría para hacer llamadas a la red interna (SSRF) | AVI-01, NFR-03 |
| D-38 | **Sin llaves VAPID la app funciona igual y no ofrece avisos.** Las crea `solvencia:push-keys` en el entorno del servidor y no se muestran | D-09, NFR-11 |
| D-39 | **Primero se envía lo pendiente y después se lee.** Cada respuesta del servidor reemplaza lo calculado en el equipo; un gasto enviado deja de sumarse aparte solo cuando llega una lectura hecha después de él. Así nunca se cuenta dos veces, ni por un momento | OFF-02, RN-01 |
| D-40 | **Recorridos de Playwright en el CI**, contra la compilación de producción, sus mismas cabeceras y MySQL: teléfono (Chromium), iPhone (WebKit) y PC. Incluyen el modo avión, el ancho de 320 a 2560 px y las reglas de accesibilidad con axe en los dos temas | D-15, NFR-07, NFR-13 |
| D-41 | **Datos de ejemplo vividos día por día con los servicios de la app** (`ExampleDataLoader`): la Foto de hoy, gastos, cobros, conciliación, reparto y cierres pasan por el mismo código que usa la persona, con el reloj puesto al mediodía de cada día, así cada cifra es una que la app calculó. Solo entran a una cuenta vacía y solo se borran mientras `users.example_data_at` existe; el borrado quita los dos libros completos y deja dos nuevos, vacíos | RN-20, NFR-05 |
| D-42 | **Línea base por semana, calculada por día** (`Baseline`): las 2 primeras semanas cerradas contra las 2 últimas, en gasto sin planear e intereses. La primera semana cuenta desde el primer día de uso, no desde el jueves anterior. La comparación aparece con 4 semanas cerradas; la meta es −30 % | Charter (beneficios), NIV-03 |
| D-43 | **Estados financieros calculados al momento, sin tablas aparte** (`Services/Statements`): el estado de resultados sale de las partidas con categoría; el flujo de efectivo, de las cuentas para vivir o disponibles agrupadas por tipo de movimiento; el patrimonio, de los saldos al último día del mes. En Personal, lo puesto en el negocio se reemplaza por lo que el negocio vale, así cuenta una sola vez. Las compras a meses cuentan completas el mes en que se hicieron | EST-01 a EST-03, NIV-04, LIB-05 |
| D-44 | **El CSV se lee en el dispositivo y el renglón se recuerda por HMAC** (`lib/csv.ts`, `StatementImport`): solo viajan fecha, descripción y monto. `import_key` (cuenta, día, monto, descripción y orden entre renglones iguales) evita importar dos veces; `import_label` (la descripción sin números) sugiere la categoría de la vez anterior. Lo registrado a mano se reconoce por monto y ±3 días, y lo anterior a la Foto de hoy no entra porque ya está en el saldo inicial | IMP-01, D-07 |
| D-45 | **El FIX oficial se toma del Diario Oficial, sin token** (`OfficialFxService`): los días hábiles, dos veces; guarda los últimos 7 días y revalúa las cuentas en dólares (RN-10). El tipo que la persona escribe ese día gana; si la fuente no responde, sigue el último | FX-01, D-17 |
| D-46 | **Inversión única = marca en la categoría del negocio** (`categories.one_off`): el estado de resultados separa el resultado de operación de las inversiones únicas, y la recuperación compara lo invertido con el resultado de operación desde ese mes, con el ritmo de los últimos 3 meses completos | NEG-05 |
| D-48 | **Retiro y vivienda son tipos de cuenta de largo plazo** (`retirement`, `housing`): junto con `investment`, nunca son para vivir ni reserva. Su valor de hoy se registra como movimiento `valuation` contra "Cambio de valor de inversiones"; todo lo demás que las movió, el saldo inicial incluido, es lo aportado | INV-01, INV-02 |
| D-49 | **Rendimiento real con la UDI** (`udi_values`, `UdiService`): la UDI de cada día se toma del Diario Oficial (indicador 159), sin token, cada mañana y con historia desde 2018. Cada peso aportado se convierte a UDI de su día; el rendimiento real es lo que vale hoy en UDI contra lo aportado en UDI | INV-01, D-17 |
| D-50 | **Deducible y pasivo son marcas** (`accounts.deductible`, `categories.passive`): el retiro deducible suma lo que entra a cuentas de retiro deducibles en el año, sin valuaciones ni ajustes, contra el menor entre el 10 % del ingreso y 5 UMA (configurable cada año). El ingreso pasivo es el promedio de los últimos meses completos de las categorías pasivas, contra el gasto esencial del mes | INV-06, INV-07 |
| D-51 | **Metas de patrimonio ligadas a una cuenta; deuda positiva revisada en el servidor** (`wealth_goals`, `DebtProductivity`): lo que lleva una meta es el saldo de su cuenta. La deuda se marca productiva solo si pasa las cuatro condiciones (ingreso, rendimiento mayor al costo, cobertura de 1.25 y 6 meses de pago guardados aparte); una revisión peor le quita la marca. El simulador vive solo en el dispositivo y no se guarda | INV-03 a INV-05 |
| D-52 | **Niveles 5 a 8 desde el nivel 4** (`LevelService`): 5, aportación deducible 3 meses seguidos; 6, 3 meses completos con utilidad de operación y retiro de dueño sin aportarle (sin negocio, no aplica); 7, una meta de patrimonio cumplida sin deuda cara (no se pide de nuevo); 8, ningún préstamo sin marca productiva, sin deuda cara y punto de cruce de 100 % o más | NIV-01 |
| D-53 | **La guía y el manual salen de un solo archivo de datos** (`app/src/lib/guide.ts`, sin imports): la app lo dibuja en /guia y `npm run manual` lo imprime a PDF con Edge o Chrome sin interfaz (`app/public/manual-solvencia.pdf`, en el repo para que el servidor solo lo sirva). Una prueba revisa que cada ejemplo sume al peso y que los porcentajes, los niveles y las cuatro condiciones sean los mismos que aplica el código | GUI-01, GUI-02 |
| D-54 | **Un color de marca y la cifra en tarjeta de color** (`index.css`, DESIGN.md): petróleo (hue 212) para acción, selección y avance; la cifra de Hoy en una tarjeta petróleo con brillo (coral si falta, grafito en el negocio) y una rampa de datos de petróleo a jade para las gráficas. Jade, ámbar y coral siguen diciendo solo libre, comprometido y faltante. El manual usa los mismos tonos | NFR-13 |
| D-47 | **Clientes con su suscripción; deudas liquidadas calculadas** (`ClientBoard`, `PaidOffDebts`): el ingreso recurrente es la suma de las suscripciones activas a cada fecha. Una deuda liquidada es la cerrada en cero; su costo son los intereses, el IVA, las comisiones y los seguros que pagó, contra el monto original o, sin él, lo que se pidió | NEG-04, COM-09 |

## 4. Componentes

### 4.1 API (Laravel)

Controladores delgados, lógica en servicios y validación en Form Requests.

| Módulo | Servicios principales | Requisitos |
|---|---|---|
| Acceso | Registro por invitación, 2FA y sesiones | NFR-03, NFR-05 |
| Libros y cuentas | `LedgerProvisioner`, `AccountService`, `CategoryService`, capital y ajustes de saldo | LIB, CTA, RN-21 |
| Movimientos | `TransactionService` (asientos que suman cero, anulación, idempotencia por `client_uuid`); `TransactionComposer`, `DebtComposer` y `BusinessComposer` convierten cada hecho en asientos; `ExpenseService` | MOV, OFF-02, RN-18 |
| Compromisos | `DebtRegistrar`, `DebtPaymentService`, `CardStatementService`, `AgendaService`, `InterestEstimator` | COM, RN-05 a RN-07 |
| Resumen | `OverviewBuilder`, `LedgerCatalog`, `CommitmentBoard`, `DebtDetail` | NFR-02, MOT, COM |
| Motor | `FreeMoneyCalculator`, `PayCycleService`, `FxService` | MOT, ALC, RN-02, RN-09, RN-10 |
| Apartados y reglas | `EnvelopeService`, `AllocationRulebook` (reglas vigentes o sugeridas), `AllocationService` (dos capas), `ExtraIncomeAllocator` | APA, RN-14, ONB-03 |
| Prestaciones | `BenefitService` | PRE-01, ONB-03 |
| Cierre | `CycleCloseService` (qué semana se cierra y su snapshot inmutable), `WeekFiguresService` (cifras desde los movimientos), `PaydayService` (el depósito y lo que sobró), `UnplannedPareto`, `WeekQuestionsService` (las tres preguntas), `WeekReport` y `WeekLabels` | CIE |
| Niveles | `LevelService`, `IndicatorService`, `EssentialCost`, `SavingsRate`, `ExpensiveDebt`, `PlanBoard` | NIV, RN-15 a RN-17 |
| Lo quiero comprar | `WishListService` | ALC-02, ALC-03 |
| Negocio | `BusinessSummary` y `OwnerTransferService` (IVA, ISR, retiros y aportaciones) | NEG, D-25 |
| Avisos | `NoticePlanner` (qué toca avisar), `NoticeDispatcher` (una sola vez, push o correo), `WebPushGateway`, `NoticeSettings` | AVI |
| Operación | Respaldo, restauración de prueba, revisión de seguridad | NFR-06 |

### 4.2 Cliente (React PWA)

Pantallas del [prototipo](../../prototype/): Hoy, Movimientos, Compromisos (y detalle de deuda), Plan, Cierre del jueves y Foto de hoy, más las hojas Registrar, ¿Me alcanza?, Abonar y Cómo salió. Los tokens de diseño salen de [DESIGN.md](../../DESIGN.md). Los contenedores llevan los datos, los componentes presentacionales solo pintan, y el módulo de reglas (D-08) es el mismo que prueba el servidor. Sin red, `LedgerProvider` muestra la última respuesta guardada (`lib/device.ts`), le suma lo que está por enviar (`lib/pending.ts`) y lo manda al volver la conexión (`lib/outbox.ts`).

### 4.3 Modelo de datos

Ver [DATA_SOURCES.md](DATA_SOURCES.md).

## 5. Entornos

| Entorno | Dónde | Para qué |
|---|---|---|
| Local | PC del dueño (PHP 8.4, Node 26 LTS y MariaDB de XAMPP; ver [ENTORNO.md](../ENTORNO.md)) | Desarrollo y pruebas, solo con datos sintéticos |
| Producción | Subdominio propio en un servidor propio | Uso real. Los datos reales solo existen aquí y en sus respaldos cifrados |

No hay ambiente de pruebas en el servidor: cada entrega se prueba completa en local y se despliega con un script que puede revertir.

## 6. Seguridad

- Contraseña de 12 caracteres o más, límite de intentos y sesiones que expiran; el segundo factor es opcional (D-06).
- HTTPS con HSTS, CSP estricta, cookies `Secure` y `SameSite`, y CSRF en todo cambio de estado.
- Cifrado por campo con el alcance de D-07; nada sensible en logs.
- Base de datos con usuario propio y permisos solo sobre su base.
- **Condición de seguridad previa a datos reales (G3):** se cumple antes de cargar el primer dato real. El detalle vive en las notas privadas del dueño.
- Revisión automática de secretos antes de cada commit (hook con gitleaks) y protección contra secretos del propio GitHub.

## 7. Operación

- **Despliegue:** `git pull`, `composer install --no-dev`, migraciones, compilación del cliente, limpieza de cachés **antes** de reiniciar la cola, y reinicio.
- **Revisiones mensuales:** restauración de prueba del respaldo y revisión de seguridad.
- **Niveles de atención:** nivel 1, el dueño (uso y datos); nivel 2, Claude Code en sesión (correcciones, despliegue y restauración).
- **Consumo acotado:** la app es ligera (sin procesos pesados) para convivir con otros sitios del servidor.
