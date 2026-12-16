---
type: build-plan
project: solvencia
status: linea-base-propuesta
updated: 2026-12-16
---

# Build Plan: Solvencia

## Cómo leer este plan

- **7 etapas** (0 a 6) con entregables y horas. Es la línea base que se aprueba en el [Go/No-Go](GO-NO-GO.md).
- **Horas = horas de sesión de Claude Code.** El dueño está presente para decidir, probar y aprobar; su tiempo propio va en la tabla de supuestos.
- Bloques de ≤ 4 h. Cada bloque cita los requisitos y las reglas de negocio que entrega y prueba.
- Estado: `—` pendiente · `▶` en curso · `✓` hecho.

## Supuestos y capacidad

| Supuesto | Valor | Se confirma en |
|---|---|---|
| Cobro | Cada jueves. Ni el 24 ni el 31 de diciembre son feriado: el 25 y el 1 caen en viernes | Foto de hoy |
| Sesiones | **7 h por día del 10 al 23-dic** (arranque intensivo, pedido del dueño: "desde ya"); **4 h por día** después. La cuenta tiene límite de uso por ventana de 5 horas: 7 h diarias piden dos ventanas | Cada día |
| Capacidad para la Entrega 1 | Del 10-dic (4 h) al 18-dic: 4 + 8 × 7 = **60 h** para **56 h** de trabajo (Etapas 1 y 2) → holgura de 7 %. A la fecha de compromiso (22-dic) son **88 h** → holgura de 57 % | Go |
| Capacidad para la Entrega 2 | Del 19 al 24-dic: 5 × 7 = **35 h** para **31 h** → holgura de 13 %. A la fecha de compromiso (31-dic) se suman ≈ 24 h → holgura de 90 % | Go |
| Tiempo propio del dueño | Foto de hoy ≈ 1 h; revisión diaria ≈ 30 min; UAT de cada entrega ≈ 2 h; cierre semanal ≈ 5 min | Go |
| Entorno | PHP 8.4, Composer y Node 26 LTS instalados en la PC; la base es el MySQL de XAMPP del dueño (1.1, ver [ENTORNO.md](../ENTORNO.md)) | ✓ G1 (10-dic) |
| Datos reales | Solo en producción, después de G3 y del servidor (1.6) | G3 |

## Resumen por etapa

| Etapa | Entregable clave | Horas | Fechas |
|---|---|---|---|
| 0 Inicio | Plan, método, diseño, prototipo, revisión adversarial, Go/No-Go, Foto de hoy | 10 | 9 y 10-dic |
| 1 Base técnica | Entorno, repo, acceso con 2FA, partida doble con capital, motor con pruebas, servidor | 23 | 10 a 14-dic |
| 2 Entrega 1 · Orden | Foto de hoy y prestaciones, movimientos, compromisos, Hoy, ¿Me alcanza?, apartados, libro del negocio, PWA | 33 | 13 a 18-dic (compromiso 22-dic) |
| 3 Entrega 2 · Ciclo | Cierre del jueves, Pareto, reparto en dos capas, niveles, Lo pienso 24 h, avisos, sin conexión | 31 | 19 a 24-dic (compromiso 31-dic) |
| 4 Uso real | Ensayo con datos de ejemplo, 3 cierres, correcciones y confirmación de la línea base de beneficios | 9 | 16-dic a 14-ene |
| 5 Fase 2 · Estrategia | Estados financieros, KPIs, importación, Banxico, MRR, cierre mensual, passkeys | 40 | 15-ene a 12-feb |
| 6 Fase 3 · Patrimonio | Inversiones, INFONAVIT, Afore, PPR, terreno, deuda positiva, ingreso pasivo | 40 | 15-feb a 31-mar |
| **Total** | | **186 h** | MVP (0 a 4): 106 h |

**Palanca si se atrasa:** la Foto de hoy y el destino del aguinaldo se hacen sin la app (en las notas privadas, con Claude), así que diciembre no espera a la Entrega 1.

## Etapa 0: Inicio (9 y 10-dic)

