# Prototipo navegable de Solvencia

Prototipo de alta fidelidad en HTML, CSS y JavaScript, sin dependencias. Sirve para validar la dirección de diseño y los flujos antes de construir la app real (Laravel API + React PWA). **Todos los datos son de ejemplo.**

## Cómo verlo

1. Abre `index.html` en el navegador.
2. Activa la vista de dispositivo móvil (en Chrome o Edge: F12 → ícono de dispositivo → 390 × 844).
3. Navega con la barra inferior. El engrane (arriba a la derecha) cambia el tema y los estados de demostración.

## Qué funciona

- **Hoy:** la cifra "Libre hasta el jueves" se calcula en vivo (cuentas para vivir − pagos hasta el jueves − reserva de la tarjeta − esencial pendiente − apartados). Tócala para ver "Cómo salió".
- **Registrar gasto** (botón central): las cifras se mueven como en la app real. Una compra con tarjeta pasa completa al apartado de pago de la tarjeta; un súper planeado no mueve el Libre mientras quepa en lo reservado.
- **¿Me alcanza?:** escribe un monto y elige una categoría. Puedes comprarlo, pensarlo 24 horas o apartarlo para tu deuda (solo se aparta lo que está libre).
- **Abonar a deuda**, **Compromisos** (por fecha o por deuda) y el **detalle de la tarjeta** (corte, fecha límite, pago sin intereses, intereses estimados y meses sin intereses).
- **Cierre del jueves** en 4 pasos (concilia, reparte en dos capas, tu semana y ajusta), **Plan** con los 8 niveles e indicadores, el **libro del negocio** (toca "Personal ▾") y la **Foto de hoy** (primer uso).

## Parámetros para abrir un estado

| Parámetro | Valores | Ejemplo |
|---|---|---|
| `tema` | `claro`, `oscuro` (si se omite, sigue al sistema) | `index.html?tema=oscuro` |
| `demo` | `negativo`, `cobro`, `offline`, `cargando`, `primer-uso` | `index.html?demo=negativo` |
| `sheet` | `desglose`, `registrar`, `alcanza`, `abonar`, `ajustes` | `index.html?sheet=alcanza&monto=380` |
| `monto` | número (precarga la hoja) | `&monto=380` |
| `cat` | categoría para la hoja | `&cat=Café` |
| `vista` | `deuda` (en Compromisos) | `index.html?vista=deuda#compromisos` |
| `#pantalla` | `hoy`, `movimientos`, `compromisos`, `plan`, `potencia`, `deuda-oro`, `cierre-1` a `cierre-4` | `index.html#cierre-2` |

## Capturas

`capturas/` tiene 20 pantallas a 390 de ancho con densidad 2x, generadas con Edge sin interfaz; todas llevan el rótulo "Datos de ejemplo". En Windows se ven con Segoe UI; en iPhone la app usa SF Pro.
