---
type: change-log
project: solvencia
updated: 2026-12-16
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

[2026-12-13] AVANCE: Entrega 1 · Orden terminada en código (2.1 a 2.7), 5 días antes de la meta: API de movimientos, deudas, estados de tarjeta, agenda, cobro, apartados y negocio, y la PWA con todas sus pantallas, instalable y con sus dos temas. | MOTIVO: BUILD_PLAN, Etapa 2. | IMPACTO: BUILD_PLAN, UAT (38 casos con prueba o recorrido, por confirmar por el dueño) y README. El despliegue (2.8) espera G3, como pide el plan; la UAT con datos reales (2.9) espera al despliegue.

[2026-12-13] ACLARACIÓN DE REGLAS: (a) los cargos de un estado de cuenta no se registran otra vez si el saldo de la tarjeta se copió del banco (apertura o ajuste) en la fecha de corte o después, porque ya los trae; (b) el pago de un estado puede planearse por menos del total: la agenda usa lo planeado y la app muestra también el pago sin intereses; (c) las mensualidades que una tarjeta ya traía cobradas antes de usar la app se cuentan, pero no se apartan de nuevo; (d) un movimiento anulado no se edita. | MOTIVO: Sin (a) y (c) la deuda o la reserva salían más grandes que las del banco; (d) salió de la revisión de código. | IMPACTO: RN-05, RN-07 y RN-18 en su aplicación; DATA_SOURCES. Sin cambio de horas ni de fechas.

[2026-12-13] DECISIÓN TÉCNICA: Los compromisos que se repiten son filas reales creadas con unos dos meses de anticipación, con su fecha calculada desde la primera (un pago del día 31 no se recorre). El IVA retenido por el cliente baja el IVA por pagar y el ISR retenido queda como activo por acreditar. La zona horaria se toma del navegador al registrarse. Contraseña mínima de 12 caracteres. | MOTIVO: COM-05, COM-08, NEG-01, NEG-02, NFR-03 y NFR-08. | IMPACTO: DATA_SOURCES y ARCHITECTURE. Sin cambio de horas ni de fechas.

[2026-12-13] CAMBIO DE ALCANCE: La pantalla para recuperar la contraseña pasa de la Etapa 2 a la Etapa 3. | MOTIVO: Necesita el correo de salida, que llega con AVI-05. | IMPACTO: Mientras tanto, quien la olvide la restablece en el servidor. En la Entrega 1, Plan muestra los 8 niveles sin medirlos (NIV-01 es de la Entrega 2) y la app abre sin red, pero sin cifras: ningún dato de dinero se guarda en el teléfono hasta OFF-01.

[2026-12-13] REVISIÓN DE CÓDIGO (2.7): 1 hallazgo crítico, 1 alto, 2 medios y 1 bajo, todos corregidos. Crítico: con la cabecera `Referrer-Policy: no-referrer` del servidor, Sanctum no reconocía la sesión y nadie habría podido entrar en producción; ahora cada petición de la app declara su origen. Alto: repetir un alta o un apartado cuya respuesta se perdió lo duplicaba; ahora viaja con una llave (`Idempotency-Key`) y la repetición devuelve la primera respuesta. Medios: un movimiento anulado se podía editar; `TransactionComposer` reunía tres responsabilidades y se partió en movimientos, deudas y negocio. Bajo: Eloquent corre en modo estricto fuera de producción, así una consulta N+1 falla en las pruebas. | MOTIVO: Regla de la metodología: revisar a fondo antes de entregar. | IMPACTO: ARCHITECTURE (D-26 y D-27). Pendiente para la Etapa 3: llevar al CI los recorridos de Playwright (D-15), que hoy se corren a mano.

[2026-12-13] CAMBIO: La Entrega 1 sale a producción el 13-dic, por decisión del dueño, sin esperar la condición G3 | MOTIVO: El dueño quiere usar la plataforma ya. | IMPACTO: 2.8 hecha 5 días antes de la meta, salvo la prueba en el celular; sigue la UAT (2.9). Sin cambio de horas ni de alcance.