| # | Tarea | Horas | Requisitos | Estado |
|---|---|---|---|---|
| 0.1 | Análisis del archivo anterior y de la retroalimentación previa | 2 | — | ✓ 9-dic |
| 0.2 | Entrevista de descubrimiento (4 rondas) | 1 | — | ✓ 9-dic |
| 0.3 | PRODUCT.md, DESIGN.md, brief y prototipo navegable con capturas (impeccable) | 4 | — | ✓ 9-dic |
| 0.4 | Paquete de planeación, método y revisión adversarial con correcciones | 3 | — | ✓ 10-dic |
| 0.5 | Go/No-Go con el dueño | — | — | — |
| 0.6 | Foto de hoy (en notas privadas) y destino del aguinaldo | (dueño) | ONB-03 | ✓ se hace en la app (2.1 y 3.3); cargar los datos es uso del dueño |

## Etapa 1: Base técnica (10 a 14-dic)

Terminada el 11-dic, servidor incluido. Fuera de la app quedan dos pendientes del dueño: la copia de respaldo fuera del servidor y G3 antes de datos reales. Pruebas: 70 de la API (las 18 nuevas cubren la revisión adversarial del 11-dic) y 4 de la PWA, en verde; el CI repite las de la API contra MySQL 8.4.

| # | Tarea | Horas | Requisitos y reglas | Estado |
|---|---|---|---|---|
| 1.1 | Entorno local tipo producción: PHP 8.4, Composer 2 y Node 26 LTS, con base y usuario propios en el MySQL de XAMPP | 2 | D-14 | ✓ 10-dic |
| 1.2 | Estructura del repo: `api/` (Laravel 13) y `app/` (React + TS + Vite), pruebas y hook de secretos (gitleaks) | 3 | D-13, D-15, NFR-11 | ✓ 11-dic |
| 1.3 | Acceso: invitación, contraseña, 2FA TOTP, sesiones y límite de intentos | 3 | NFR-03, NFR-05 | ✓ 11-dic |
| 1.4 | Modelo y migraciones: libros, cuentas con capital, categorías, transacciones y asientos, deudas, agenda, apartados y prestaciones; cifrado por campo | 4 | LIB-01, LIB-02, D-07, NFR-04, RN-21 | ✓ 11-dic |
| 1.5a | Motor I: `TransactionService` (asientos que suman cero, anulación e idempotencia) | 4 | RN-01, RN-04, RN-18, RN-19, RN-21 | ✓ 11-dic |
| 1.5b | Motor II: `FreeMoneyCalculator`, `PayCycleService` y `FxService` | 4 | MOT-01, RN-02, RN-03, RN-09 a RN-13 | ✓ 11-dic |
| 1.6 | Servidor (adelantado por el dueño el 11-dic): usuario, proceso, base, sitio con HTTPS, despliegue y respaldo cifrado | 3 | D-10, D-12, NFR-06 | ✓ 11-dic; G3 y la copia fuera del servidor quedan fuera por decisión del dueño (13-dic) |

## Etapa 2: Entrega 1 · Orden (13 a 18-dic; compromiso 22-dic)

| # | Tarea | Horas | Requisitos y reglas | Estado |
|---|---|---|---|---|
| 2.1 | Foto de hoy en 5 pasos y prestaciones por cobrar | 4 | ONB-01, ONB-02, PRE-01 | ✓ 13-dic |
| 2.2 | Cuentas y movimientos: registrar en 3 toques, accesos rápidos y filtro sin planear | 4 | LIB-03, CTA-01 a CTA-04, MOV-01 a MOV-06 | ✓ 13-dic |
| 2.3a | Deudas, estados de tarjeta, cargos al corte y meses sin intereses | 4 | COM-01 a COM-03, COM-07, RN-05, RN-07 | ✓ 13-dic |
| 2.3b | Crédito por nómina, agenda y abonos | 3 | COM-04 a COM-06, COM-08, RN-06 | ✓ 13-dic |
| 2.4a | Hoy y Cómo salió | 3 | MOT-01 a MOT-05 | ✓ 13-dic |
| 2.4b | ¿Me alcanza? (comprar o apartar) y apartados con topes | 3 | ALC-01, ALC-02, APA-01 a APA-03 | ✓ 13-dic |
| 2.5 | Libro del negocio: cobros con IVA, gastos, impuestos, retiros y aportaciones | 4 | LIB-04, NEG-01, NEG-02, RN-08, RN-21 | ✓ 13-dic |
| 2.6 | PWA instalable: manifiesto, íconos y caché del *shell* | 2 | D-01 | ✓ 13-dic |
| 2.7 | Revisión de código a fondo (SOLID, seguridad y rendimiento) y correcciones | 3 | — | ✓ 13-dic |
| 2.8 | Despliegue a producción y prueba en el celular | 1 | TC-035, TC-039 | ✓ 13-dic; teléfono e iPhone se prueban en cada push |
| 2.9 | UAT de la Entrega 1 | 2 | UAT | ✓ 16-dic: no detiene el código; el dueño confirma las pruebas de [UAT_CHECKLIST](UAT_CHECKLIST.md) |

