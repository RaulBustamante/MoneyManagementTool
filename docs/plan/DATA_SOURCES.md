---
type: data-sources
project: solvencia
status: linea-base-propuesta
updated: 2026-12-16
---

# Fuentes de datos y modelo: Solvencia

## 1. Fuentes

| Fuente | Qué aporta | Cuándo | Estado |
|---|---|---|---|
| Captura manual en la app | Gastos, ingresos, abonos y transferencias | E1 | Fuente principal |
| Foto de hoy (primer uso) | Saldos iniciales contra "Patrimonio inicial", deudas, compromisos, cobro, prestaciones por cobrar y gasto esencial | E1 | Diseñada (prototipo) |
| Estados de cuenta de tarjeta (captura) | Corte, fecha límite, saldos, pagos, intereses, IVA, comisiones y meses sin intereses | E1 | Manual por estado |
| Tabla de amortización o recibo de nómina | Capital, interés, IVA y seguros de cada pago de préstamo | E1 | Manual; sin ella el saldo se marca como estimado |
| FIX de Banxico publicado en el Diario Oficial (SIDOF, indicador 158) | Tipo de cambio diario con fecha y fuente (`dof`) | F2 | En producción desde el 16-dic, sin token: se consulta los días hábiles a las 9:30 y a las 14:30 (hora del centro); si no responde, sigue el último y el manual (D-45). La API SIE de Banxico pide token y quedó descartada |
| UDI publicada en el Diario Oficial (SIDOF, indicador 159) | Valor diario de la UDI para el rendimiento después de inflación | F3 | En producción desde el 16-dic, sin token: se consulta cada mañana y se guarda la historia desde 2018 (D-49) |
| Estados de cuenta CSV | Importación con detección de duplicados y conciliación | F2 | En producción desde el 16-dic: el archivo se lee en el dispositivo; solo viajan fecha, descripción y monto de cada renglón (D-44) |
| Avisos de bancos por correo | Movimientos propuestos para confirmar | Backlog | Solo si, después de un ciclo, la captura manual es el cuello de botella |

### Fuentes descartadas

| Fuente | Por qué no |
|---|---|
| Migrar la hoja de cálculo anterior | Sus datos son viejos y sus totales no eran confiables. Se reutilizan ideas (cubetas, reglas de reparto, plan contra real), no cifras |
| Open banking (agregadores) | Costo por conexión y complejidad; no se justifica antes de probar un ciclo manual |
| Leer las apps de los bancos (scraping) | Frágil, contra los términos de los bancos y riesgoso para credenciales |

## 2. Modelo de dominio

**Partida doble.** Cada transacción pertenece a un libro y se guarda como asientos (`postings`) que suman cero en MXN: cuentas de activo, de pasivo y de capital, y categorías de ingreso y gasto. Convención de signos: activos y gastos positivos al aumentar; pasivos, capital e ingresos negativos al aumentar.

| Hecho | Asientos |
|---|---|
| Gasto con débito | Gasto + / Cuenta − |
| Compra con tarjeta (RN-05) | Gasto + / Tarjeta (pasivo) − ; y entrada al apartado "Pago de la tarjeta" |
| Compra a meses sin intereses | Gasto + por el total / Tarjeta − por el total ; al apartado solo entra cada mensualidad en su estado |
| Cargos de la tarjeta al corte (RN-07) | Intereses + / IVA de intereses + / Comisiones + / Tarjeta − |
| Pago de tarjeta | Tarjeta + / Cuenta − (transferencia); consume el apartado |
| Préstamo recibido (RN-04) | Cuenta + / Préstamo − |
| Abono a préstamo (RN-07) | Préstamo + (capital) / Intereses + / IVA + / Seguros + / Cuenta − |
| Cobro con crédito por nómina (RN-06) | Cuenta + (neto) / Préstamo + (capital) / Intereses + / Ingreso por sueldo − (neto + descuento) |
| Retiro de dueño (RN-21) | Negocio: Retiros del dueño + / Cuenta del negocio − · Personal: Cuenta + / Ingreso "Retiro de mi negocio" −. Dos transacciones con el mismo `transfer_group_id` |
| Aportación (RN-21) | Personal: Inversión en mi negocio + / Cuenta − · Negocio: Cuenta + / Aportaciones del dueño − |
| Cobro del negocio con IVA (NEG-01) | Cuenta + (total) / Ingreso − (subtotal) / IVA por pagar − ; retenciones como activo por acreditar |
| Saldo de apertura (ONB-02) | Cuenta + / Patrimonio inicial − |
| Revaluación USD (RN-10) | Cuenta ± / Diferencia cambiaria ∓ |

