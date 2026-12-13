---
name: Solvencia
description: Tu director financiero de bolsillo. Cuánto tienes libre hasta el jueves, qué vence y cuál es tu siguiente paso.
colors:
  bg: "oklch(1 0 0)"
  surface: "oklch(0.968 0.004 160)"
  surface-2: "oklch(0.935 0.005 160)"
  sheet-bg: "oklch(1 0 0)"
  ink: "oklch(0.18 0.006 160)"
  muted: "oklch(0.47 0.008 160)"
  hairline: "oklch(0.9 0.004 160)"
  libre: "oklch(0.45 0.105 160)"
  libre-soft: "oklch(0.95 0.03 160)"
  comprometido: "oklch(0.53 0.115 65)"
  comprometido-soft: "oklch(0.965 0.03 80)"
  faltante: "oklch(0.46 0.165 28)"
  faltante-soft: "oklch(0.96 0.025 28)"
  bg-dark: "oklch(0.12 0 0)"
  surface-dark: "oklch(0.215 0.004 160)"
  surface-2-dark: "oklch(0.26 0.005 160)"
  sheet-bg-dark: "oklch(0.165 0.003 160)"
  ink-dark: "oklch(0.965 0.003 160)"
  muted-dark: "oklch(0.72 0.007 160)"
  hairline-dark: "oklch(0.28 0.005 160)"
  libre-dark: "oklch(0.8 0.115 160)"
  libre-soft-dark: "oklch(0.26 0.04 160)"
  comprometido-dark: "oklch(0.82 0.115 75)"
  comprometido-soft-dark: "oklch(0.27 0.04 70)"
  faltante-dark: "oklch(0.74 0.14 30)"
  faltante-soft-dark: "oklch(0.27 0.045 28)"
typography:
  hero:
    fontFamily: "-apple-system, BlinkMacSystemFont, SF Pro Display, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "3.5rem"
    fontWeight: 700
    lineHeight: 1.05
    letterSpacing: "-0.03em"
  title1:
    fontFamily: "-apple-system, BlinkMacSystemFont, SF Pro Display, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 700
    lineHeight: 1.15
    letterSpacing: "-0.02em"
  title3:
    fontFamily: "-apple-system, BlinkMacSystemFont, SF Pro Text, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 700
    lineHeight: 1.3
    letterSpacing: "-0.01em"
  body:
    fontFamily: "-apple-system, BlinkMacSystemFont, SF Pro Text, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 400
    lineHeight: 1.4
    letterSpacing: "normal"
  footnote:
    fontFamily: "-apple-system, BlinkMacSystemFont, SF Pro Text, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.4
    letterSpacing: "normal"
  caption:
    fontFamily: "-apple-system, BlinkMacSystemFont, SF Pro Text, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "0.8125rem"
    fontWeight: 500
    lineHeight: 1.3
    letterSpacing: "normal"
rounded:
  sm: "8px"
  md: "12px"
  lg: "14px"
  pill: "999px"
spacing:
  s1: "4px"
  s2: "8px"
  s3: "12px"
  s4: "16px"
  s5: "20px"
  s6: "24px"
  s7: "32px"
  s8: "40px"
components:
  button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.bg}"
    typography: "{typography.body}"
    rounded: "{rounded.pill}"
    padding: "0 20px"
    height: "50px"
  button-secondary:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    typography: "{typography.body}"
    rounded: "{rounded.pill}"
    padding: "0 20px"
    height: "50px"
  chip:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    typography: "{typography.footnote}"
    rounded: "{rounded.pill}"
    padding: "0 16px"
    height: "38px"
  chip-selected:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.bg}"
    rounded: "{rounded.pill}"
  hero-amount:
    textColor: "{colors.libre}"
    typography: "{typography.hero}"
  hero-amount-short:
    textColor: "{colors.faltante}"
    typography: "{typography.hero}"
  verdict:
    backgroundColor: "{colors.libre-soft}"
    rounded: "{rounded.lg}"
    padding: "16px"
  panel:
    backgroundColor: "{colors.surface}"
    rounded: "{rounded.lg}"
    padding: "16px"
  sheet:
    backgroundColor: "{colors.sheet-bg}"
    rounded: "{rounded.lg}"
    padding: "8px 16px 24px"
  tab-add:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.bg}"
    rounded: "{rounded.pill}"
    size: "34px"
---

# Design System: Solvencia

## 1. Overview

**Creative North Star: "La claridad de Apple Wallet con la seriedad de un estado financiero."**