[2026-12-13] CAMBIO: Se entra con correo y contraseña, sin segundo factor, y la sesión dura 30 días sin uso (antes, 2 horas) | MOTIVO: Decisión del dueño: por ahora el acceso no debe estorbar al uso. | IMPACTO: D-06, NFR-03 y TC-032; el segundo factor sigue en el código y se enciende con `SOLVENCIA_REQUIRE_TWO_FACTOR=true`. Sin cambio de fechas.

[2026-12-13] CAMBIO: Versión completa para PC, además de la del celular: menú lateral, dos columnas, "Cómo salió" junto al Libre, movimientos como libro, diálogos centrados y Alt + N para registrar | MOTIVO: El dueño la quiere en los dos equipos; antes, la PC mostraba la columna del celular. | IMPACTO: NFR-13, TC-058, PRODUCT y DESIGN. El celular no cambia. De paso: el límite de peticiones ya no se confunde con una sesión cerrada.

[2026-12-13] AVANCE: Cierre del jueves, primera parte (3.1a): conciliar cada cuenta con su banco, ver gastado, sin planear, abonado a deuda y sobrante, y cerrar la semana con cifras que ya no cambian. Las tres cifras de CIE-02 se adelantan de 3.1b porque el snapshot las necesita | MOTIVO: Sigue en el plan y sirve desde el primer cobro con la app. | IMPACTO: BUILD_PLAN, CIE-02, CIE-05, DATA_SOURCES, D-30 a D-32 y TC-059. Los pasos de reparto y ajuste entran al mismo flujo con 3.1b y 3.3. Sin cambio de horas ni de fechas.

[2026-12-13] AVANCE: Entrega 2 · Ciclo terminada y en producción (3.1b a 3.9; falta la UAT del dueño): tres preguntas y un ajuste en el cierre, Pareto, reparto del cobro en dos capas, niveles 1 a 4 con la pantalla Plan, reparto del negocio, "Lo pienso 24 horas", avisos y uso sin conexión | MOTIVO: El dueño pidió la etapa completa. | IMPACTO: BUILD_PLAN, REQUIREMENTS, ARCHITECTURE (D-33 a D-40), DATA_SOURCES, MOCKUPS y TC-060 a TC-062. Sale 11 días antes de la meta del 24-dic. El CI en iPhone encontró que el saldo del cierre se pegaba al anterior al escribir: corregido en todos los montos.

[2026-12-13] CAMBIO: La pantalla para recuperar la contraseña sale de la Entrega 2 y el correo de respaldo queda listo, pero apagado hasta tener una cuenta de salida | MOTIVO: El dueño dejó fuera lo de autenticación; el correo depende de una cuenta que no existe. | IMPACTO: 3.6, AVI-05. Los avisos push no dependen de esto.

[2026-12-13] CAMBIO: Las pruebas corren solo en el CI, con recorridos completos en teléfono, iPhone y PC además de las pruebas de la API y de la app | MOTIVO: El dueño no quiere pruebas en su equipo. | IMPACTO: D-15, D-40 y TC-031, TC-056 y TC-058.

[2026-12-16] CAMBIO: La Etapa 4 empieza con un ensayo sobre datos de ejemplo (4.0): cuatro semanas inventadas y cerradas, con un botón para verlas antes de la Foto de hoy y otro para borrarlas de un toque | MOTIVO: El dueño pidió avanzar con datos falsos y borrarlos al final para cargar los suyos. | IMPACTO: BUILD_PLAN (4.0, 4.1 y 4.3), ARCHITECTURE (D-41), DATA_SOURCES (`users.example_data_at`) y TC-063. +3 h. Los cierres reales del 24-dic, 31-dic y 7-ene no cambian.

[2026-12-16] AVANCE: Línea base de beneficios (4.3): sección "Contra tu inicio" en Plan con el gasto sin planear y los intereses por semana de las 2 primeras semanas cerradas contra las 2 últimas | MOTIVO: Medir el −30 % del charter desde la app y no a mano. | IMPACTO: ARCHITECTURE (D-42) y TC-064. La cifra real sale con las semanas del dueño. En producción el 16-dic, con el ensayo cargado en la cuenta del dueño.