El balance, el estado de resultados y el flujo de la Fase 2 salen de los mismos asientos, sin rediseñar.

**Montos en centavos enteros** (`BIGINT`). Toda cantidad lleva moneda.

```mermaid
erDiagram
  USER ||--o{ LEDGER : tiene
  USER ||--o{ PUSH_SUBSCRIPTION : recibe
  LEDGER ||--o{ ACCOUNT : agrupa
  LEDGER ||--o{ CATEGORY : clasifica
  LEDGER ||--o{ TRANSACTION : registra
  TRANSACTION ||--|{ POSTING : "se compone de"
  POSTING }o--|| ACCOUNT : "afecta (o)"
  POSTING }o--|| CATEGORY : "afecta (o)"
  ACCOUNT ||--o| DEBT : "si es pasivo"
  DEBT ||--o{ CARD_STATEMENT : "si es tarjeta"
  DEBT ||--o{ INSTALLMENT_PLAN : "meses sin intereses"
  LEDGER ||--o{ SCHEDULED_PAYMENT : agenda
  DEBT ||--o{ SCHEDULED_PAYMENT : cuotas
  LEDGER ||--o{ ENVELOPE : aparta
  ENVELOPE ||--o{ ENVELOPE_ENTRY : movimientos
  TRANSACTION ||--o{ ENVELOPE_ENTRY : origina
  LEDGER ||--o{ ESSENTIAL_BUDGET : presupuesta
  CATEGORY ||--o| ESSENTIAL_BUDGET : "es esencial"
  LEDGER ||--o{ ALLOCATION_RULE : reparte
  LEDGER ||--|| PAY_SCHEDULE : cobra
  LEDGER ||--o{ CYCLE : "cierra cada jueves"
  LEDGER ||--o{ WISH_ITEM : "lo pienso"
  LEDGER ||--o{ BENEFIT : "por cobrar"
  LEDGER ||--o{ GOAL : metas
```