## Etapa 3: Entrega 2 · Ciclo (19 a 24-dic; compromiso 31-dic)

| # | Tarea | Horas | Requisitos y reglas | Estado |
|---|---|---|---|---|
| 3.1a | Cierre I: conciliación (paso 1) y snapshot inmutable | 3 | CIE-01, CIE-04, CIE-05, RN-20 | ✓ 13-dic (con las tres cifras de CIE-02) |
| 3.1b | Cierre II: tres preguntas, ajuste y su seguimiento | 3 | CIE-02, CIE-06 | ✓ 13-dic |
| 3.2 | Pareto, notas e indicadores básicos | 3 | CIE-03, MOV-07, NIV-03, RN-16 | ✓ 13-dic |
| 3.3 | Reparto en dos capas, Para ti, Caridad, ingresos extraordinarios y Profit First del negocio | 4 | APA-04, APA-05, ONB-03, NEG-03, RN-14 | ✓ 13-dic |
| 3.4 | Niveles 1 a 4 y pantalla Plan | 3 | NIV-01, NIV-02, RN-15, RN-17 | ✓ 13-dic |
| 3.5 | Lo pienso 24 horas y lista "Lo quiero comprar" | 2 | ALC-02, ALC-03, AVI-04 | ✓ 13-dic |
| 3.6 | Push con VAPID, correo de respaldo, recordatorios y pantalla para recuperar la contraseña | 4 | AVI-01, AVI-02, AVI-03, AVI-05 | ✓ 13-dic, sin la pantalla de recuperar la contraseña (decisión del dueño); el correo espera una cuenta de salida |
| 3.7 | Sin conexión: cola en IndexedDB, idempotencia y módulo de reglas compartido | 4 | OFF-01, OFF-02, D-08 | ✓ 13-dic |
| 3.8 | Revisión de código, recorridos de Playwright en el CI (D-15) y correcciones | 3 | — | ✓ 13-dic |
| 3.9 | UAT de la Entrega 2 y despliegue | 2 | UAT | ✓ en producción el 13-dic; la UAT no detiene el código |

## Etapa 4: Uso real y estabilización (16-dic a 14-ene)

| # | Tarea | Horas | Estado |
|---|---|---|---|
| 4.0 | Ensayo con datos de ejemplo: cuatro semanas inventadas y cerradas, cargadas con los mismos servicios de la app y borrables de un toque (D-41) | 3 | ✓ 16-dic, a pedido del dueño para avanzar sin sus datos |
| 4.1 | Cierres del 24-dic, 31-dic y 7-ene con conciliación | (dueño) | — los reales; el ensayo cerró 4 semanas de ejemplo el 16-dic |
| 4.2 | Correcciones de lo que salga en el uso real | 5 | ✓ 16-dic: el ensayo encontró que, al escribir un saldo rápido, a veces se perdía el primer dígito (corregido); lo nuevo se corrige al salir |
| 4.3 | Línea base de beneficios: gasto sin planear e intereses de las 2 primeras semanas de uso | 1 | ✓ 16-dic: "Contra tu inicio" en Plan (D-42); la cifra se llena sola con las semanas del dueño |

