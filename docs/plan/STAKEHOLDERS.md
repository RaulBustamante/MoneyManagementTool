---
type: stakeholders
project: solvencia
status: activo
updated: 2026-12-10
---

# Interesados, RACI y comunicación: Solvencia

## 1. Registro de interesados

| Interesado | Rol | Interés | Influencia | Qué necesita saber |
|---|---|---|---|---|
| Dueño del producto | Patrocinador, dueño y usuario | Poner orden a su dinero desde ya | Total | Avance contra la línea base, decisiones abiertas y riesgos |
| Claude Code | Construcción | Entregar con calidad y sin datos personales en el repo | Media | Requisitos, prioridades y respuestas a las decisiones |
| Usuarios futuros | Solo si se vuelve producto | Un sistema que funcione para asalariados en México | Baja hoy | Nada hasta la Fase 4 |
| Proveedor del servidor | Infraestructura | Servicio estable | Baja | Nada (servidor existente) |

## 2. RACI

R = hace · A = aprueba · C = se consulta · I = se informa

| Entregable o decisión | Dueño | Claude Code |
|---|---|---|
| Alcance, fechas y Go/No-Go | A, R | C |
| Diseño (brief y prototipo) | A | R |
| Construcción y pruebas | A, I | R |
| Foto de hoy y datos reales | R, A | C |
| UAT de cada entrega | R, A | C |
| G3: seguridad del servidor | A, R | C |
| Cambios de alcance (CHANGE_LOG) | A | R |
| Despliegue a producción | A | R |

## 3. Plan de comunicación

| Qué | A quién | Medio | Frecuencia | Responsable |
|---|---|---|---|---|
| Avance de la sesión y lo que sigue | Dueño | Resumen al cerrar cada sesión y README del vault ("Siguiente sesión") | Cada sesión | Claude |
| Estado del plan | Dueño | Su sistema de gestión de proyectos y [BUILD_PLAN.md](BUILD_PLAN.md) | Al cerrar cada bloque | Claude |
| Decisiones | Dueño | Notas privadas del dueño y [ARCHITECTURE.md](ARCHITECTURE.md) | Al decidir | Claude |
| Revisión del método y de los niveles | Dueño | Cierre del jueves | Semanal | Dueño |
