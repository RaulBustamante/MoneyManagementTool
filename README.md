# Solvencia

**Tu director financiero de bolsillo.** Cuánto tienes libre hasta el jueves, qué vence y cuál es tu siguiente paso.

> Repositorio `MoneyManagementTool` · nombre de producto **Solvencia** (vive en configuración).
> **Estado:** la Entrega 1 · Orden está en producción desde el 13-dic-2026, en celular y PC: Foto de hoy, registrar en 3 toques, deudas y tarjetas, agenda, ¿Me alcanza?, apartados y libro del negocio. La Entrega 2 · Ciclo también está en producción desde ese día: cierre del jueves completo, reparto del cobro, niveles 1 a 4, "Lo pienso 24 horas", avisos y uso sin conexión. Falta que el dueño la confirme con sus datos (UAT). La Etapa 4 · Uso real empezó el 16-dic con un ensayo sobre datos de ejemplo, que se borran de un toque, y la sección "Contra tu inicio" con la línea base de beneficios. La Fase 2 · Estrategia quedó en producción el mismo 16-dic: "Tus números" (estados financieros del mes e historia), importar estados de cuenta CSV, el FIX de Banxico automático, clientes y MRR, inversiones únicas con su recuperación y deudas liquidadas. La Fase 3 · Patrimonio también quedó terminada ese día: Afore, PPR e INFONAVIT con su valor de hoy y rendimiento después de inflación (UDI), retiro deducible, metas de patrimonio, deuda positiva, simulador, ingreso pasivo y los niveles 5 a 8.

<p>
  <img src="prototype/capturas/01-hoy-claro.png" alt="Pantalla Hoy en tema claro: Te quedan $1,600 libres hasta el jueves 17" width="230">
  <img src="prototype/capturas/04-me-alcanza.png" alt="¿Me alcanza? en tema oscuro: con $380 te quedarían $1,220" width="230">
  <img src="prototype/capturas/09-cierre-reparto.png" alt="Cierre del jueves: el cobro repartido en dos capas, sin pesos sin destino" width="230">
</p>

## Qué es

Una app web instalable en el celular para administrar el dinero personal y el de un negocio propio como lo haría un director financiero, sobre tres ideas:

1. **Números confiables.** Cada peso se aparta una sola vez. Lo esperado no se mezcla con lo recibido, el negocio no se mezcla con lo personal y una deuda nunca es ingreso.
2. **Un orden de prioridades.** Ocho niveles, de "foto y control" a "deuda positiva y libertad", con criterios de salida medibles.
3. **Un ciclo cerrado cada jueves.** Reparte el cobro, decide con "¿Me alcanza?", revisa la semana en tres cifras y elige un ajuste.

El método completo, con los mejores libros de finanzas personales adaptados a México, está en **[docs/METODO.md](docs/METODO.md)**.

## Documentos

| Documento | Para qué |
|---|---|
| [PRODUCT.md](PRODUCT.md) | Usuarios, propósito, personalidad y principios de diseño (impeccable) |
| [DESIGN.md](DESIGN.md) | Sistema visual: tokens, tipografía y componentes (impeccable) |
| [docs/design-brief.md](docs/design-brief.md) | Brief de diseño confirmado |
| [docs/METODO.md](docs/METODO.md) | El método: reglas, niveles, ciclo e indicadores |
| [docs/plan/PROJECT_CHARTER.md](docs/plan/PROJECT_CHARTER.md) | Objetivo, problema, entregables, fuera de alcance y criterios de éxito |
| [docs/plan/REQUIREMENTS.md](docs/plan/REQUIREMENTS.md) | Requisitos con ID, reglas de negocio y casos de uso |
| [docs/plan/DATA_SOURCES.md](docs/plan/DATA_SOURCES.md) | Fuentes, modelo en partida doble y esquema |
| [docs/plan/ARCHITECTURE.md](docs/plan/ARCHITECTURE.md) | Arquitectura y decisiones D-01 a D-54 |
| [docs/plan/MOCKUPS.md](docs/plan/MOCKUPS.md) | Pantallas, flujos y estados |
| [docs/plan/BUILD_PLAN.md](docs/plan/BUILD_PLAN.md) | Etapas, horas, hitos, ruta crítica y Gantt |
| [docs/plan/RIESGOS.md](docs/plan/RIESGOS.md) | Registro de riesgos |
| [docs/plan/STAKEHOLDERS.md](docs/plan/STAKEHOLDERS.md) | Interesados, RACI y comunicación |
| [docs/plan/UAT_CHECKLIST.md](docs/plan/UAT_CHECKLIST.md) | 78 casos de aceptación (36 críticos) |
| [docs/plan/GO-NO-GO.md](docs/plan/GO-NO-GO.md) | 12 checkpoints, condiciones y recomendación |
| [docs/plan/CHANGE_LOG.md](docs/plan/CHANGE_LOG.md) | Bitácora de cambios de alcance |
| [app/public/manual-solvencia.pdf](app/public/manual-solvencia.pdf) | Manual de uso en PDF; se genera de la guía con `npm run manual` |
| [docs/ENTORNO.md](docs/ENTORNO.md) | Entorno local: versiones, `php.ini`, base de datos y cómo recuperarla |

## Ver el prototipo

Abre [`prototype/index.html`](prototype/) en el navegador, de preferencia con el modo de dispositivo móvil (390 × 844). Detalles en [prototype/README.md](prototype/README.md).

## Stack y estructura

Laravel 13 (PHP 8.4) como API, React + TypeScript + Vite como PWA y MySQL 8, en un servidor propio. Partida doble con montos en centavos. Ver [ARCHITECTURE.md](docs/plan/ARCHITECTURE.md).

| Carpeta | Qué hay |
|---|---|
| [`api/`](api/) | API: modelo, motor del Libre, acceso y pruebas ([README](api/README.md)) |
| [`app/`](app/) | PWA: pantallas, hojas de captura y módulo de reglas ([README](app/README.md)) |
| [`prototype/`](prototype/) | Prototipo navegable y capturas |
| [`docs/`](docs/) | Método, plan y entorno ([ENTORNO.md](docs/ENTORNO.md)) |
| [`ops/`](ops/) | Servidor: instalación, despliegue, respaldo ([README](ops/README.md)) |

Cada push corre el CI: pruebas de la API contra MySQL 8.0 y 8.4, pruebas y build de la PWA, recorridos completos en teléfono, iPhone y PC, y revisión de secretos.

## Privacidad

Este repositorio es público mientras se construye. **No contiene datos reales de nadie:** el prototipo y las pruebas usan datos de ejemplo (rotulados así en cada captura), y ningún secreto ni detalle de infraestructura entra a git.

## Licencia

Todos los derechos reservados. El código es visible, pero no se otorga licencia de uso, copia ni distribución.