| Entidad | Para qué | Campos clave |
|---|---|---|
| `users` | Dueño de los datos; base multiusuario | email, contraseña (hash), secreto 2FA (cifrado), `timezone`, `daily_reminder` y `daily_reminder_at` (recordatorio diario y su hora), `notices_by_email`, `example_data_at` (la cuenta muestra datos de ejemplo que se pueden borrar de un toque; D-41) |
| `ledgers` | Libro Personal o de negocio | user_id, tipo (`personal`, `business`), nombre, moneda base, `setup_step` y `setup_completed_at` (Foto de hoy retomable), `income_tax_bp` (ISR estimado en puntos base), `owner_draw_bp` y `profit_bp` (reparto del negocio), `level` y `level_reached_on` (el nivel alcanzado no baja, RN-15) |
| `accounts` | Activos, pasivos y capital | ledger_id, `balance_confirmed_on` (última vez que se cotejó con el banco), nombre (cifrado: el de una tarjeta suele nombrar al acreedor), tipo (`debit`, `cash`, `savings`, `investment`, `retirement`, `housing`, `voucher`, `receivable`, `credit_card`, `loan`, `payable`, `equity`), moneda, `for_living`, `liquid`, `deductible` (retiro con deducción; D-50), institución (cifrada), archivada |
| `categories` | Ingresos y gastos | ledger_id, tipo, `essential`, `one_off` (inversión única del negocio, aparte en el estado de resultados; D-46), `passive` (ingreso pasivo para el punto de cruce; D-50), `weekly_cap_cents` (tope), orden por uso |
| `transactions` | El hecho | ledger_id, fecha, tipo (`expense`, `income`, `transfer`, `debt_payment`, `loan_disbursement`, `owner_draw`, `capital_contribution`, `card_charges`, `fx_revaluation`, `valuation` (valor de mercado de una cuenta de largo plazo; D-48), `opening_balance`, `adjustment`), `planned`, `installment_months`, nota (cifrada), `transfer_group_id`, `voided_at`, `void_reason`, `client_uuid` y `fingerprint` (idempotencia sin red: el mismo uuid con otro contenido se rechaza), `import_key` y `import_label` (HMAC del renglón del estado de cuenta y de su descripción sin números: el mismo archivo no entra dos veces y la siguiente importación sugiere la categoría; D-44), motivo de anulación cifrado. Sin borrado suave |
| `postings` | Asientos que suman cero | transaction_id, account_id **o** category_id, `amount_cents` con signo, moneda, `fx_rate`, `fx_date`, `fx_source`, `amount_mxn_cents` |
| `debts` | Datos de la deuda | ledger_id, account_id, tipo, acreedor (cifrado), `ordinary_rate` (tasa anual sin IVA), `cat`, `payroll_deducted`, `productive` y `productive_checked_on` (pasó las cuatro condiciones de deuda positiva; D-51), monto original, moneda |
| `card_statements` | Estado de cuenta | debt_id, corte, fecha límite, saldo al corte, mínimo, pago sin intereses, `planned_payment_cents` (cuando se planea pagar menos), intereses, IVA, comisiones, límite, moneda |
| `installment_plans` | Meses sin intereses | debt_id, descripción, total, mensualidad, `billed_count` (cobradas), `prior_count` (cobradas antes de usar la app), total de meses |
| `scheduled_payments` | Agenda de compromisos | ledger_id, debt_id opcional, `superseded_by_statement_id` (un estado nuevo ya incluye lo que el anterior dejó sin pagar), nombre (cifrado, o el del acreedor de la deuda), `due_on`, monto, moneda, `essential`, `payroll_deducted`, estado (`pending`, `partial`, `paid`), `paid_cents`, categoría, recurrencia y serie (`series_uuid`, `series_anchor_on`, `sequence`, `sequence_total`) |
| `envelopes` | Apartados de dinero en cuentas para vivir | ledger_id, nombre (cifrado), tipo (`debt_extra`, `card_payment`, `goal`, `charity`, `custom`), debt_id (si es de tarjeta), moneda, meta y fecha |
| `envelope_entries` | Entradas y salidas de un apartado | envelope_id, transaction_id opcional, monto con signo, fecha, motivo, `consumes_through` (el pago de un estado solo consume compras hasta su corte). Si su transacción se anula, la entrada deja de contar; las manuales se anulan con `voided_at` |
| `payment_links` | Qué transacción paga qué compromiso | scheduled_payment_id, transaction_id, monto. El estado y lo pagado del compromiso se calculan de aquí (RN-19); si la transacción se anula, el compromiso vuelve a pendiente |
| `allocation_rules` | Reglas de reparto versionadas | ledger_id, `effective_on`, `shares` (JSON con puntos base por destino, `debt_extra`, `reserve_transfer`, `weekly_cap`, `charity` y `keep_free`, que suman 10,000), `reserve_account_id` (dónde vive el colchón), `cap_category_id` (la categoría de "Para ti"). Sin renglones se usan las sugeridas para el nivel |
| `pay_schedules` | Cobro | ledger_id, frecuencia, día, neto esperado, cuenta, excepciones de fecha |
| `essential_budgets` | Gasto esencial por ciclo | ledger_id, category_id, monto semanal, moneda |
| `cycles` | Ciclo de cobro a cobro | ledger_id, inicio y depósito que lo empezó (`pay_transaction_id`, nulo solo en la primera semana), `opening_free_cents` (el Libre justo antes de ese depósito: el sobrante del ciclo anterior), `opening_caps` (los topes del ciclo que terminó), `allocated_at` y `allocation` (el reparto confirmado: ids y montos), cerrado, semana ISO, snapshot inmutable (JSON, solo ids y montos), ajuste y si se cumplió. Termina un día antes del ciclo siguiente |
| `wish_items` | Lo pienso 24 h | ledger_id, descripción (cifrada), monto, moneda, categoría, `decide_after`, `decision` (`bought`, `discarded`, `set_aside`), `decided_at` |
| `benefits` | Prestaciones por cobrar | ledger_id, tipo (`aguinaldo`, `ptu`, `vacation_premium`, `savings_fund`), monto esperado, fecha, transacción al recibirse |
| `goals` | Metas | ledger_id, nombre, tipo, monto, fecha, apartado |
| `wealth_goals` | Metas de patrimonio (INV-03) | ledger_id, account_id (dónde se guarda su dinero), nombre (cifrado), `target_cents`, `target_on`, archivada |
| `udi_values` | UDI de cada día (INV-01) | `value_on` (único), `value`. Dato público, sin usuario |
| `fx_rates` | Tipo de cambio | fecha, moneda, tipo, fuente (`manual`, del usuario, o `dof`, oficial y sin usuario; el del usuario gana el mismo día) |
| `clients` | Clientes del negocio (NEG-04) | ledger_id, nombre (cifrado), `monthly_cents` (suscripción sin IVA; nula si no tiene), `started_on`, `ended_on` |
| `push_subscriptions` | Dispositivos que reciben avisos | user_id, `endpoint_hash` (para encontrarlo sin leerlo), endpoint y llaves (cifrados) |
| `sent_notices` | Qué aviso ya salió | user_id, `notice_key` (única por usuario), `sent_at`. Solo la clave, por ejemplo `payday:2026-12-17` |
| `audit_logs` | Bitácora (RN-18) | user_id, ledger_id, entidad, acción, cambios sin datos sensibles (NFR-04), fecha |
| `invitations` | Registro cerrado (NFR-05) | email, hash del token (el token solo se muestra una vez), vence, aceptada |

