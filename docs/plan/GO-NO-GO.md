---
type: go-no-go
project: solvencia
status: pendiente-aprobacion
updated: 2026-12-10
---

# Go / No-Go: Solvencia

Verificación de los 12 checkpoints de la metodología (`metodologia-proyectos`), checklist de arranque y condiciones. Decide: **el dueño del producto** (proyecto personal, sin patrocinador externo).

## Los 12 checkpoints

| # | Checkpoint | Estado | Dónde está |
|---|---|---|---|
| 1 | Visión del producto | ✓ | [PRODUCT.md](../../PRODUCT.md) § Product Purpose; [PROJECT_CHARTER.md](PROJECT_CHARTER.md) § Objetivo |
| 2 | Usuarios objetivo | ✓ | PRODUCT.md § Users: escenas de uso reales |
| 3 | Problema de negocio | ✓ | Charter § Problema actual (el análisis del archivo anterior está en las notas privadas) |
| 4 | Alcance del MVP | ✓ | Charter § Entregables y Fuera de alcance; dos entregas confirmadas por el dueño el 9-dic |
| 5 | Módulos | ✓ | [REQUIREMENTS.md](REQUIREMENTS.md): 15 secciones con IDs |
| 6 | Roles | ✓ | Dueño de sus libros (multiusuario con registro cerrado); [STAKEHOLDERS.md](STAKEHOLDERS.md) |
| 7 | Flujos principales | ✓ | [MOCKUPS.md](MOCKUPS.md) § Flujo; casos de uso CU-01 a CU-08 |
| 8 | Entidades de base de datos | ✓ | [DATA_SOURCES.md](DATA_SOURCES.md): partida doble con capital, DDL y consulta de referencia |
| 9 | Pantallas principales | ✓ | 16 pantallas y 9 estados; [prototipo](../../prototype/) con 18 capturas |
| 10 | Stack técnico | ✓ | [ARCHITECTURE.md](ARCHITECTURE.md): D-01 a D-25 (D-11 por confirmar en G4) |
| 11 | Riesgos | ✓ | [RIESGOS.md](RIESGOS.md): 14 riesgos con disparador, respuesta y dueño |
| 12 | Fases de implementación | ✓ | [BUILD_PLAN.md](BUILD_PLAN.md): 7 etapas, 183 h (MVP 103 h), capacidad, Gantt y ruta crítica |

**12 de 12 verificados.**

## Checklist de arranque

| Punto | Estado | Nota |
|---|---|---|
| El propósito es claro | ✓ | Números confiables, orden por niveles y ciclo del jueves |
| El MVP está delimitado | ✓ | Dos entregas; Fases 2 y 3 aparte; producto con Go propio |
| Los roles están documentados | ✓ | |
| El esquema está listo para el MVP | ✓ | Partida doble con capital desde el inicio |
| Los flujos están documentados | ✓ | |
| La construcción va en etapas cortas | ✓ | Bloques de ≤ 4 h; cada entrega se usa en un cobro real |
| El stack está confirmado | ✓ | Elegido por el dueño |
| Ubicación del repositorio confirmada | ✓ | `MoneyManagementTool` (público) |
| La planeación de negocio vive en las notas privadas y el código en el repo | Ajustado | Proyecto personal con repo público: el plan sin datos vive en el repo; lo personal, solo en las notas privadas del dueño |
| La primera tarea es específica y pequeña | ✓ | Llenar la Foto de hoy (dueño) e instalar el entorno local (1.1) |
| Existe UAT antes del código | ✓ | [UAT_CHECKLIST.md](UAT_CHECKLIST.md): 57 casos, 29 críticos |
| Los cambios tienen dónde registrarse | ✓ | [CHANGE_LOG.md](CHANGE_LOG.md) |
| Revisión adversarial antes de publicar | ✓ | 2 revisores (consistencia; privacidad y exactitud financiera), 53 hallazgos atendidos el 10-dic |

## Lo que falta para poder decir Go

| # | Condición | Quién | Fecha |
|---|---|---|---|
| G1 | Autorizar la instalación del entorno local | Dueño | ✓ 10-dic: PHP 8.4, Composer y Node 22, con el MySQL de su XAMPP, "tipo producción". Instalado y verificado el mismo día, con Node 26 LTS (ver CHANGE_LOG) |
| G2 | Foto de hoy con al menos cobro, cuentas y deudas (en las notas privadas) | Dueño | 12-dic |
| G3 | Condición de seguridad previa a datos reales (detalle en las notas privadas) | Dueño | 15-dic |
| G4 | Confirmar el subdominio de producción (detalle en las notas privadas) | Dueño | 11-dic |
| G5 | Prueba de push en el iPhone con la PWA instalada (para la Entrega 2; si falla, correo de respaldo) | Dueño | 23-dic |

## Control de cambios después del Go

- Todo cambio va primero al [CHANGE_LOG.md](CHANGE_LOG.md), con su impacto en fecha y horas.
- El dueño aprueba todos los cambios. Si un cambio mueve una fecha de compromiso, suma más de 8 h o entra a otra fase, se revisa en el siguiente cierre del jueves.
- La línea base aprobada es la de este paquete: alcance de REQUIREMENTS, fechas y capacidad de BUILD_PLAN y 103 h de MVP.

## Recomendación

**Go, condicionado a G3 antes de cargar datos reales y salir a producción** (G1 se cumplió el 10-dic).

1. **El momento importa.** Diciembre (aguinaldo, posadas, regalos) es el mes de mayor riesgo para el dinero.
2. **El riesgo está acotado.** Infraestructura existente, stack conocido, costo adicional de $0, un motor con una prueba por regla de negocio y una revisión adversarial que ya corrigió las reglas de tarjeta, nómina, capital y reparto.
3. **No depende de la app para empezar.** La Foto de hoy y el destino del aguinaldo se hacen esta semana, con o sin la app.
4. **El resultado se mide.** Conciliación cada jueves, KPIs de gasto sin planear e intereses, y una revisión de 3 semanas el 14-ene.

---

| Concepto | Estado | Fecha |
|---|---|---|
| Planeación completa y revisada | ✓ | 2026-12-10 |
| 12 checkpoints | ✓ 12/12 | 2026-12-10 |
| G1 | ✓ Cumplida | 2026-12-10 |
| G2 a G5 | Pendientes | 12 a 23-dic |
| Go/No-Go | Pendiente del dueño | 10 u 11-dic |
