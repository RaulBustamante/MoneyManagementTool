# PWA de Solvencia

React + TypeScript + Vite. Sin servidor de Node en producción: se publica como archivos estáticos en el mismo dominio que la API (D-03). Las pantallas llegan en la Etapa 2 con el sistema de diseño de [DESIGN.md](../DESIGN.md).

```bash
npm install
npm run dev      # http://localhost:5173, con proxy a la API en http://127.0.0.1:8000
npm test         # Vitest
npm run lint     # oxlint
npm run build    # TypeScript estricto y build
```

`src/lib/money.ts` da formato a los montos: pesos enteros y centavos solo cuando los hay (D-24, NFR-09).
