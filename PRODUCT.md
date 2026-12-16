# Product

## Register

product

## Users

**Usuario principal:** una persona asalariada en México que cobra **cada semana** (los jueves, por defecto) y además lleva un negocio propio. Piensa en procesos e indicadores: le gusta medir y mejorar. A veces usa pesos y dólares.

**Cuándo y cómo la usa:**

- **Antes de comprar** (en la fila, en el carro, a dos toques de confirmar un pedido de comida): necesita saber en dos segundos si le alcanza y qué le quedaría hasta el próximo cobro.
- **Justo después de gastar:** registra el gasto en tres toques, sin pensar en categorías complicadas.
- **El día de cobro, en la noche** (en casa, con calma, unos 5 minutos): concilia, reparte cada peso, revisa la semana y decide qué ajustar.
- **De vez en cuando,** para ver el panorama: deudas, metas, patrimonio y en qué nivel va.

**En qué equipo:** en el celular y en la PC, las dos completas. El celular es para contestar y registrar en el momento; la PC, para cargar la Foto de hoy, revisar con calma y ver más de un vistazo.

**Trabajo por hacer:** saber cuánto dinero tiene de verdad libre hasta el próximo cobro, darle un destino a cada peso antes de gastarlo, salir de la deuda cara y después construir solvencia, invertir en su negocio y comprar patrimonio, todo sin hojas de cálculo.

**Mañana, quizá:** otras personas con el mismo perfil, si la app se vuelve producto. La arquitectura lo permite desde el día uno, pero el diseño se hace para el primer usuario.

## Product Purpose

Un **director financiero de bolsillo**. Junta en un solo sistema lo que antes eran piezas sueltas de una hoja de cálculo: cubetas, presupuesto, deudas, negocio, metas y revisión semanal. Lo hace sobre tres ideas:

1. **Números confiables.** Lo recibido nunca se mezcla con lo esperado, ni el negocio con lo personal, ni una deuda con un ingreso. Cada peso se aparta una sola vez.
2. **Un orden de prioridades.** Ocho niveles, de "Foto y control" a "Deuda positiva y libertad", uno a la vez. La app siempre dice cuál es el siguiente paso.
3. **Un ciclo cerrado cada jueves.** Conciliar, repartir, gastar con información, revisar y ajustar, con KPIs calculados solos, como un sistema de gestión de calidad aplicado al dinero propio.

**Éxito se ve así:**

- Antes de cualquier compra, la respuesta "¿me alcanza?" llega en menos de 5 segundos y es una cifra en la que confía.
- No entra deuda nueva para consumo.
- El cierre del jueves se hace todas las semanas.
- El gasto no planeado baja semana contra semana.
- El costo mensual de intereses baja, y el usuario sube de nivel.

## Brand Personality

**Clara, directa y alentadora.**

La voz es la de un director financiero que también es tu aliado: va al grano y te motiva. No regaña ni busca que te sientas culpable, pero te dice con claridad dónde está doliendo para poder mejorarlo. Habla de tú, en español de México, con cifras concretas.

- "Te quedan $1,220 libres hasta el jueves 17."
- "Lo no planeado esta semana fue $1,450. Tres de cuatro pedidos fueron al salir tarde. ¿Llevamos comida el miércoles?"
- "Vas en el nivel 2. Te faltan $3,800 para tu colchón."

**Lo que debe sentir:** calma, porque sabe dónde está parado; confianza, porque los números cuadran; e impulso, porque sabe qué sigue.

## Anti-references

Nada de lo que se parezca a esto:

- **Apps de banco saturadas:** menús infinitos, promociones, banners y letras chiquitas.
- **Fintech de juego:** confeti, medallas, rachas, mascotas y celebraciones por todo.
- **Excel con colores:** rejillas, celdas, bordes y totales sueltos.
- **Tableros SaaS genéricos:** tarjetas iguales con ícono, gráficas de adorno y la cifra gigante con degradado.
- **El verde billete y el dorado de "riqueza":** los clichés de color de las apps de dinero.
- **Copy que regaña o que celebra todo.**

La dirección es la contraria: una app *aesthetic*, limpia, súper clara, elegante, simple y sumamente intuitiva, al estilo de Apple. **Referencias:** Apple Wallet y Apple Card (una cifra sobria y confiable, nada sobra), Nu México (español claro y cercano) y Stripe Dashboard (precisión financiera, cifras que se leen como un estado de cuenta).

## Design Principles

1. **Una pregunta, una respuesta.** Cada pantalla contesta una sola pregunta (¿cuánto tengo libre?, ¿me alcanza?, ¿qué vence?, ¿cómo voy?) con una cifra dentro de una oración, no con un tablero.
2. **Toda cifra se puede auditar.** Tocar un número muestra de dónde sale, renglón por renglón. Si la app no puede explicar una cifra, no la muestra.
3. **Capturar no cuesta.** Registrar un gasto toma dos o tres toques. Lo que la app puede calcular o recordar, no lo pregunta.
4. **Siempre un siguiente paso.** La app dice qué sigue (el nivel, la acción de esta semana), no doce indicadores para interpretar.
5. **Calma por defecto, señal cuando importa.** El color tiene dos trabajos: la marca (petróleo) marca dónde se actúa y cuánto se avanza, y los tres estados del dinero (libre, comprometido, faltante) dicen qué pasa. La cifra principal va en una tarjeta de color, como Apple Card; todo lo demás es neutro.

## Accessibility & Inclusion

- WCAG 2.2 AA como piso. Texto de cuerpo con contraste ≥ 4.5:1 y cifras clave ≥ 7:1.
- Ningún estado depende solo del color: siempre lleva texto y forma (ícono o signo).
- Áreas táctiles ≥ 44 × 44 px. En el celular, todo se puede usar con una mano y en vertical; en la PC, todo se puede usar solo con el teclado.
- Tamaños en `rem`, para respetar el tamaño de letra del sistema. Cifras con `tabular-nums`.
- Respeta `prefers-reduced-motion` y `prefers-color-scheme` (claro y oscuro, como el teléfono).
- Español de México. Montos en pesos enteros (`$1,600`) y con centavos solo cuando los hay (`$392.50`); fechas legibles ("jueves 17").