Solvencia es una herramienta que se abre para contestar una pregunta y se cierra. Todo en la pantalla trabaja para una cifra: cuánto tienes libre hasta el jueves. El sistema es **Restrained**: superficies en blanco o negro puro, tinta neutra con un leve matiz jade y tres colores que solo hablan de dinero. El movimiento es **Responsive**: retroalimentación y cambios de estado de 150 a 280 ms con curvas de salida suaves, sin coreografías.

**Referencias:**

- **Apple Wallet y Apple Card:** una cifra sobria que se toca para ver su desglose; hojas que suben desde abajo.
- **Nu México:** oraciones claras en español.
- **Stripe Dashboard:** cifras alineadas que se leen como estado de cuenta.

**Anti-referencias** (de PRODUCT.md): apps de banco saturadas, fintech de juego, Excel con colores, tableros SaaS genéricos, el verde billete y el dorado de "riqueza", y el copy que regaña o celebra todo.

**Layout en el celular.** Una columna de máximo 430 px con márgenes de 16 px, pensada para una mano. Arriba se lee (libro, fecha, la oración con la cifra); abajo se toca (acciones, barra de pestañas con "Registrar" al centro). El ritmo vertical alterna 24 y 32 px entre secciones; los renglones de lista se separan con líneas finas, no con cajas.

**Layout en la PC.** La misma información, las mismas secciones y los mismos componentes; cambia dónde se dibujan. Los cortes salen del contenido y viven en `index.css` y `lib/screen.ts`:

| Ancho | Qué cambia |
|---|---|
| Hasta 599 px | Celular: una columna de 430 px y barra de pestañas |
| 600 a 899 px | La misma, con columna de 560 px (tableta vertical o ventana angosta) |
| 900 a 1179 px | Menú lateral fijo de 240 px, una columna de 680 px y diálogos centrados |
| Desde 1180 px | Dos columnas (1.3 y 1) en un máximo de 1,120 px |

En dos columnas se ve junto lo que en el celular pide un toque: el Libre con "Cómo salió" abierto, lo que vence con las deudas, y los movimientos como libro (día, concepto, cuenta y monto). Con mucho zoom, la PC usa el diseño del celular.

**Temas.** La app sigue al teléfono. Los dos temas son completos; ninguno es una inversión automática del otro.

## 2. Colors: La paleta de un solo significado

**The Restrained Rule.** Los neutros (`bg`, `surface`, `ink`, `muted`, `hairline`) cubren más del 90 % de cualquier pantalla. El color nunca decora.

**The One Meaning Rule.** Cada color dice una sola cosa y nada más:

- **Libre** (`libre`, jade, hue 160; semilla de paleta `oklch(0.600 0.130 160)`): dinero sin destino y estados a favor. Es el color de la cifra principal.
- **Comprometido** (`comprometido`, ámbar): lo que ya tiene destino, como pagos que vienen y apartados.
- **Faltante** (`faltante`, coral): lo que falta, lo vencido y el tope que se pasó.

**The Ink Action Rule.** La acción principal va en tinta (negro en claro, blanco en oscuro), como los botones de Apple Pay. Las barras de avance (nivel, deuda pagada, topes) también van en tinta: avanzar no es "libre".

**Fondos suaves.** `libre-soft`, `comprometido-soft` y `faltante-soft` solo se usan detrás de una oración que explica ese estado (veredicto de "¿Me alcanza?", jugada sugerida, aviso de intereses).

**Contraste.** El texto de cuerpo supera 4.5:1 en ambos temas (`muted` claro ≈ 6.8:1; `muted` oscuro ≈ 8:1). La cifra principal llega a 7:1 o más: en claro, `libre` ≈ 7.0:1 y `faltante` ≈ 7.8:1 sobre blanco; en oscuro, ≈ 9:1 y ≈ 8:1. `comprometido` en claro supera 5:1.

## 3. Typography

**Una sola familia del sistema.** SF Pro en iPhone; Segoe UI o Roboto en otros equipos. La jerarquía sale de peso y tamaño, con escala fija en `rem` (respeta el tamaño de letra del sistema).

| Nivel | Tamaño | Peso | Uso |
|---|---|---|---|
| Hero | 3.5rem (56 px), −0.03em | 700 | La cifra principal, dentro de una oración |
| Title 1 | 1.75rem (28 px), −0.02em | 700 | Título de pantalla, con `text-wrap: balance` |
| Title 3 | 1.25rem (20 px) | 700 | Títulos de sección y de hoja; la oración del hero va en 500 |
| Body | 1.0625rem (17 px) | 400 o 500 | Texto y renglones |
| Footnote | 0.875rem (14 px) | 400 a 600 | Subtítulos, notas y cifras secundarias |
| Caption | 0.8125rem (13 px) | 500 | Día de la semana, etiquetas |

