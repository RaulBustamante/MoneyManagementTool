---
type: change-log
project: solvencia
updated: 2026-12-10
---

# Change Log: Solvencia

Bitácora de cambios de alcance. **Solo se agrega; nunca se borra ni se edita una entrada anterior** (única excepción, documentada abajo: la edición por privacidad del 10-dic, antes de la primera publicación).

Regla: si el alcance cambia, se registra aquí **antes** de modificar cualquier otro documento. El dueño aprueba todos los cambios. Los que muevan una fecha de compromiso, sumen más de 8 h o entren a otra fase se revisan en el siguiente cierre del jueves.

Formato: `[YYYY-MM-DD] TIPO: qué cambió | MOTIVO: por qué | IMPACTO: qué documentos, fechas u horas se tocan`

---

[2026-12-09] ALTA: Se crea el proyecto a partir de la hoja de cálculo anterior del usuario (18 pestañas), una retroalimentación externa sobre ella y una entrevista de descubrimiento de 4 rondas. Repositorio `MoneyManagementTool`, público por decisión del dueño. | MOTIVO: Poner orden al dinero desde ya. | IMPACTO: Se crean el paquete de planeación, el diseño (impeccable) y el prototipo.

[2026-12-09] DECISIÓN DE ALCANCE: Cobro semanal, los jueves; la cifra principal es "Libre hasta el jueves". | MOTIVO: Así cobra el usuario. | IMPACTO: Motor (RN-02, RN-09) y diseño de Hoy.

[2026-12-09] DECISIÓN DE ALCANCE: Arquitectura multiusuario desde el inicio, con registro cerrado. | MOTIVO: Puede volverse producto. | IMPACTO: D-05, NFR-05; la Fase 4 (producto) queda fuera de la línea base, con Go propio.

[2026-12-09] DECISIÓN DE ALCANCE: Dos libros separados desde el MVP, Personal y negocio, con retiro de dueño y aportación entre ellos. | MOTIVO: Decisión del dueño. | IMPACTO: LIB-01 a LIB-05, NEG-01 a NEG-05, RN-08.

[2026-12-09] DECISIÓN DE ALCANCE: Captura manual rápida durante un ciclo completo; la automatización se decide después, con datos. | MOTIVO: Decisión del dueño; evita construir integraciones antes de saber qué cuesta capturar. | IMPACTO: Importación y Banxico pasan a la Fase 2; avisos de bancos, al backlog.

[2026-12-09] DECISIÓN DE ALCANCE: Sin conexión con otras apps del autor. | MOTIVO: Decisión del dueño. | IMPACTO: Fuera de alcance.

[2026-12-09] DECISIÓN DE ALCANCE: Laravel API + React PWA en un servidor propio. | MOTIVO: Decisión del dueño. | IMPACTO: D-01 a D-03.

[2026-12-09] DECISIÓN DE DISEÑO: Nombre visible "Solvencia" (en configuración), jade como único color de "libre", la app sigue el tema del teléfono y el brief se confirmó. | MOTIVO: Decisión del dueño con impeccable. | IMPACTO: PRODUCT.md, DESIGN.md, design-brief.md y prototipo.

[2026-12-09] DECISIÓN DE ALCANCE: Línea base en dos entregas (Orden y Ciclo), Fase 2 (Estrategia) y Fase 3 (Patrimonio). | MOTIVO: El dueño aprobó el alcance propuesto. | IMPACTO: BUILD_PLAN.md.

[2026-12-10] CAMBIO: Cada entrega tiene fecha meta y fecha de compromiso. | MOTIVO: El 9-dic se alcanzó dos veces el límite de uso de la cuenta. | IMPACTO: PROJECT_CHARTER.md y BUILD_PLAN.md (hitos).

[2026-12-10] REVISIÓN: Revisión adversarial con 2 revisores independientes (consistencia; privacidad y exactitud financiera): 53 hallazgos, todos atendidos antes de publicar. | MOTIVO: Regla de la metodología: revisar antes de compartir. | IMPACTO: Todos los documentos del paquete, el método y el prototipo (detalle en las entradas siguientes).