### Datos en el dispositivo (OFF-01, OFF-02)

La app guarda en IndexedDB, en el teléfono o la PC de cada quien, lo mínimo para funcionar sin red:

| Almacén | Qué guarda | Hasta cuándo |
|---|---|---|
| `kept` | Quién entró y las últimas respuestas del servidor (resumen de cada libro, movimientos, cierres) | Se borra al salir, al terminar la sesión o si entra otra persona; después de 30 días no se usa |
| `queue` | Gastos registrados sin red, con el mismo `client_uuid` con que llegan al servidor | Hasta que el servidor los recibe, o hasta que la persona los quita o sale |

No va cifrado por la app: lo protege el bloqueo del equipo. El *service worker* solo guarda páginas, estilos, código e íconos.

## 3. Esquema base (MySQL 8, extracto)

```sql
-- Money is stored in integer cents. Every transaction's postings sum to zero in MXN.
-- Nothing is deleted: a transaction is voided (voided_at) and stops counting everywhere.
CREATE TABLE transactions (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ledger_id           BIGINT UNSIGNED NOT NULL,
  occurred_on         DATE NOT NULL,
  type                ENUM('expense','income','transfer','debt_payment','loan_disbursement','owner_draw',
                           'capital_contribution','card_charges','fx_revaluation','adjustment') NOT NULL,
  planned             TINYINT(1) NULL,
  installment_months  TINYINT UNSIGNED NULL,      -- set for "meses sin intereses" purchases
  note                TEXT NULL,                  -- encrypted at application level
  transfer_group_id   CHAR(36) NULL,              -- links owner draws and contributions across ledgers
  client_uuid         CHAR(36) NOT NULL,          -- idempotency for offline sync
  voided_at           TIMESTAMP NULL,
  void_reason         VARCHAR(255) NULL,
  created_at          TIMESTAMP NULL,
  updated_at          TIMESTAMP NULL,
  UNIQUE KEY uq_transactions_client (ledger_id, client_uuid),
  KEY ix_transactions_ledger_date (ledger_id, occurred_on),
  CONSTRAINT fk_transactions_ledger FOREIGN KEY (ledger_id) REFERENCES ledgers (id)
);

CREATE TABLE postings (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_id    BIGINT UNSIGNED NOT NULL,
  account_id        BIGINT UNSIGNED NULL,
  category_id       BIGINT UNSIGNED NULL,
  amount_cents      BIGINT NOT NULL,              -- signed, in the posting currency
  currency          CHAR(3) NOT NULL DEFAULT 'MXN',
  fx_rate           DECIMAL(18,6) NOT NULL DEFAULT 1,
  fx_date           DATE NULL,
  fx_source         VARCHAR(20) NULL,             -- 'manual' or 'banxico_fix'
  amount_mxn_cents  BIGINT NOT NULL,
  KEY ix_postings_account (account_id),
  KEY ix_postings_category (category_id),
  CONSTRAINT chk_postings_target CHECK ((account_id IS NULL) <> (category_id IS NULL)),
  CONSTRAINT fk_postings_transaction FOREIGN KEY (transaction_id) REFERENCES transactions (id)
);

CREATE TABLE scheduled_payments (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ledger_id         BIGINT UNSIGNED NOT NULL,
  debt_id           BIGINT UNSIGNED NULL,
  name              TEXT NULL,                    -- encrypted; NULL when it comes from the debt's creditor
  due_on            DATE NOT NULL,
  amount_cents      BIGINT NOT NULL,
  currency          CHAR(3) NOT NULL DEFAULT 'MXN',
  essential         TINYINT(1) NOT NULL DEFAULT 0,
  payroll_deducted  TINYINT(1) NOT NULL DEFAULT 0,
  status            ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending',
  paid_cents        BIGINT NOT NULL DEFAULT 0,
  recurrence        VARCHAR(40) NULL,             -- e.g. 'weekly:thu', 'monthly:15', 'bimonthly'
  created_at        TIMESTAMP NULL,
  updated_at        TIMESTAMP NULL,
  KEY ix_scheduled_due (ledger_id, status, due_on)
);
```

