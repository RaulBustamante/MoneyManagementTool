---
type: risk-register
project: solvencia
status: activo
updated: 2026-12-13
---

# Registro de riesgos: Solvencia

Probabilidad (P) e impacto (I): Alta, Media o Baja. Se revisa en cada cierre del jueves. Un riesgo que se materializa pasa al [CHANGE_LOG](CHANGE_LOG.md) con su impacto.

| # | Riesgo | P | I | Disparador | Respuesta | Dueño |
|---|---|---|---|---|---|---|
| R1 | **Se abandona la captura**, como pasó con la hoja anterior | Media | Alto | 3 días seguidos sin movimientos | Registrar en ≤ 3 toques, recordatorio a las 18:00, cierre corto con respuestas precargadas. Si persiste, adelantar la captura automática (n8n) | Dueño |
| R2 | **Una cifra equivocada** destruye la confianza | Media | Alto | La conciliación del cierre difiere > $50 | Partida doble, una prueba por regla de negocio y conciliación cada jueves. Cada error se convierte en prueba antes de corregirse | Claude Code |
| R3 | **Datos financieros en un servidor compartido con otros sitios** | Media | Alto | Cargar datos reales antes de terminar el endurecimiento (G3) | G3 bloquea la carga real; aislamiento por usuario, pool y base; cifrado por campo; 2FA obligatorio; respaldo cifrado | Dueño |
| R4 | **El límite de uso de la cuenta** frena la construcción | Alta | Medio | Ventana de 5 h agotada (pasó 2 veces el 9-dic) | Sesiones enfocadas y sin agentes en paralelo para construir; fecha de compromiso una semana después de la meta | Dueño / Claude Code |
| R5 | **El alcance crece** (inversiones, terrenos, producto) antes de que el ciclo funcione | Alta | Medio | Pedidos fuera de la entrega actual | Todo va al CHANGE_LOG y a su fase; los niveles dan el orden; la Fase 4 exige 8 semanas de uso real | Dueño |
| R6 | **Diciembre** (aguinaldo, posadas, regalos) llega antes que la app | Alta | Alto | Aguinaldo depositado sin destino | Foto de hoy y destino del aguinaldo **sin esperar la app** (Etapa 0) | Dueño |
| R7 | **Avisos push en iPhone** no llegan | Media | Medio | Falla la prueba G5 | Requiere la PWA instalada (iOS 16.4+). Plan B: correo de respaldo (AVI-05) | Claude Code |
| R8 | **Diferencias entre la base local (MariaDB 10.4) y la de producción (MySQL 8)** | Media | Medio | Una migración o consulta que pasa en local y falla en producción | Pruebas de integración también contra MySQL 8 antes de cada despliegue; SQL estándar y sin funciones propias de un motor | Claude Code |
| R9 | **Un dato personal llega al repo público** | Baja | Alto | Un archivo real, una captura o un secreto en un commit | Datos sintéticos; `.gitignore` estricto; revisión de secretos antes de cada push; lo personal vive en el vault privado | Claude Code |
| R10 | **Tipo de cambio mal aplicado** en movimientos en USD | Baja | Medio | Saldos en USD que no cuadran | Tipo de cambio guardado por movimiento con fecha y fuente; Banxico FIX en Fase 2 | Claude Code |
| R11 | **Volverla producto distrae** del uso personal | Media | Medio | Trabajo de registro, planes o landing antes de 8 cierres | Fase 4 con Go propio y evidencia de uso | Dueño |
| R12 | **Recursos del servidor** compartidos con otros sitios | Baja | Medio | Lentitud en Solvencia u otros sitios | App ligera sin procesos pesados; monitoreo mensual | Claude Code |
| R13 | **Pérdida de datos** | Baja | Alto | Falla del servidor o error de migración | Respaldo diario cifrado fuera del servidor y prueba de restauración mensual | Claude Code |
| R14 | **El método no se adapta** a la realidad del usuario (niveles demasiado estrictos o laxos) | Media | Medio | Dos cierres seguidos sin avance posible | Umbrales configurables (por ejemplo, deuda cara = CAT > 30 %) y revisión del método en la Etapa 4 | Dueño |
| R15 | **La base local se daña al detenerla** (MariaDB 10.4 del XAMPP, sin soporte desde 2024) | Media | Bajo | MySQL no arranca, o el visor de eventos de Windows muestra "log sequence number ... is in the future" | Detener MySQL desde el panel de XAMPP y nunca forzar un apagado en curso. La base local solo tiene datos sintéticos: se restaura la de fábrica y se reconstruye con migraciones ([ENTORNO.md](../ENTORNO.md)). Las pruebas contra MySQL 8.4 corren en CI antes de cada despliegue | Claude Code |
| R16 | **Datos guardados en el equipo** para funcionar sin conexión (D-39), sin cifrado propio de la app | Baja | Medio | Teléfono o PC perdidos, o una PC compartida | Solo en equipos con bloqueo; se borran al salir y a los 30 días dejan de usarse; los avisos no dicen montos ni nombres | Dueño |