**The Tabular Rule.** Toda cifra lleva `font-variant-numeric: tabular-nums` y no se parte en dos líneas.

**The Sentence Rule.** La cifra principal nunca va sola con una etiqueta chiquita: siempre dentro de una oración ("Te quedan / $1,600 / libres hasta el jueves 17").

## 4. Elevation

**Plano por defecto.** No hay sombras en tarjetas, botones ni paneles. Las capas se separan por superficie (`surface`, `sheet-bg`) y por el velo del fondo (`backdrop`: negro al 38 % en claro y al 55 % en oscuro). La hoja inferior en oscuro usa `sheet-bg-dark`, un poco más clara que el fondo, para leerse como capa elevada.

## 5. Components

### Buttons

- **Primario:** píldora en tinta, 50 px de alto, texto de 17 px en 600. Uno por pantalla.
- **Secundario:** píldora en `surface`.
- **Plano:** solo texto en tinta, para la tercera opción ("Mejor lo aparto para mi deuda").
- Al presionarse, escala 0.97 en 120 ms. Deshabilitado al 35 % de opacidad.

### Chips

Accesos rápidos de categoría: píldora de 38 px en `surface`; la seleccionada pasa a tinta. Se acomodan en filas que se envuelven.

### Segmented control

Contenedor `surface` con radio de 12 px; la opción activa en `bg` (`surface-2` en oscuro). Para "Planeado / Improvisado", "Por fecha / Por deuda" y el tema.

### Rows

Renglón de 60 px mínimo con línea fina inferior: fecha en columna de 44 px (día de la semana o mes, y número), título y subtítulo, y monto a la derecha con el color de su estado. Todo el renglón es tocable cuando lleva a un detalle.

### Statement

El desglose "Cómo salió" se escribe como estado de cuenta: concepto con su detalle debajo, monto con signo a la derecha y un total separado por una línea de 2 px en tinta.

### Sheet

Hoja inferior con radio de 14 px arriba, agarradera de 36 × 5 px, título y cerrar. Sube en 280 ms; se cierra con el botón, al tocar el velo o con Escape. Mientras está abierta, el resto es inerte y el foco no sale de la hoja.

### Hero

Oración en Title 3 (500, `muted`), la cifra en Hero (color de su estado) y la continuación con el dato clave en tinta. La cifra es un botón que abre su desglose.

### Side menu (PC)

Superficie `menu-bg`, sin línea que la separe. Arriba, los dos libros en un segmented control y "Registrar" en tinta (Alt + N); después las cuatro secciones, y Ajustes al pie. La sección activa va en `surface-2` y tinta. Las secciones son enlaces, para poder abrirlas en otra pestaña.

### Dialog (PC)

La hoja inferior es un gesto de teléfono: en la PC la misma hoja es un diálogo de 480 px, centrado y anclado arriba, que aparece en 220 ms. Conserva foco, Escape y el botón que guarda siempre a la vista.

### Hover (PC)

Solo con puntero: los renglones tocables toman fondo `surface` sin mover su contenido, y los enlaces marcan su subrayado. Nada depende del hover para entenderse.

### Tab bar

Cinco espacios: Hoy, Movimientos, **Registrar** (círculo de 34 px en tinta), Compromisos y Plan. Etiquetas de 11 px alineadas en una misma línea base; la pestaña activa en tinta.

## 6. Do's and Don'ts

### Do:

- **Do** contestar cada pantalla con una oración que contiene la cifra.
- **Do** hacer que toda cifra se pueda tocar para ver su desglose.
- **Do** usar el color solo para los tres estados del dinero, siempre con texto o signo.
- **Do** dejar el avance en tinta neutra.
- **Do** respetar el tema claro u oscuro del teléfono y `prefers-reduced-motion`.
- **Do** escribir botones con verbo + objeto ("Registrar $380", "Abonar a Tarjeta Oro").

### Don't:

- **Don't** parecer una app de banco saturada: menús infinitos, promociones o letras chiquitas.
- **Don't** parecer fintech de juego: confeti, medallas, rachas o mascotas.
- **Don't** parecer Excel con colores: rejillas, bordes de celda o totales sueltos.
- **Don't** parecer un tablero SaaS genérico: tarjetas iguales con ícono ni la cifra gigante con etiqueta chiquita y degradado.
- **Don't** usar el verde billete ni el dorado de "riqueza".
- **Don't** escribir copy que regaña o que celebra todo, ni usar guiones largos en la interfaz.
- **Don't** usar sombras, degradados ni *glassmorphism*. Si parece que lleva sombra, sobra.
