# Design brief: MVP (impeccable · shape)

**Estado:** ✓ confirmado por el dueño el 2026-12-09, con nombre **Solvencia** y jade como color de "libre". Ajustado el 10-dic con la revisión adversarial (reglas del reparto, del cierre y del día de cobro).
**Insumos:** [PRODUCT.md](../PRODUCT.md), [DESIGN.md](../DESIGN.md) y las cuatro rondas de entrevista del 9-dic.

## 1. Resumen

La primera versión de un director financiero de bolsillo para una persona que cobra cada semana. Contesta en dos segundos cuánto dinero tiene libre hasta el próximo cobro, ayuda a decidir antes de comprar, junta todo lo que vence en una sola agenda y cierra cada semana con una revisión corta que dice qué ajustar y cuál es el siguiente nivel.

## 2. Acción principal

**Saber cuánto tengo libre hasta el jueves y decidir con eso.** Todo lo demás (capturar, abonar, cerrar la semana) existe para que esa cifra sea cierta.

## 3. Dirección de diseño

- **Estrategia de color: Restrained.** Superficies en blanco o negro puro, tinta neutra y tres colores con un solo significado: **jade = libre** (semilla `oklch(0.600 0.130 160)`), **ámbar = comprometido o apartado**, **coral = faltante o vencido**. La acción principal y el avance van en tinta, como los botones de Apple Pay.
- **Escena:** "Jueves 9:40 de la noche, en el carro al salir del trabajo, con el celular en una mano y a dos toques de pedir la cena. Necesita saber si le alcanza sin pensar". La otra escena es el cierre del jueves en casa, con calma. Las dos son de noche o con luz mixta, y el teléfono decide: **la app sigue el tema del sistema.** Ambos temas se diseñan completos, y el oscuro es el de las escenas clave.
- **Referencias ancla:**
  - **Apple Wallet / Apple Card:** saldo sobrio que se toca para ver el desglose; hojas que suben desde abajo.
  - **Nu México:** oraciones claras en español; nada de jerga bancaria.
  - **Stripe Dashboard:** cifras alineadas que se leen como estado de cuenta.

## 4. Alcance

| Dimensión | Decisión |
|---|---|
| Fidelidad | Alta: prototipo navegable con el sistema visual final |
| Amplitud | El flujo completo del MVP (pantallas de la § 5) |
| Interactividad | Prototipo interactivo en HTML, CSS y JS sin framework, con datos de ejemplo rotulados. Tamaño de teléfono (390 × 844) |
| Intención | Validar dirección y flujo antes de construir la app real (Laravel API + React PWA) |

## 5. Estrategia de layout

Una columna, pensada para una mano. Arriba se lee, abajo se toca. Barra inferior con 4 pestañas (**Hoy · Movimientos · Compromisos · Plan**) y el botón **+ Registrar** al centro, siempre al alcance del pulgar.

| Pantalla | Pregunta que contesta | Jerarquía |
|---|---|---|
| **Hoy** | ¿Cuánto tengo libre hasta el jueves? | La oración con la cifra grande ("Te quedan **$1,600** libres hasta el jueves 17") manda. Abajo: dos acciones (¿Me alcanza?, Abonar a deuda), "Hasta el jueves" (lo que vence), "Tu nivel" y los topes y apartados de la semana. Arriba, el selector de libro: **Personal ▾ / Mi negocio** |
| **Cómo salió** (hoja) | ¿De dónde sale esa cifra? | Desglose como estado de cuenta: en cuentas − pagos hasta el jueves − reserva de tarjetas − esencial pendiente − apartados = libre. Cada renglón se puede tocar |
| **Registrar gasto** (hoja) | — | Monto grande, accesos a gastos frecuentes, cuenta por defecto y un toque para "planeado / improvisado". Tres toques en total |
| **¿Me alcanza?** (hoja) | Si compro esto, ¿cómo quedo? | "Te quedarían **$1,220** hasta el jueves", más el efecto en su **tope** ("y **$120** para comer fuera"). Opciones: **Lo compro** · **Lo pienso 24 h** · **Mejor lo aparto** (a deuda o a una meta) |
| **Abonar a deuda** (hoja) | ¿Cuánto baja? | Elegir deuda y monto. Muestra el saldo nuevo y de dónde sale el dinero |
| **Compromisos** | ¿Qué debo y qué vence? | Agenda por fecha hasta el próximo cobro y después. Cada deuda muestra saldo, siguiente pago y avance. Tarjeta: corte, fecha límite, pago mínimo, pago sin intereses, interés estimado y meses sin intereses vivos. Marca "por nómina" donde aplica |
| **Cierre del jueves** | ¿Cómo me fue y qué ajusto? | 4 pasos cortos: **1 Concilia** tus saldos; **2 Reparte** el cobro en dos capas (lo obligado hasta el próximo cobro y el resto con tus reglas); **3 Tu semana** (3 cifras, dónde dolió y 3 preguntas precargadas); **4 Ajusta** (una acción). Termina con el avance de nivel |
| **Plan** | ¿En qué nivel voy y qué sigue? | La escalera de niveles con el actual marcado, su criterio de salida medible y los indicadores |
| **Libro del negocio** | ¿Cuánto tiene el negocio y cuánto me puedo retirar? | Caja, impuestos apartados (IVA e ISR), utilidad sin IVA y el retiro disponible |
| **Foto de hoy** (primer uso) | ¿Dónde estoy parado? | Carga guiada: cobro, cuentas, deudas, lo que vence y gasto esencial. Al terminar aparece la primera cifra "Libre" |