[2026-12-16] CAMBIO: La UAT ya no detiene el código y la Fase 2 empieza de inmediato | MOTIVO: El dueño pidió terminar el código lo antes posible; la app es para él y él confirma las pruebas cuando las aplica. | IMPACTO: 0.6, 2.8, 2.9, 3.9, 4.2 y 4.3 cerradas. G3, la copia de respaldos fuera del servidor y las llaves de acceso (NFR-12) quedan fuera, por las decisiones del 13-dic. La Etapa 5 empieza el 16-dic en vez del 15-ene.

[2026-12-16] AVANCE: Fase 2 completa en código y en producción el mismo día: "Tus números" (5.1), importar estados de cuenta CSV y el FIX de Banxico automático (5.2), clientes y MRR, inversiones únicas con su recuperación y deudas liquidadas (5.3) | MOTIVO: El dueño pidió terminar el proyecto lo antes posible. | IMPACTO: BUILD_PLAN (5.1 a 5.4), ARCHITECTURE (D-43 a D-47), DATA_SOURCES (`clients`, `categories.one_off`, `transactions.import_key` e `import_label`, fuente `dof`) y TC-065 a TC-070. NFR-12 queda fuera. Meta de la Fase 2: 12-feb; terminada el 16-dic.

[2026-12-16] DECISIÓN: El tipo de cambio oficial se toma del Diario Oficial, que publica el FIX de Banxico sin pedir token, en vez de la API SIE | MOTIVO: Sin token no hay nada que configurar ni que guardar como secreto. | IMPACTO: D-45 y DATA_SOURCES. El tipo manual sigue como respaldo y gana el mismo día.

[2026-12-16] AVANCE: Fase 3 completa en código el mismo día: cuentas de retiro y vivienda con valor de mercado y rendimiento real con la UDI (6.1), retiro deducible e ingreso pasivo (6.2), metas de patrimonio, deuda positiva y simulador (6.3), niveles 5 a 8 y pantalla Patrimonio (6.4) | MOTIVO: El dueño pidió terminar el proyecto lo antes posible. | IMPACTO: BUILD_PLAN (6.1 a 6.4), ARCHITECTURE (D-48 a D-52), DATA_SOURCES (`retirement`, `housing`, `valuation`, `deductible`, `passive`, `productive`, `wealth_goals`, `udi_values`) y TC-071 a TC-076. Meta de la Fase 3: 31-mar; terminada el 16-dic.

[2026-12-16] DECISIÓN: El fondo de ahorro de INV-07 se registra como cuenta de retiro sin marca de deducible, y el nivel 6 no aplica a quien no tiene negocio | MOTIVO: El fondo de ahorro no es deducible para quien aporta; el método mide el negocio solo si existe. | IMPACTO: D-50 y D-52.

[2026-12-16] AVANCE: Ensayo borrado y guía terminada: los datos de ejemplo salen de la cuenta del dueño, y la app trae una guía visual de 12 temas (ejemplos que cuadran, porcentajes por nivel, rangos sanos, escenarios y mejores prácticas) con "Cómo funciona" en cada pantalla y el mismo contenido como manual en PDF | MOTIVO: El dueño pidió borrar lo falso, un manual sencillo y la guía integrada. | IMPACTO: BUILD_PLAN (Etapa 7), REQUIREMENTS (GUI-01, GUI-02), ARCHITECTURE (D-53) y TC-077 y TC-078. +6 h. El primer cierre real usa ya los datos del dueño.

[2026-12-16] CAMBIO: Más vida y color en el diseño: un color de marca petróleo para botones, "Registrar", lo seleccionado y el avance; la cifra de Hoy en una tarjeta de color con brillo (coral si falta, grafito en el negocio); el panel de nivel en tono de marca y las gráficas del reparto con una rampa de petróleo a jade. El manual en PDF sale con los mismos tonos | MOTIVO: El dueño sintió la app demasiado plana y básica en diseño y colores. | IMPACTO: PRODUCT (principio 5), DESIGN (colores, tarjeta, botones, menú y pestañas) y ARCHITECTURE (D-54). Los tres colores del dinero no cambian de significado y el contraste sigue arriba de 4.5:1. Sin cambio de fechas.