## Etapa 5: Fase 2 · Estrategia (desde el 16-dic)

Estados financieros (EST-01, EST-02), cierre mensual (EST-03), indicadores completos (NIV-04), importación CSV (IMP-01), tipo de cambio Banxico (FX-01), clientes y MRR (NEG-04, NEG-05), patrimonio consolidado (LIB-05), deudas liquidadas (COM-09) y llaves de acceso (NFR-12, fuera por la decisión del dueño sobre autenticación). **40 h.** Empieza el 16-dic, sin esperar los cierres reales.

| # | Tarea | Horas | Estado |
|---|---|---|---|
| 5.1 | "Tus números": estado de resultados, flujo de efectivo y patrimonio de cada mes, con el negocio contado una sola vez, contra el mes anterior y con la historia de 6 meses (EST-01 a EST-03, NIV-04, LIB-05; D-43) | 12 | ✓ 16-dic |
| 5.2 | Importar el CSV del banco o la tarjeta: lo ya importado, lo registrado a mano y lo que ya está en la Foto de hoy se quedan fuera, con sugerencia de categoría y conciliación al último día (IMP-01; D-44). El FIX de Banxico llega solo cada día hábil (FX-01; D-45) | 14 | ✓ 16-dic |
| 5.3 | Clientes y su ingreso recurrente (NEG-04); inversiones únicas del negocio aparte, con cuánto llevas recuperado y en cuántos meses termina (NEG-05; D-46); deudas liquidadas con lo que costaron (COM-09; D-47) | 10 | ✓ 16-dic |
| 5.4 | Llaves de acceso (NFR-12) | 4 | Fuera: el dueño quitó la autenticación adicional el 13-dic |

## Etapa 6: Fase 3 · Patrimonio (desde el 16-dic)

Inversiones con rendimiento real (INV-01), INFONAVIT, Afore y PPR (INV-02), metas de terreno (INV-03), calculadora de deuda positiva (INV-04), simulador (INV-05), ingreso pasivo (INV-06) y aportaciones a retiro (INV-07); con ellos se calculan los niveles 5 a 8. **40 h.** Empieza el 16-dic, en cuanto cerró la Etapa 5.

| # | Tarea | Horas | Estado |
|---|---|---|---|
| 6.1 | Cuentas de retiro (Afore, PPR) y de vivienda (INFONAVIT) fuera del Libre y de la reserva; valor de mercado de hoy y rendimiento antes y después de inflación con la UDI del Diario Oficial (INV-01, INV-02; D-48, D-49) | 12 | ✓ 16-dic |
| 6.2 | Retiro deducible del año contra su tope, 10 % de los ingresos o 5 UMA (INV-07); ingreso pasivo por fuente y punto de cruce (INV-06; D-50) | 8 | ✓ 16-dic |
| 6.3 | Metas de patrimonio con aportación semanal sugerida (INV-03); las cuatro condiciones de deuda positiva con marca en la deuda (INV-04); simulador de interés compuesto hipotético (INV-05; D-51) | 10 | ✓ 16-dic |
| 6.4 | Niveles 5 a 8 medidos con los datos, pantalla Patrimonio para celular y PC (NIV-01; D-52) | 10 | ✓ 16-dic |

## Etapa 7: Guía y manual (16-dic)

Pedido del dueño al terminar la Fase 3: borrar el ensayo, un manual en PDF sencillo y visual, y la misma guía dentro de la app. **6 h.**

| # | Tarea | Horas | Estado |
|---|---|---|---|
| 7.1 | Borrar los datos de ejemplo de la cuenta del dueño (TC-063) | 0.5 | ✓ 16-dic |
| 7.2 | Guía dentro de la app: 12 temas con ejemplos, porcentajes, rangos sanos, escenarios y mejores prácticas (GUI-01; D-53) | 3.5 | ✓ 16-dic |
| 7.3 | "Cómo funciona" en cada pantalla y manual en PDF de 14 páginas generado del mismo contenido (GUI-02; D-53) | 2 | ✓ 16-dic |

## Fase 4 (opcional): producto

