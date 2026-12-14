---
type: mockups
project: solvencia
status: confirmado
updated: 2026-12-13
---

# Pantallas y flujos: Solvencia

La dirección visual y sus razones están en el [brief de diseño](../design-brief.md) (impeccable, confirmado el 9-dic y ajustado el 10-dic). El sistema visual está en [DESIGN.md](../../DESIGN.md) y el prototipo navegable en [`prototype/`](../../prototype/). Todas las pantallas llevan el rótulo "Datos de ejemplo".

## 1. Brief de diseño (resumen)

| Elemento | Decisión |
|---|---|
| Registro | `product`: la interfaz sirve a la tarea |
| Escena | Jueves en la noche, en el carro al salir del trabajo o en casa, con el celular en una mano, a dos toques de pedir la cena; y el cierre del jueves, con calma |
| Tema | Sigue al teléfono (claro u oscuro); ambos diseñados completos |
| Color | *Restrained*: blanco o negro puro, tinta neutra y un significado por color: jade = libre, ámbar = comprometido, coral = faltante o vencido. La acción principal y el avance van en tinta |
| Referencias | Apple Wallet y Apple Card, Nu México, Stripe Dashboard |
| Anti-referencias | Banco saturado, fintech de juego, Excel con colores, tablero SaaS genérico |
| Tipografía | Una sans del sistema (SF Pro en iPhone), cifras tabulares, cifra principal de 56 px dentro de una oración |
| Tacto | Áreas ≥ 44 px, una mano, hojas que suben desde abajo, nada depende de *hover* |
| Voz | Clara, directa y alentadora, sin culpa |
| Accesibilidad | WCAG 2.2 AA, cifra principal ≥ 7:1, `prefers-reduced-motion` y `prefers-color-scheme` |

## 2. Flujo de navegación

```
Primer uso ─► Foto de hoy (5 pasos) ─► Hoy

Hoy ─┬─► Cómo salió (hoja)
     ├─► ¿Me alcanza? (hoja) ─► Lo compro | Lo pienso 24 h | Mejor lo aparto
     ├─► Abonar a deuda (hoja)
     ├─► Hasta el jueves ─► Detalle de deuda ─► Abonar
     ├─► Tu nivel ─► Plan
     └─► Personal ▾ / Mi negocio ─► Libro del negocio ─► Registrar cobro | Retirarme

+ Registrar (siempre) ─► Registrar gasto (hoja)
Movimientos ─► Todo | Sin planear
Compromisos ─► Por fecha | Por deuda ─► Detalle
Plan ─► Niveles, indicadores ─► Cierre del jueves
Jueves de cobro (aviso) ─► registra el depósito ─► Cierre: 1 Concilia ─► 2 Reparte ─► 3 Tu semana ─► 4 Ajusta ─► Hoy
```

## 3. Pantallas

| # | Pantalla | Pregunta que contesta | Captura |
|---|---|---|---|
| 1 | Hoy | ¿Cuánto tengo libre hasta el jueves? | [claro](../../prototype/capturas/01-hoy-claro.png) · [oscuro](../../prototype/capturas/02-hoy-oscuro.png) · [completa](../../prototype/capturas/19-hoy-completo.png) |
| 2 | Cómo salió (hoja) | ¿De dónde sale esa cifra? | [ver](../../prototype/capturas/03-como-salio.png) |
| 3 | ¿Me alcanza? (hoja) | Si compro esto, ¿cómo quedo? | [ver](../../prototype/capturas/04-me-alcanza.png) |
| 4 | Registrar gasto (hoja) | (acción en 3 toques) | [ver](../../prototype/capturas/05-registrar.png) |
| 5 | Abonar a deuda (hoja) | ¿Cuánto baja y de dónde sale? | [ver](../../prototype/capturas/18-abonar.png) |
| 6 | Compromisos | ¿Qué debo y qué vence? | [ver](../../prototype/capturas/06-compromisos.png) |
| 7 | Detalle de tarjeta | ¿Cuánto pago y cuánto me cuesta? | [ver](../../prototype/capturas/07-tarjeta.png) |
| 8 | Cierre 1 · Concilia | ¿La app dice lo mismo que mis bancos? | [ver](../../prototype/capturas/08-cierre-concilia.png) |
| 9 | Cierre 2 · Reparte | ¿A dónde va cada peso de este cobro? | [ver](../../prototype/capturas/09-cierre-reparto.png) |
| 10 | Cierre 3 · Tu semana | ¿Cómo me fue y dónde dolió? | [ver](../../prototype/capturas/10-cierre-semana.png) |
| 11 | Cierre 4 · Ajusta | ¿Qué cambio la semana que entra? | [ver](../../prototype/capturas/11-cierre-ajusta.png) |
| 12 | Plan | ¿En qué nivel voy y qué sigue? | [ver](../../prototype/capturas/12-plan.png) · [completa](../../prototype/capturas/20-plan-completo.png) |
| 13 | Libro del negocio | ¿Cuánto tiene el negocio y cuánto me puedo retirar? | [ver](../../prototype/capturas/15-negocio.png) |
| 14 | Foto de hoy | ¿Dónde estoy parado? | [ver](../../prototype/capturas/16-foto-de-hoy.png) |
| 15 | Movimientos | ¿En qué se fue? | [ver](../../prototype/capturas/17-movimientos.png) |
| 16 | Lo quiero comprar | ¿Qué estoy pensando comprar y qué decidí? | En la app (`/quiero`), sin captura del prototipo |

## 4. Estados que deben existir

| Estado | Comportamiento | Captura |
|---|---|---|
| Libre negativo | "Te faltan $X para llegar al jueves" en coral, con una jugada sugerida | [ver](../../prototype/capturas/13-libre-negativo.png) |
| Hoy cobras | "Hoy cobras $X. Dale destino" y entrada directa al cierre; el ciclo nuevo empieza al registrar el depósito | [ver](../../prototype/capturas/14-hoy-cobras.png) |
| Sin conexión | Marca discreta en el menú, desde cuándo son los datos y cuántos gastos están por enviarse; registrar funciona igual | Prototipo: Ajustes → Sin conexión |
| Sin conexión después del día de cobro | "Tu libre está por actualizar": los datos guardados ya no alcanzan para una cifra honesta | En la app |
| Cargando | Esqueleto con la forma de la oración y la cifra | Prototipo: Ajustes → Cargando |
| Primer uso | Foto de hoy en lugar de una pantalla vacía | 16 |
| Recién capturado | Aviso: "Listo. Te quedan $X libres hasta el jueves" | Prototipo |
| Pago vencido | Renglón y cifra en coral con "Pagar ahora" | En la app |
| Saldo viejo | Sección "Por confirmar" en Hoy, con cada cuenta y tarjeta sin actualizar | En la app |
| Gasto sin red | "Guardado sin conexión. Te quedan $X libres…" y sección "Por enviar" en Movimientos | En la app |
| Gasto que el servidor rechaza | Se queda en "Por enviar" con su motivo, para quitarlo o registrarlo bien | En la app |

## 5. Notas transversales de UX

- Una pregunta por pantalla y la cifra dentro de una oración.
- Toda cifra se toca para ver su desglose.
- El color nunca decora: el avance va en tinta neutra.
- Pesos enteros y centavos solo cuando los hay.
- Sin guiones largos en el texto de la interfaz; botones con verbo + objeto.
- Los textos se miden en iPhone real en la UAT (la captura usa la fuente de Windows).
