# PWA de Solvencia

React + TypeScript + Vite. Sin servidor de Node en producción: se publica como archivos estáticos en el mismo dominio que la API (D-03). El diseño sigue [DESIGN.md](../DESIGN.md) y las pantallas, el [prototipo](../prototype/).

```bash
npm install
npm run dev      # http://localhost:5173, con proxy a la API en http://127.0.0.1:8000
npm test         # Vitest
npm run lint     # oxlint
npm run build    # TypeScript estricto y build
npm run flows    # Recorridos de Playwright (los corre el CI, con la API y MySQL)
```

## Dónde está cada cosa

| Carpeta | Qué hay |
|---|---|
| `src/lib` | Sin React: montos y fechas (D-24, NFR-09), cliente de la API, rutas y el módulo de reglas que responde "¿Me alcanza?" (D-08, D-28) |
| `src/state` | Sesión, resumen del libro y `useAction`, que envía cada captura una sola vez (D-26) |
| `src/components` | Piezas de interfaz sin datos propios |
| `src/screens` | Acceso, Foto de hoy, Hoy, Movimientos, Compromisos, Plan y Ajustes |
| `src/sheets` | Hojas de captura: Registrar, ¿Me alcanza?, Abonar, cobro, estados de cuenta y negocio |
| `public` | Manifiesto, íconos y service worker; este solo guarda el cascarón, nunca datos de dinero (D-29) |