[2026-12-10] CAMBIO DE REGLAS: Tarjeta (reserva = máx(pago del estado, compras antes del corte) + compras después del corte; meses sin intereses apartan solo su mensualidad; cargos al corte), crédito por nómina registrado antes del descuento, cuentas de capital (RN-21), anulación con un solo mecanismo, ciclo que empieza al registrar el depósito, dólares valuados a hoy, reparto en dos capas, "Para ti" como tope, deuda cara por saldo que genera intereses y días de respaldo con los pagos esenciales. | MOTIVO: La revisión encontró cifras falsas posibles (tarjeta contada dos veces, meses sin intereses restados completos, un negativo falso cada jueves de cobro). | IMPACTO: REQUIREMENTS (RN-02 a RN-21), DATA_SOURCES, ARCHITECTURE (D-19 a D-25), UAT y METODO.

[2026-12-10] CAMBIO DE ALCANCE: Se agregan PRE-01 (prestaciones por cobrar), AVI-05 (correo de respaldo), EST-03 (cierre mensual), INV-06 (ingreso pasivo), INV-07 (aportaciones a retiro) y NFR-12 (passkeys); TC-01 pasa a FX-01; el cierre agrega la conciliación como paso 1; los niveles 5 a 8 se calculan desde la Fase 3. | MOTIVO: Requisitos sin bloque, trabajo sin ID y colisión de IDs. | IMPACTO: REQUIREMENTS, BUILD_PLAN y UAT (de 40 a 57 casos; de 23 a 29 críticos).

[2026-12-10] CAMBIO DE FECHAS: La Entrega 1 pasa de meta 16-dic a **meta vie 18-dic**; su compromiso (22-dic) no cambia. El esfuerzo sube de 174 a 183 h (MVP de 94 a 103 h) y se parten los bloques de más de 4 h. | MOTIVO: La capacidad declarada no cubría la meta. | IMPACTO: BUILD_PLAN (capacidad, ruta crítica, Gantt, hitos) y PROJECT_CHARTER.

[2026-12-10] CAMBIO DEL MÉTODO: El fondo de ahorro con aportación patronal pasa a regla desde el nivel 1; el nivel 5 queda solo para el retiro deducible, con el requisito de permanencia; el art. 185 se describe como diferimiento; el colchón se mide en días de gasto; la avalancha se ordena por tasa ordinaria. | MOTIVO: Corrección financiera y fiscal de la revisión. | IMPACTO: METODO.md y prototipo (niveles).

[2026-12-10] PRIVACIDAD: Antes de la primera publicación se quitaron del repo detalles de infraestructura, el perfil personal del dueño, su nombre en roles y las citas textuales de las entradas del 9-dic de esta bitácora; el libro de negocio se muestra como "Mi negocio" y cada captura lleva el rótulo "Datos de ejemplo". | MOTIVO: Repositorio público. | IMPACTO: ARCHITECTURE, PRODUCT, PROJECT_CHARTER, STAKEHOLDERS, RIESGOS, esta bitácora y el prototipo.

[2026-12-10] DECISIÓN: El dueño autoriza instalar el entorno local (G1) con PHP 8.4, Composer y Node 22, usando el MySQL de su XAMPP (MariaDB 10.4) en lugar de Laragon, y pide que quede "tipo producción". | MOTIVO: Decisión del dueño. | IMPACTO: ARCHITECTURE (D-14), BUILD_PLAN (1.1) y GO-NO-GO (G1).

[2026-12-10] DECISIÓN TÉCNICA: Se instala Node 26 LTS en lugar de Node 22, y el `my.ini` de XAMPP queda escuchando solo en 127.0.0.1 y con paquetes de hasta 64 MB. | MOTIVO: Node 22 sale de soporte el 30-abr-2027, justo al cierre de la Fase 3; Node 26 es el LTS activo, con soporte hasta abril de 2029. Los dos ajustes de `my.ini` igualan producción: la base no queda expuesta a la red y acepta el mismo tamaño de paquete que MySQL 8.4. | IMPACTO: ARCHITECTURE (D-14 y §5), BUILD_PLAN (supuestos y 1.1), GO-NO-GO (G1) y ENTORNO.md nuevo. Sin cambio de horas ni de fechas.