Registro abierto, planes y landing. **No está en esta línea base:** requiere su propio Go, con al menos 8 semanas de uso real como evidencia.

## Hitos

| Hito | Fecha meta | Compromiso |
|---|---|---|
| Go/No-Go | Jue 10-dic | Vie 11-dic |
| Foto de hoy completa | Vie 11-dic | Sáb 12-dic |
| G3: condición de seguridad cumplida | Lun 14-dic | Mar 15-dic |
| Entrega 1 en producción | Vie 18-dic | Mar 22-dic |
| Primer cobro con la app | Jue 24-dic | Jue 24-dic |
| Entrega 2 en producción | Jue 24-dic | Jue 31-dic |
| Tres cierres reales | Jue 7-ene | Jue 14-ene |
| Fase 2 | Vie 12-feb | Vie 19-feb |
| Fase 3 | Mié 31-mar | Vie 9-abr |

## Ruta crítica

Go → 1.1 → 1.4 → 1.5a → 1.5b → 2.2 y 2.3a → 2.3b → 2.4a → 2.4b → 2.7 → **[G3 (≤ 15-dic) → 1.6]** → 2.8 despliegue → 2.9 UAT con datos reales → Entrega 1.

G3 y el servidor (1.6) **sí frenan la Entrega 1 en producción**: si G3 no se cumple a tiempo, la entrega no sale y se usa su fecha de compromiso.

## Gantt

```mermaid
gantt
  title Solvencia: línea base
  dateFormat YYYY-MM-DD
  axisFormat %d-%b
  section Inicio
  Plan, método, diseño y revisión :done, e0, 2026-12-09, 2d
  Go/No-Go                        :milestone, g, 2026-12-10, 0d
  Foto de hoy (dueño)             :e06, 2026-12-10, 2d
  section Base técnica
  Entorno, repo y acceso          :e1a, 2026-12-10, 2d
  Modelo y motor con pruebas      :e1b, after e1a, 2d
  G3 seguridad (dueño)            :milestone, g3, 2026-12-14, 0d
  Servidor                        :e1c, after g3, 1d
  section Entrega 1 · Orden
  Foto de hoy y movimientos       :e2a, after e1b, 1d
  Compromisos, Hoy y ¿Me alcanza? :e2b, after e2a, 2d
  Negocio, PWA y revisión         :e2c, after e2b, 2d
  Despliegue y UAT real           :e2d, after e2c, 1d
  Entrega 1                       :milestone, m1, 2026-12-18, 0d
  section Entrega 2 · Ciclo
  Cierre, Pareto y reparto        :e3a, 2026-12-19, 2d
  Niveles, avisos, sin conexión   :e3b, after e3a, 2d
  Revisión y UAT                  :e3c, after e3b, 1d
  Entrega 2                       :milestone, m2, 2026-12-24, 0d
  section Uso real
  Tres cierres y correcciones     :e4, 2026-12-24, 21d
  section Fases
  Fase 2 · Estrategia             :e5, 2027-01-15, 29d
  Fase 3 · Patrimonio             :e6, 2027-02-15, 44d
```

## Dependencias externas

| Dependencia | Quién | Límite | Si no llega |
|---|---|---|---|
| Foto de hoy | Dueño | 12-dic | La Entrega 1 se prueba con datos sintéticos y la carga real se hace en la UAT |
| G3: condición de seguridad | Dueño (decisión) | 15-dic | La Entrega 1 no sale a producción y se usa su fecha de compromiso |
| Prueba de push en el iPhone (G5) | Dueño | 23-dic | Los avisos salen por correo (AVI-05) con aprobación del dueño |
| Límite de uso de la cuenta | — | Diario | Se reparten las sesiones; se usa la fecha de compromiso |

## Ejecución en el repositorio

- Rama `main` y commits atómicos que citan los IDs (`feat(MOT-01): ...`).
- Ninguna entrega se libera con pruebas en rojo ni con casos críticos de UAT en falla.
- Al cerrar cada etapa: revisión de código a fondo (SOLID, seguridad y rendimiento), actualizar este plan y el [CHANGE_LOG](CHANGE_LOG.md).
