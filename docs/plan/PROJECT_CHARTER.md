---
type: project-charter
project: solvencia
status: linea-base-propuesta
updated: 2026-12-10
---

# Project Charter: Solvencia

> Repositorio público: este documento no contiene datos personales. Los datos reales, el análisis del archivo anterior y la infraestructura viven en las notas privadas del dueño.

## Objetivo

Construir **Solvencia**, un director financiero de bolsillo (app web instalable en el celular) que dé a su usuario números confiables, un orden de prioridades y un ciclo semanal cerrado para administrar su dinero personal y el de su negocio sin hojas de cálculo. La primera versión debe estar en uso **a más tardar el martes 22 de diciembre de 2026**, a tiempo para el cobro del 24 (meta: viernes 18).

## Problema actual vs. solución propuesta

### El problema

Quien administra su dinero con hojas de cálculo suele tener todas las piezas (cubetas, presupuesto, compromisos, ideas de negocio, objetivos, revisión semanal), pero sueltas:

1. **Los números no son confiables.** Lo esperado se suma como disponible, los totales se teclean y lo personal se mezcla con el negocio. Si no confías en el número, no lo usas para decidir.
2. **No hay un orden de prioridades.** Las metas grandes conviven sin una secuencia que diga qué va primero.
3. **El ciclo no se cierra.** Se planea, pero no se revisa contra lo real ni se decide qué ajustar.
4. **No se sabe qué vence antes del próximo cobro.**

El resultado: decisiones de gasto sin información en el momento que importa y la sensación de tener "todas las piezas sin que haga click".

### La solución

Un sistema con tres ideas, en una app de captura mínima:

1. **Números confiables.** Cada peso se aparta una sola vez. Lo recibido nunca se mezcla con lo esperado, ni el negocio con lo personal, ni una deuda con un ingreso.
2. **Orden de prioridades por niveles.** Ocho niveles, de "Foto y control" a "Deuda positiva y libertad", con criterios de salida medibles.
3. **Ciclo cerrado cada jueves.** Concilias, repartes el cobro, decides con "¿Me alcanza?" y cada jueves revisas tres cifras, el Pareto de lo no planeado y eliges un ajuste.

El método completo está en [METODO.md](../METODO.md).

## Entregables concretos

| # | Entregable | Fecha |
|---|---|---|
| P1 | Paquete de planeación (este directorio) con revisión adversarial, [PRODUCT.md](../../PRODUCT.md), [DESIGN.md](../../DESIGN.md), [brief de diseño](../design-brief.md) y [prototipo navegable](../../prototype/) | 10-dic ✓ |
| P2 | [El método](../METODO.md): "el libro de los mejores" aplicado a este sistema | 10-dic ✓ |
| E1 | **Entrega 1 · Orden:** Foto de hoy y prestaciones por cobrar, dos libros (Personal y negocio), "Libre hasta el jueves" con desglose, registrar gasto, ¿Me alcanza?, compromisos y tarjetas (corte, cargos, límite, meses sin intereses), crédito por nómina, abonos y apartados. En producción, instalable | Meta vie 18-dic · compromiso mar 22-dic |
| E2 | **Entrega 2 · Ciclo:** cierre del jueves (concilia, reparte en dos capas, tu semana y ajuste), Pareto, niveles 1 a 4, Lo pienso 24 h, avisos push con correo de respaldo y captura sin señal | Meta jue 24-dic · compromiso jue 31-dic |
| U1 | Tres cierres reales y estabilización | Meta jue 7-ene · compromiso jue 14-ene |
| F2 | **Fase 2 · Estrategia:** estados financieros, cierre mensual, KPIs completos, importación, Banxico, MRR del negocio y llaves de acceso | Meta vie 12-feb · compromiso vie 19-feb |
| F3 | **Fase 3 · Patrimonio:** inversiones con rendimiento real, INFONAVIT, Afore, PPR, terreno, deuda positiva e ingreso pasivo (niveles 5 a 8) | Meta mié 31-mar · compromiso vie 9-abr |

## Fuera de alcance