[2026-12-10] INCIDENTE: Durante la instalación, un apagado ordenado de la base local se quedó esperando al hilo maestro de InnoDB; al forzarlo se perdió el registro de cambios de esa sesión y la base de XAMPP quedó inconsistente. Se restauró la base de fábrica de XAMPP (no tenía datos), se recrearon las bases y la cuenta, y se repitió la prueba completa con resultado limpio. Repetir exactamente los mismos pasos no reprodujo la falla. | MOTIVO: Falla de MariaDB 10.4 (sin soporte desde 2024) con causa no confirmada; el cierre forzado, que es como detiene el panel de XAMPP, sí conserva lo confirmado. | IMPACTO: Riesgo R15 nuevo en RIESGOS y procedimiento de recuperación en ENTORNO.md. Sin cambio de horas ni de fechas.

[2026-12-11] ACLARACIÓN DE REGLA: El pago ligado a un estado de cuenta solo consume del apartado de la tarjeta las compras hechas hasta el corte de ese estado; un abono suelto consume las más antiguas. | MOTIVO: Sin ese límite, pagar el estado consumiría compras posteriores al corte y movería el Libre, lo que contradice TC-004 y TC-041. | IMPACTO: RN-02 en REQUIREMENTS, D-19 en ARCHITECTURE y `consumes_through` en DATA_SOURCES. Sin cambio de horas ni de fechas.

[2026-12-11] DECISIÓN TÉCNICA: El modelo suma los tipos de cuenta "por pagar" y "por cobrar", el tipo de transacción "saldo de apertura", la tabla `payment_links` y las invitaciones con token guardado solo como hash. | MOTIVO: NEG-01 (IVA por pagar y retenciones), ONB-02 (saldos de apertura), RN-19 (lo pagado de un compromiso se calcula, no se captura) y NFR-05 (registro cerrado). | IMPACTO: DATA_SOURCES. Sin cambio de horas ni de fechas.

[2026-12-11] ACLARACIÓN DE REGLAS (revisión adversarial): un estado de cuenta nuevo reemplaza lo que el anterior dejó sin pagar; un pago de tarjeta sin estado indicado se aplica primero a los estados pendientes; la parte de un pago que excede su estado consume las compras más antiguas; si el cobro se atrasa, lo que venció mientras tanto sigue contando; un cobro que llega hasta 3 días antes mueve su día de cobro; un gasto puede pagar un compromiso y tomar dinero de un apartado; editar no aplica a transacciones ligadas ni a compras a meses (se anulan y se registran de nuevo). | MOTIVO: Sin esto el Libre contaba dinero dos veces o dejaba de contar pagos vencidos. | IMPACTO: RN-02, RN-05, RN-09 y D-19 en su aplicación; 18 pruebas nuevas. Sin cambio de horas ni de fechas.

[2026-12-11] SEGURIDAD (revisión adversarial): el segundo factor se exige por sesión (una sesión abierta solo con contraseña nunca lee datos) y al confirmarlo se cierran las demás sesiones; "recordarme" se ignora; el código TOTP tiene límites por minuto, hora y día; el registro no revela si un correo existe; la recuperación de contraseña se apaga hasta tener su pantalla (Etapa 2); nombres de cuentas y apartados y motivos de anulación se guardan cifrados; los errores de base de datos se registran sin valores. | MOTIVO: NFR-03, NFR-04 y NFR-05. | IMPACTO: ARCHITECTURE D-06 en su aplicación. Sin cambio de horas ni de fechas.

[2026-12-11] DECISIÓN: El dueño adelanta el servidor (1.6) antes de G3, porque la app aún no se usa ni tiene datos reales. G3 sigue siendo requisito antes de cargar datos reales. | MOTIVO: Decisión del dueño, para no detener el avance. | IMPACTO: BUILD_PLAN (1.6). Sin cambio de horas ni de fechas.

[2026-12-11] AVANCE CON DECISIONES TÉCNICAS: Servidor listo (1.6) con el mismo patrón que las otras apps del servidor: usuarios separados para el código y para la app, PHP-FPM propio, base con su usuario y acceso por socket, HTTPS, despliegue con vuelta atrás y respaldo diario. El respaldo se cifra con llave pública (la privada vive fuera del servidor) y su restauración se probó en una base temporal (29 de 29 tablas). El servidor tiene MySQL 8.0, no 8.4: el CI ahora prueba las dos. | MOTIVO: D-10, D-12 y NFR-06. | IMPACTO: ops/ nuevo; BUILD_PLAN (1.6 hecha); ENTORNO y README. Pendientes del dueño: autorizar el remoto de la copia fuera del servidor y G3 antes de datos reales.