## 6. Estados clave

| Estado | Qué ve y qué siente |
|---|---|
| Normal | Cifra en jade y oración tranquila |
| Libre negativo | "Te faltan **$550** para llegar al jueves" en coral, con la jugada sugerida |
| Hoy cobras | "Hoy cobras **$7,850**. Dale destino" lleva directo al cierre; el ciclo nuevo empieza al registrar el depósito |
| Algo vencido | El renglón en coral con "venció ayer" y la acción **Pagar ahora** |
| Sin conexión | Se captura igual. Una marca discreta "Sin conexión" y sin bloqueos |
| Recién capturado | Aviso en línea: "Listo. Te quedan $1,220 libres hasta el jueves 17" |
| Primer uso | Nada de pantallas vacías: arranca la Foto de hoy |
| Cargando | Esqueleto con la forma de la oración y la cifra, no un spinner |
| Error al guardar | "No se guardó todavía; lo intento solo en cuanto haya red". El dato nunca se pierde |
| Saldo viejo | Si falta un saldo, la cifra lo dice ("sin la tarjeta Oro, que no has actualizado") |

## 7. Modelo de interacción

- **Hojas que suben desde abajo** para registrar, abonar y ver el desglose. Se cierran con un botón, al tocar el velo o con Escape.
- **Toda cifra es un botón** que abre su desglose.
- Al guardar, la cifra principal se actualiza con una transición corta (150 a 250 ms, curva de salida exponencial). Con `prefers-reduced-motion` el cambio es instantáneo.
- El teclado numérico es el del sistema (`inputmode="decimal"`); la cifra que se escribe se ve grande.
- "Planeado / improvisado" es un interruptor de un toque. Por defecto queda en planeado si la categoría es esencial o el gasto cabe en su tope (RN-13); en otro caso, improvisado.
- Nada depende de *hover*. Todas las áreas táctiles miden ≥ 44 px.

## 8. Contenido

- **Voz:** clara, directa y alentadora (PRODUCT.md). Oraciones con la cifra adentro. Botones con verbo + objeto ("Registrar gasto", "Abonar $500").
- **Rangos reales:** gastos de $15 a $5,000; cobros de $5,000 a $50,000 (aguinaldo); 2 a 8 cuentas; 1 a 10 deudas; 0 a 8 pagos por ciclo; 2 libros.
- **Datos del prototipo:** **de ejemplo y rotulados así en cada pantalla** (el repo es público). Instituciones genéricas ("Banco Norte", "Tarjeta Oro", "Préstamo en línea") y el libro de negocio como "Mi negocio".
- **Formato:** pesos enteros (`$1,600`) y centavos solo cuando los hay (`$392.50`); fechas como "jueves 17"; ciclos de jueves a miércoles.
- **Imágenes:** ninguna. La app es tipográfica; los íconos son de una sola familia de trazo y solo donde ayudan a reconocer.

## 9. Referencias de impeccable para construir

`layout.md` (ritmo y espaciado), `typeset.md` (escala y cifras tabulares), `interaction-design.md` (hojas y formularios), `colorize.md` (OKLCH y tema oscuro), `adapt.md` (zonas seguras y una mano) y `clarify.md` (microcopy y errores).

## 10. Preguntas abiertas

Ninguna. El 9-dic el dueño confirmó el brief, el nombre **Solvencia** (vive en configuración; el repo sigue siendo `MoneyManagementTool`) y el jade como único color de "libre".

> El paso de exploración con imágenes generadas se omite: este entorno no tiene generación nativa de imágenes. El brief es la referencia visual.