## 4. Consulta de referencia: "Libre hasta el jueves" (RN-02)

```sql
-- Free money until the next payday for one personal ledger.
-- :ledger, :cycle_start (date the current pay was registered) and :next_payday come from PayCycleService;
-- :usd_rate is today's rate from FxService (manual in E1, Banxico FIX in F2).
WITH valid_postings AS (
  SELECT p.account_id, p.category_id, p.amount_cents, p.currency, p.amount_mxn_cents, t.occurred_on
    FROM postings p
    JOIN transactions t ON t.id = p.transaction_id
   WHERE t.ledger_id = :ledger AND t.voided_at IS NULL
),
living AS (                        -- RN-10: each account at today's rate, not the historical one
  SELECT COALESCE(SUM(vp.amount_cents * CASE a.currency WHEN 'MXN' THEN 1 ELSE :usd_rate END), 0) AS cents
    FROM accounts a
    JOIN valid_postings vp ON vp.account_id = a.id
   WHERE a.ledger_id = :ledger AND a.for_living = 1
),
due_payments AS (                  -- non-card, non-payroll payments up to and including payday (RN-09)
  SELECT COALESCE(SUM((sp.amount_cents - sp.paid_cents) * CASE sp.currency WHEN 'MXN' THEN 1 ELSE :usd_rate END), 0) AS cents
    FROM scheduled_payments sp
    LEFT JOIN debts d ON d.id = sp.debt_id
   WHERE sp.ledger_id = :ledger AND sp.status <> 'paid' AND sp.payroll_deducted = 0
     AND sp.due_on <= :next_payday
     AND (d.id IS NULL OR d.type <> 'credit_card')
),
card_reserve AS (                  -- RN-02: max(statement payment due, envelope before the cut) + envelope after the cut
  SELECT COALESCE(SUM(GREATEST(COALESCE(pend.cents, 0), COALESCE(split.pre_cut_cents, 0))
                      + COALESCE(split.post_cut_cents, 0)), 0) AS cents
    FROM debts d
    LEFT JOIN (SELECT sp.debt_id, SUM(sp.amount_cents - sp.paid_cents) AS cents
                 FROM scheduled_payments sp
                WHERE sp.ledger_id = :ledger AND sp.status <> 'paid' AND sp.due_on <= :next_payday
                GROUP BY sp.debt_id) AS pend ON pend.debt_id = d.id
    -- card_envelope_split: the card envelope balance split at the last statement cut, consumed oldest first
    -- (non-voided entries only); maintained by CardReserveCalculator and tested by TC-004 and TC-041
    LEFT JOIN card_envelope_split split ON split.debt_id = d.id
   WHERE d.ledger_id = :ledger AND d.type = 'credit_card'
),
essentials AS (                    -- essential budget still pending in this cycle
  SELECT COALESCE(SUM(GREATEST(eb.weekly_cents - COALESCE(spent.cents, 0), 0)), 0) AS cents
    FROM essential_budgets eb
    LEFT JOIN (SELECT vp.category_id, SUM(vp.amount_mxn_cents) AS cents
                 FROM valid_postings vp
                WHERE vp.category_id IS NOT NULL AND vp.occurred_on >= :cycle_start
                GROUP BY vp.category_id) AS spent ON spent.category_id = eb.category_id
   WHERE eb.ledger_id = :ledger
),
other_envelopes AS (               -- every envelope except card payments, which card_reserve already covers
  SELECT COALESCE(SUM(ee.amount_cents), 0) AS cents
    FROM envelopes e
    JOIN envelope_entries ee ON ee.envelope_id = e.id
    LEFT JOIN transactions t ON t.id = ee.transaction_id
   WHERE e.ledger_id = :ledger AND e.type <> 'card_payment'
     AND (ee.transaction_id IS NULL OR t.voided_at IS NULL)
)
SELECT living.cents - due_payments.cents - card_reserve.cents - essentials.cents - other_envelopes.cents AS free_cents
  FROM living, due_payments, card_reserve, essentials, other_envelopes;
```

> La app calcula lo mismo en un servicio (`FreeMoneyCalculator`) con una prueba por regla de negocio, y el cliente usa el mismo módulo de reglas (D-08). La consulta documenta la lógica y sirve para auditar.