| Qué | Por qué |
|---|---|
| Conexión automática con bancos (open banking) | Costo y complejidad; primero un ciclo completo de captura manual |
| Facturación electrónica (CFDI) del negocio | Es otro sistema; aquí se registran el cobro, el IVA y el ISR estimado |
| Asesoría de inversión personalizada o recomendación de instrumentos | La app ordena y mide; las decisiones de inversión son del usuario. El método da criterios, no productos |
| Conexión con otras apps del autor | Decisión del dueño: son mundos separados |
| Registro abierto, planes de pago y landing de producto | Solo si se decide volverla producto (Fase 4, con Go propio) |
| App nativa en tiendas | Una PWA instalable cubre el uso |

## Stakeholders y roles

| Interesado | Rol | Responsabilidad |
|---|---|---|
| Dueño del producto | Patrocinador, dueño y usuario principal | Decide alcance, aprueba el Go y cada entrega, hace la Foto de hoy, el UAT y los cierres semanales |
| Claude Code | Construcción | Diseña, programa, prueba y despliega por sesiones; mantiene la documentación al día |
| Usuarios futuros | Solo si se vuelve producto | Validarán la Fase 4 |

Detalle en [STAKEHOLDERS.md](STAKEHOLDERS.md).

## Criterios de éxito

| Criterio | Meta medible | Cómo se mide | Cuándo |
|---|---|---|---|
| La app está en uso | Uso diario desde la Entrega 1 | Movimientos registrados por día | Desde el 22-dic a más tardar |
| Captura sin fricción | Un gasto en 3 toques y ≤ 10 s ("+ Registrar → monto → acceso rápido → Registrar") | TC-010 cronometrado | UAT de E1 |
| Decisión al momento | "¿Me alcanza?" responde en < 200 ms (NFR-02) | TC-013 en el celular | UAT de E1 |
| Números confiables | La conciliación de cada cierre difiere ≤ $50 de los saldos reales | Paso 1 del cierre | Cada jueves |
| El ciclo se sostiene | 8 de 8 cierres en las primeras 8 semanas | Registro de cierres | 11-feb-2027 |
| Menos gasto no planeado | −30 % entre la línea base (2 primeras semanas de uso, 18 al 31-dic) y las semanas 7 y 8 | KPI del cierre | 11-feb-2027 |
| Cero deuda nueva para consumo | $0 de deuda cara nueva (RN-17) | KPI del cierre | Cada jueves |
| Avance de nivel | Subir al menos un nivel en las primeras 12 semanas | Plan | 11-mar-2027 |

## Presupuesto

| Concepto | Monto | Estado |
|---|---|---|
| Servidor y dominio | $0 adicional: infraestructura existente del dueño | Confirmado |
| Construcción | 183 h de sesión, sin costo externo (MVP 103 h; ver [BUILD_PLAN.md](BUILD_PLAN.md)) | Línea base propuesta |
| Tipo de cambio (Banxico SIE) | $0: API pública con token gratuito | Fase 2 |

## Supuestos y restricciones

- El usuario cobra **cada semana, los jueves**. Si el jueves es inhábil, la fecha de cobro se mueve en la app.
- La construcción ocurre en sesiones de Claude Code: 7 h por día del 10 al 23-dic y 4 h después. **Restricción real:** la cuenta tiene límite de uso por ventana de 5 horas.
- La PC de desarrollo no tiene PHP, Node ni MySQL: el entorno se instala en la Etapa 1 (G1).
- **El repositorio es público** mientras se construye. Nunca contiene datos reales, credenciales ni detalles de infraestructura; las pruebas usan datos ficticios.

## Riesgos principales

1. **Abandonar la captura.** Mitigación: captura en 3 toques, recordatorio diario y cierre corto con respuestas precargadas.
2. **Un número equivocado destruye la confianza.** Mitigación: partida doble, una prueba por regla de negocio, revisión adversarial y conciliación en cada cierre.
3. **Datos financieros en un servidor compartido con otros sitios.** Mitigación: condición de seguridad G3 antes de cargar datos reales, aislamiento y 2FA.
4. **El alcance crece** (inversiones, terrenos, producto). Mitigación: niveles y fases; lo que no está en la entrega va al CHANGE_LOG.

Registro completo en [RIESGOS.md](RIESGOS.md).

## Aprobación

| Rol | Interesado | Fecha | Medio |
|---|---|---|---|
| Patrocinador y dueño | Dueño del producto | Pendiente (Go/No-Go) | [GO-NO-GO.md](GO-NO-GO.md) |
