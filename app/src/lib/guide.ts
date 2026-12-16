/**
 * The guide inside the app and the printed manual (scripts/manual.mjs) read this one file, so both say the
 * same thing. It is plain data with no imports: Node reads it as it is to build the PDF. Every figure in an
 * example adds up and every percentage matches what the app does; guide.test.ts checks both against the
 * code (levels, conditions of a positive debt and the shares suggested for each level).
 */

export type Tone = 'libre' | 'comprometido' | 'faltante'

export type GuideBlock =
  /** An ordered sequence: the order carries information. */
  | { kind: 'steps'; title: string; items: { title: string; text: string }[] }
  /** Worked example written as a bank statement; the lines add up to the total. */
  | { kind: 'example'; title: string; lines: { label: string; detail?: string; cents: number }[]; total: { label: string; cents: number }; note?: string }
  /** One whole split in parts; with a base, each part also shows its pesos. */
  | { kind: 'split'; title: string; baseCents?: number; parts: { label: string; percent: number; detail?: string }[]; note?: string }
  /** The same destinations split differently for each row. */
  | { kind: 'splits'; title: string; legend: string[]; rows: { label: string; percents: number[] }[]; note?: string }
  /** Indicators with the range that is considered healthy. */
  | { kind: 'ranges'; title: string; items: { label: string; formula: string; healthy: string; from: number; to: number; max: number; unit: '%' | 'días' }[] }
  | { kind: 'tips'; title: string; tone: 'do' | 'avoid'; items: string[] }
  | { kind: 'scenarios'; title: string; items: { situation: string; answer: string; steps: string[] }[] }
  | { kind: 'callout'; tone: Tone; text: string }
  | { kind: 'ladder'; title: string; items: { name: string; exit: string; doing: string }[] }
  | { kind: 'compare'; title: string; items: { name: string; text: string; best: string }[] }
  /** How a figure looks in the app: always inside a sentence. */
  | { kind: 'screen'; caption: string; before: string; cents: number; tone: Tone; after: string }
  | { kind: 'defs'; title: string; items: { term: string; text: string }[] }

export interface GuideTopic {
  slug: string
  title: string
  /** The question the topic answers, as the person would ask it. */
  question: string
  lead: string
  blocks: GuideBlock[]
}

export const GUIDE_LEAD = 'Cómo usar Solvencia y qué hacer con tu dinero en cada momento, con ejemplos, porcentajes y escenarios.'

export const MANUAL_PATH = '/manual-solvencia.pdf'

export const FIRST_WEEK: GuideBlock = {
  kind: 'steps',
  title: 'Tu primera semana',
  items: [
    { title: 'Carga tu Foto de hoy', text: 'Tu cobro, tus cuentas, lo que debes, lo que vence y tu semana esencial. Mejor en la PC, unos 15 minutos.' },
    { title: 'Registra cada gasto', text: 'Monto, categoría y Registrar: tres toques, justo después de pagar.' },
    { title: 'Pregunta antes de comprar', text: '¿Me alcanza? te dice en segundos cuánto te quedaría libre hasta el jueves.' },
    { title: 'Cierra tu semana el jueves', text: 'Concilia, reparte tu cobro, revisa la semana y ajusta una cosa. Unos 5 minutos.' },
  ],
}

/** The week as a cycle of a quality system: plan, do, check, act. */
export const CYCLE: { phase: string; when: string; text: string }[] = [
  { phase: 'Planear', when: 'Jueves', text: 'Concilias tus saldos y repartes el cobro hasta dejar $0 sin destino.' },
  { phase: 'Hacer', when: 'Toda la semana', text: 'Registras en tres toques y preguntas ¿Me alcanza? antes de comprar.' },
  { phase: 'Verificar', when: 'Jueves', text: 'Revisas tres cifras y dónde dolió lo no planeado.' },
  { phase: 'Actuar', when: 'Jueves', text: 'Eliges un solo ajuste para la semana que entra.' },
]

export const PLACES: GuideBlock = {
  kind: 'defs',
  title: 'Dónde está cada cosa',
  items: [
    { term: 'Hoy', text: 'Cuánto tienes libre hasta el jueves, ¿Me alcanza? y tu siguiente paso.' },
    { term: 'Movimientos', text: 'Todo lo que entra y sale. Aquí corriges un registro o importas el CSV de tu banco.' },
    { term: 'Registrar', text: 'El botón del centro en el celular; en la PC, en el menú (Alt + N).' },
    { term: 'Compromisos', text: 'Lo que vence, tus deudas y tus tarjetas.' },
    { term: 'Plan', text: 'Esencial, topes, reparto del cobro, apartados, prestaciones, lo que quieres comprar y tus niveles.' },
    { term: 'Números', text: 'Tu mes, tus indicadores y tu historia, desde Plan.' },
    { term: 'Patrimonio', text: 'Afore, PPR, INFONAVIT, metas, simulador e ingreso pasivo, desde Plan en tu libro personal.' },
    { term: 'Clientes', text: 'Tus clientes y su mensualidad, desde Plan en el libro de tu negocio.' },
    { term: 'Ajustes', text: 'Tus cuentas, tu cobro, el dólar, el tema y tu sesión.' },
  ],
}

export const DISCLAIMER = 'Es material educativo, no asesoría financiera ni fiscal personalizada. Las cifras oficiales cambian cada año: verifícalas antes de decidir y consulta a un contador para tu declaración.'

export const TOPICS: GuideTopic[] = [
  {
    slug: 'foto',
    title: 'Tu Foto de hoy',
    question: '¿Cómo empiezo?',
    lead: 'La Foto de hoy es tu punto de partida: dónde está tu dinero hoy. Se hace una vez, en unos 15 minutos, mejor en la PC.',
    blocks: [
      {
        kind: 'steps',
        title: 'Los cinco pasos',
        items: [
          { title: 'Tu cobro', text: 'Cuándo te pagan, cuánto te llega ya con descuentos y a qué cuenta.' },
          { title: 'Tus cuentas', text: 'Todo donde tienes dinero hoy: bancos, efectivo, vales y ahorro.' },
          { title: 'Lo que debes', text: 'Cada deuda con su saldo de hoy. De tus tarjetas, también el último estado de cuenta.' },
          { title: 'Lo que vence', text: 'Renta, servicios, suscripciones, seguros y lo que pagas una vez al año. Al final, lo que te van a pagar.' },
          { title: 'Tu semana esencial', text: 'Cuánto te cuesta vivir una semana normal. Se aparta antes de decirte cuánto tienes libre.' },
        ],
      },
      {
        kind: 'tips',
        title: 'Para que salga bien',
        tone: 'do',
        items: [
          'Ten a la mano la app de tu banco y el último estado de cuenta de cada tarjeta.',
          'Usa el saldo de hoy, no el del corte.',
          'En tu semana esencial piensa en una semana normal: súper, gasolina, farmacia y servicios.',
          'Incluye lo que pagas una vez al año (seguro, predial, tenencia) para que no te sorprenda.',
          'Si no sabes un dato, pon tu mejor estimado: el cierre del jueves lo corrige.',
        ],
      },
      { kind: 'callout', tone: 'libre', text: 'Puedes hacerla por partes: la app guarda en qué paso vas y la retomas cuando quieras.' },
    ],
  },
  {
    slug: 'libre',
    title: 'Cuánto tienes libre',
    question: '¿Cuánto puedo gastar hoy?',
    lead: 'El Libre es lo que puedes gastar hasta tu próximo cobro sin dejar nada sin pagar. Es la cifra principal de Hoy.',
    blocks: [
      { kind: 'screen', caption: 'Así lo ves en Hoy', before: 'Te quedan', cents: 122_000, tone: 'libre', after: 'libres hasta el jueves 17.' },
      {
        kind: 'example',
        title: 'De dónde sale (ejemplo)',
        lines: [
          { label: 'En tus cuentas para vivir', detail: 'banco y efectivo', cents: 840_000 },
          { label: 'Pagos antes del cobro', detail: 'renta, internet y una mensualidad', cents: -380_000 },
          { label: 'Esencial que falta de la semana', detail: 'súper, gasolina y farmacia', cents: -210_000 },
          { label: 'Apartados', detail: 'pago de tarjeta y colchón', cents: -128_000 },
        ],
        total: { label: 'Libre hasta el jueves', cents: 122_000 },
        note: 'Toca la cifra en Hoy para ver este mismo desglose con tus números.',
      },
      {
        kind: 'defs',
        title: 'Palabras que vas a ver',
        items: [
          { term: 'Libre', text: 'Lo que puedes gastar hasta el jueves sin dejar nada sin pagar. Se ve en verde jade.' },
          { term: 'Comprometido', text: 'Lo que ya tiene destino: pagos que vienen y apartados. Se ve en ámbar.' },
          { term: 'Faltante', text: 'Lo que falta para cubrir algo, o un tope que se pasó. Se ve en coral.' },
          { term: 'Esencial', text: 'Lo que cuesta vivir una semana normal. Se aparta antes de calcular tu libre.' },
          { term: 'Apartado', text: 'Dinero con nombre: pago de tarjeta, colchón, un viaje. Ya no está libre.' },
          { term: 'Por cobrar', text: 'Aguinaldo, PTU, prima vacacional o fondo de ahorro. Se ven venir, pero no cuentan hasta que llegan.' },
        ],
      },
      {
        kind: 'tips',
        title: 'Para que la cifra sea confiable',
        tone: 'do',
        items: [
          'Registra el gasto justo después de pagar: mañana ya no te acuerdas.',
          'Si pagas con tarjeta, regístralo igual: la app aparta el pago desde ese día y no lo cuenta dos veces.',
          'Cada jueves pon el saldo real de tus bancos; si algo no cuadra, lo anotas o queda como ajuste con su motivo.',
        ],
      },
    ],
  },
  {
    slug: 'registrar',
    title: 'Registrar y ¿Me alcanza?',
    question: '¿Cómo registro un gasto y cómo decido si compro algo?',
    lead: 'Registrar toma tres toques. Preguntar antes de comprar toma cinco segundos y evita la mayoría de las fugas.',
    blocks: [
      {
        kind: 'steps',
        title: 'Registrar un gasto',
        items: [
          { title: 'Toca Registrar', text: 'El botón del centro en el celular, o Registrar en el menú de la PC (Alt + N).' },
          { title: 'Escribe el monto y elige la categoría', text: 'La cuenta ya viene puesta; cámbiala solo si pagaste con otra, por ejemplo con tarjeta.' },
          { title: 'Marca si lo tenías planeado', text: 'Planeado o Improvisado. Si fue improvisado, anota en una línea qué pasó: el jueves sabrás dónde dolió.' },
        ],
      },
      { kind: 'screen', caption: '¿Me alcanza? con una cena de $650', before: 'Te quedarían', cents: 57_000, tone: 'libre', after: 'libres hasta el jueves 17.' },
      {
        kind: 'steps',
        title: 'Antes de comprar: ¿Me alcanza?',
        items: [
          { title: 'Escribe cuánto cuesta', text: 'La app te dice cuánto te quedaría libre hasta el jueves, o cuánto te faltaría.' },
          { title: 'Decide con la cifra', text: 'Si te alcanza y lo tenías pensado, cómpralo tranquilo. Si es comida, revisa tu tope de la semana.' },
          { title: 'Si no lo planeaste: Lo pienso 24 horas', text: 'Se guarda en tu lista Lo quiero comprar y mañana decides con la cabeza fría.' },
          { title: 'O mejor apártalo', text: 'Con Mejor lo aparto para mi deuda, ese dinero se vuelve abono y no gasto.' },
        ],
      },
      { kind: 'callout', tone: 'comprometido', text: 'Regla práctica: para comida, un tope semanal visible; para todo lo demás que no planeaste, 24 horas de pausa.' },
      {
        kind: 'tips',
        title: 'Recomendaciones',
        tone: 'do',
        items: [
          'Registra en el momento, en la fila o en el carro: son 10 segundos.',
          'Usa Improvisado sin culpa: sirve para encontrar patrones, no para regañarte.',
          'Si dudas entre dos categorías, elige la más simple. Lo que importa es el monto y si era planeado.',
          'Una compra a meses solo es sana si la mensualidad ya cabe en tu reparto.',
        ],
      },
      {
        kind: 'tips',
        title: 'Evita',
        tone: 'avoid',
        items: [
          'Registrar todo el domingo de memoria: se olvidan los gastos chicos, que son los que más suman.',
          'Llamar ahorro a lo que no compraste. Si no lo apartas, no es ahorro.',
        ],
      },
    ],
  },
  {
    slug: 'cierre',
    title: 'El cierre del jueves',
    question: '¿Qué hago cada jueves?',
    lead: 'Cuatro pasos, unos cinco minutos, la noche del cobro. Es planear, hacer, verificar y actuar, aplicado a tu dinero.',
    blocks: [
      {
        kind: 'steps',
        title: 'Los cuatro pasos',
        items: [
          { title: 'Concilia tus saldos', text: 'Escribe lo que dicen tus bancos hoy. Si algo no cuadra, lo ves antes de repartir.' },
          { title: 'Reparte tu cobro', text: 'Primero lo obligado hasta el próximo cobro; el resto, con tus porcentajes, hasta dejar $0 sin destino.' },
          { title: 'Revisa tu semana', text: 'Tres cifras: sin planear, abono real a deuda y sobrante. Y dónde dolió lo no planeado.' },
          { title: 'Ajusta una cosa', text: 'Una sola, concreta, para la semana que entra. El siguiente jueves la app te pregunta si la cumpliste.' },
        ],
      },
      {
        kind: 'split',
        title: 'Dónde dolió: lo no planeado por categoría (ejemplo)',
        baseCents: 200_000,
        parts: [
          { label: 'Comida fuera', percent: 55 },
          { label: 'Otro', percent: 30 },
          { label: 'Café', percent: 15 },
        ],
        note: 'Comida fuera fue más de la mitad: el ajuste que más rinde es llevar comida dos días, no dejar el café.',
      },
      {
        kind: 'tips',
        title: 'Buenos ajustes, uno por semana',
        tone: 'do',
        items: [
          'Llevar comida el miércoles.',
          'Bajar $200 el tope de comida fuera.',
          'Cancelar una suscripción que no usaste en el mes.',
          'Pagar la tarjeta completa en su fecha para no cargar saldo.',
          'Si el mismo dolor se repite tres semanas, pregúntate cinco porqués antes de decidir.',
        ],
      },
      { kind: 'callout', tone: 'libre', text: 'Lo que más cuenta es cerrar todas las semanas, también las malas. Cuatro cierres seguidos sin quedar en negativo te sacan del nivel 1.' },
      {
        kind: 'tips',
        title: 'Evita',
        tone: 'avoid',
        items: [
          'Saltarte el cierre porque la semana salió mal: es justo cuando más sirve.',
          'Proponerte cinco cambios a la vez. Uno se cumple; cinco se olvidan.',
        ],
      },
    ],
  },
  {
    slug: 'reparto',
    title: 'El reparto del cobro',
    question: '¿A dónde va cada peso de mi cobro?',
    lead: 'Cada jueves tu cobro se reparte en dos capas: primero lo obligado, después el resto con porcentajes según tu nivel.',
    blocks: [
      {
        kind: 'example',
        title: 'Ejemplo: cobras $9,000 en la semana',
        lines: [
          { label: 'Cobro de la semana', detail: 'ya con descuentos', cents: 900_000 },
          { label: 'Pagos antes del próximo cobro', detail: 'renta proporcional y servicios', cents: -250_000 },
          { label: 'Pago de tarjeta', detail: 'lo que compraste con ella', cents: -80_000 },
          { label: 'Esencial de la semana', detail: 'súper, gasolina y farmacia', cents: -270_000 },
        ],
        total: { label: 'El resto, para tus porcentajes', cents: 300_000 },
      },
      {
        kind: 'split',
        title: 'El resto en el nivel 3, Deuda cara a cero',
        baseCents: 300_000,
        parts: [
          { label: 'Abono extra a deuda', percent: 60, detail: 'a tu deuda más cara' },
          { label: 'Colchón', percent: 5, detail: 'se transfiere a tu reserva, fuera de tu cuenta de gasto' },
          { label: 'Para ti', percent: 15, detail: 'tu tope de la semana para gustos, sin culpa' },
          { label: 'Caridad', percent: 5, detail: 'se aparta' },
          { label: 'Imprevistos', percent: 15, detail: 'se queda libre para lo que salga' },
        ],
      },
      {
        kind: 'splits',
        title: 'Porcentajes sugeridos por nivel',
        legend: ['Abono extra a deuda', 'Colchón', 'Para ti', 'Caridad', 'Imprevistos'],
        rows: [
          { label: 'Nivel 1', percents: [20, 40, 15, 5, 20] },
          { label: 'Nivel 2', percents: [20, 45, 15, 5, 15] },
          { label: 'Nivel 3', percents: [60, 5, 15, 5, 15] },
          { label: 'Nivel 4 en adelante', percents: [0, 60, 15, 10, 15] },
        ],
        note: 'Cambian solos cuando subes de nivel. Puedes poner los tuyos en Plan, en Cada cobro se reparte.',
      },
      {
        kind: 'tips',
        title: 'Recomendaciones',
        tone: 'do',
        items: [
          'Págate primero: el colchón y el abono se apartan el jueves, antes de gastar.',
          'Deja algo para ti aunque sea poco: un plan sin gustos se rompe.',
          'Un ingreso extra (aguinaldo, PTU, un bono) va completo a lo que pide tu nivel: tu reserva o tu deuda más cara.',
          'Cuando liquides una deuda, su pago se suma al abono de la siguiente.',
        ],
      },
    ],
  },
  {
    slug: 'deudas',
    title: 'Deudas y tarjetas',
    question: '¿Cómo salgo de mis deudas sin pagar de más?',
    lead: 'Una deuda a la vez, la más cara primero, y nunca solo el mínimo.',
    blocks: [
      { kind: 'callout', tone: 'faltante', text: 'Deuda cara es la que cuesta más de 30 % de CAT al año: préstamos en línea, créditos de nómina caros y el saldo de tarjeta que no liquidaste a tiempo.' },
      {
        kind: 'example',
        title: 'El pago mínimo: tarjeta con $20,000 al 60 % anual',
        lines: [
          { label: 'Pago mínimo del mes', detail: '1.5 % del saldo más intereses e IVA', cents: 146_000 },
          { label: 'Intereses e IVA', detail: '5 % al mes más IVA, sobre $20,000', cents: -116_000 },
        ],
        total: { label: 'Lo que de verdad baja tu deuda', cents: 30_000 },
        note: 'De cada $1,460 que pagas, solo $300 bajan tu deuda. Paga por lo menos el pago para no generar intereses.',
      },
      {
        kind: 'compare',
        title: 'Avalancha o bola de nieve',
        items: [
          { name: 'Avalancha', text: 'Todo peso extra a la deuda de tasa más alta. Es la que menos intereses te cuesta.', best: 'Mejor en pesos. Es la que sugiere la app.' },
          { name: 'Bola de nieve', text: 'Todo peso extra a la deuda de saldo más chico. Liquidas una pronto y ves avance.', best: 'Mejor si necesitas una victoria rápida para no soltarlo.' },
        ],
      },
      {
        kind: 'steps',
        title: 'El plan',
        items: [
          { title: 'Cubre todas al corriente', text: 'Por lo menos el mínimo de cada una, y el pago para no generar intereses de cada tarjeta en cuanto puedas.' },
          { title: 'Elige una sola', text: 'La de tasa más alta. Todo el abono extra del reparto va ahí.' },
          { title: 'Cuando la liquides, pasa su pago a la siguiente', text: 'El pago que se libera se suma al abono: cada deuda cae más rápido que la anterior.' },
          { title: 'No abras deuda nueva para consumo', text: 'Una compra a meses sin intereses solo si la mensualidad ya cabe en tu reparto.' },
        ],
      },
      {
        kind: 'ranges',
        title: 'Cuánto pesa tu deuda',
        items: [
          { label: 'Carga de deuda', formula: 'Pagos de deuda ÷ ingreso neto', healthy: 'Menos de 20 % sin vivienda; menos de 36 % con vivienda', from: 0, to: 20, max: 60, unit: '%' },
        ],
      },
      {
        kind: 'tips',
        title: 'Evita',
        tone: 'avoid',
        items: [
          'Pagar solo el mínimo.',
          'Apilar compras a meses: cada una se come parte de tus cobros futuros.',
          'Invertir mientras tienes deuda cara: ninguna inversión segura rinde 60 %.',
          'Pedir un préstamo para pagar otro sin bajar la tasa ni dejar de usar la tarjeta.',
        ],
      },
    ],
  },
  {
    slug: 'niveles',
    title: 'Los 8 niveles',
    question: '¿En qué me enfoco ahora?',
    lead: 'Un nivel a la vez. Cada uno tiene una meta medible; cuando la cumples, la app te sube de nivel sola.',
    blocks: [
      {
        kind: 'ladder',
        title: 'Del control a la libertad',
        items: [
          { name: 'Foto y control', exit: 'Tu Foto de hoy está completa y llevas 4 cierres de jueves seguidos sin quedar en negativo.', doing: 'Registra todo, pregunta antes de comprar y cierra cada jueves. Si tu empleador iguala tu fondo de ahorro, apórtale lo máximo que iguale.' },
          { name: 'Colchón inicial', exit: 'Tienes un mes de gasto esencial guardado aparte, fuera de tu cuenta de gasto.', doing: 'Junta un mes de gasto esencial en una cuenta aparte, líquida y segura, por ejemplo CETES con liquidez diaria.' },
          { name: 'Deuda cara a cero', exit: '$0 de saldo que genere intereses caros (CAT mayor a 30 %). Las compras a meses sin intereses al corriente no cuentan.', doing: 'Todo el abono extra a una sola deuda, la de tasa más alta.' },
          { name: 'Reserva completa', exit: 'Tienes de 3 a 6 meses de gasto esencial: 90 días de respaldo o más.', doing: 'Sube tu reserva hasta 90 días de gasto esencial o más.' },
          { name: 'Futuro con ventaja fiscal', exit: 'Aportas cada mes a tu retiro con deducción: un PPR o tu Afore.', doing: 'Aporta cada mes a un PPR o a tu Afore con permanencia hasta los 65 años, y deduce hasta el tope.' },
          { name: 'Tu negocio con reglas', exit: 'El negocio lleva 3 meses seguidos con utilidad y te paga un retiro de dueño sin tocar tu sueldo.', doing: 'Reparte cada cobro del negocio: impuestos, tu retiro, utilidad y operación.' },
          { name: 'Patrimonio', exit: 'Reúnes el enganche de tu terreno o casa sin deuda cara viva.', doing: 'Junta el enganche de un terreno o casa con escritura, sin deuda cara.' },
          { name: 'Deuda positiva y libertad', exit: 'Toda tu deuda es productiva y tu ingreso pasivo es igual o mayor a tu gasto esencial.', doing: 'Solo deuda que cumple las cuatro condiciones, hasta que tu ingreso pasivo cubra tu gasto esencial.' },
        ],
      },
      { kind: 'callout', tone: 'comprometido', text: 'Por qué en este orden: invertir mientras pagas tarjeta al 60 % pierde contra la deuda, y sin reserva cualquier imprevisto se vuelve deuda nueva.' },
      { kind: 'callout', tone: 'libre', text: 'Si pierdes un nivel, por ejemplo porque usaste el colchón, la app te lo dice y lo recuperas primero. Así está pensado.' },
    ],
  },
  {
    slug: 'numeros',
    title: 'Tus números: rangos sanos',
    question: '¿Cómo sé si voy bien?',
    lead: 'Los indicadores de un director financiero, con el rango que se considera sano. La app los calcula sola con tus movimientos.',
    blocks: [
      {
        kind: 'ranges',
        title: 'Indicadores y su rango sano',
        items: [
          { label: 'Sin planear', formula: 'Gasto sin planear ÷ gasto total de la semana', healthy: 'Menos de 10 %', from: 0, to: 10, max: 40, unit: '%' },
          { label: 'Carga de deuda', formula: 'Pagos de deuda ÷ ingreso neto', healthy: 'Menos de 20 % sin vivienda; menos de 36 % con vivienda', from: 0, to: 20, max: 60, unit: '%' },
          { label: 'Gasto esencial', formula: 'Esencial del mes ÷ ingreso neto', healthy: 'De 50 a 60 % o menos', from: 0, to: 60, max: 100, unit: '%' },
          { label: 'Tasa de ahorro', formula: '(Ahorro + inversión + abono extra) ÷ ingreso neto', healthy: '20 % o más desde el nivel 4', from: 20, to: 50, max: 50, unit: '%' },
          { label: 'Días de respaldo', formula: 'Reserva ÷ gasto esencial de un día', healthy: '30 en el nivel 2; 90 o más en el nivel 4', from: 90, to: 180, max: 180, unit: 'días' },
        ],
      },
      {
        kind: 'example',
        title: 'Ejemplo: tasa de ahorro de un mes con $36,000 de ingreso',
        lines: [
          { label: 'A tu reserva', cents: 360_000 },
          { label: 'Abono extra a deuda', cents: 300_000 },
          { label: 'PPR', cents: 100_000 },
        ],
        total: { label: 'Ahorro del mes', cents: 760_000 },
        note: '$7,600 de $36,000 es 21 %: arriba del 20 % sano.',
      },
      {
        kind: 'defs',
        title: 'Otros que vas a ver',
        items: [
          { term: 'Libre hasta el jueves', text: '$0 o más todos los días.' },
          { term: 'Intereses al mes', text: 'Lo que pagas al banco por tus deudas. Debe tender a $0 de deuda cara.' },
          { term: 'Patrimonio neto', text: 'Lo que tienes menos lo que debes. Debe crecer cada mes.' },
          { term: 'Fuentes de ingreso', text: 'Dos o más te hacen menos dependiente de una sola.' },
          { term: 'Punto de cruce', text: 'Ingreso pasivo ÷ gasto esencial. Al llegar a 100 %, tu dinero paga tu vida.' },
        ],
      },
      {
        kind: 'tips',
        title: 'Cómo leerlos',
        tone: 'do',
        items: [
          'Mira la tendencia, no un solo mes. Un mes malo con buena tendencia está bien.',
          'Si el esencial pasa de 60 % de tu ingreso, el problema no es el café: revisa renta, coche o deudas.',
          'Importa el CSV de tu banco en Movimientos para ver meses anteriores.',
        ],
      },
    ],
  },
  {
    slug: 'patrimonio',
    title: 'Patrimonio y retiro',
    question: '¿Cómo hago crecer lo que tengo?',
    lead: 'Patrimonio junta tu Afore, PPR, INFONAVIT e inversiones, y te dice cuánto rinden de verdad, ya descontada la inflación.',
    blocks: [
      {
        kind: 'steps',
        title: 'Cómo usarlo',
        items: [
          { title: 'Agrega cada cuenta de largo plazo', text: 'En Patrimonio, Agregar: Afore o PPR (marca si es deducible), INFONAVIT o inversión.' },
          { title: 'Actualiza su valor', text: 'Cada mes o con cada estado de cuenta, toca la cuenta y pon lo que vale hoy. La app separa lo que pusiste de lo que ganó.' },
          { title: 'Ponle una meta', text: 'Enganche, terreno o casa. La app te dice cuánto apartar cada semana para llegar a tiempo.' },
          { title: 'Juega con el simulador', text: 'Cuánto tendrías en 10, 20 o 30 años. Es hipotético y nunca se mezcla con tus números reales.' },
        ],
      },
      {
        kind: 'example',
        title: 'Rendimiento real: tu Afore en un año (ejemplo)',
        lines: [
          { label: 'Lo que pusiste', cents: 10_000_000 },
          { label: 'Lo que ganó', cents: 1_000_000 },
        ],
        total: { label: 'Lo que vale hoy', cents: 11_000_000 },
        note: 'Rinde +10 %. Si la inflación del año fue 4 %, después de inflación rinde cerca de +5.8 %: eso es lo que de verdad creció.',
      },
      { kind: 'callout', tone: 'comprometido', text: 'Retiro deducible: lo que aportas a un PPR o a tu Afore con permanencia hasta los 65 años se deduce hasta el menor entre 10 % de tus ingresos y 5 UMA anuales ($213,973 en 2026). Pide tu constancia y confírmalo con tu contador.' },
      {
        kind: 'steps',
        title: 'Las cuatro condiciones de una deuda positiva',
        items: [
          { title: 'Produce', text: 'Compra algo que produce ingreso: una renta o un negocio que factura.' },
          { title: 'Rinde más de lo que cuesta', text: 'Lo que rinde, después de impuestos, es mayor que lo que cuesta la deuda.' },
          { title: 'Cubre el pago con margen', text: 'Su ingreso cubre al menos 1.25 veces el pago.' },
          { title: 'Aguanta el peor caso', text: 'Aguantas 6 meses sin ese ingreso sin tocar tu reserva.' },
        ],
      },
      {
        kind: 'tips',
        title: 'Recomendaciones',
        tone: 'do',
        items: [
          'Compra solo terreno con escritura: revisa el folio en el Registro Público, pide el certificado de libertad de gravamen y firma ante notario.',
          'Tu INFONAVIT cuenta como patrimonio, no como dinero para vivir.',
          'Marca como ingreso pasivo las categorías de rentas o intereses: así se mide tu punto de cruce.',
        ],
      },
      {
        kind: 'tips',
        title: 'Evita',
        tone: 'avoid',
        items: [
          'Retirar el PPR antes de los 65 años: pierdes la deducción y te retienen 20 %.',
          'Llamar buena a una deuda que no cumple las cuatro condiciones.',
          'Invertir en algo que no entiendes o que promete rendimientos fijos muy altos.',
        ],
      },
    ],
  },
  {
    slug: 'negocio',
    title: 'Tu negocio',
    question: '¿Cómo separo el negocio de lo mío?',
    lead: 'El negocio tiene su propio libro y su dinero nunca se suma a tu libre: te paga un retiro de dueño, como un sueldo.',
    blocks: [
      {
        kind: 'example',
        title: 'Ejemplo: un cliente te paga $11,600 con IVA',
        lines: [
          { label: 'Cobro', cents: 1_160_000 },
          { label: 'IVA cobrado', detail: 'es del SAT, no tuyo', cents: -160_000 },
          { label: 'ISR apartado', detail: '1 % sugerido; se cambia en Plan', cents: -10_000 },
        ],
        total: { label: 'Lo que se reparte', cents: 990_000 },
      },
      {
        kind: 'split',
        title: 'Reglas sugeridas del negocio',
        baseCents: 990_000,
        parts: [
          { label: 'Tu retiro', percent: 30, detail: 'tu sueldo de dueño' },
          { label: 'Utilidad del negocio', percent: 10, detail: 'se queda en el negocio' },
          { label: 'Operación', percent: 60, detail: 'para pagar lo del mes' },
        ],
        note: 'La utilidad primero, no lo que sobre. Confirma tu régimen y tus tasas con tu contador.',
      },
      {
        kind: 'steps',
        title: 'Cómo usarlo',
        items: [
          { title: 'Cambia al libro Mi negocio', text: 'Desde el menú de la PC, o tocando el nombre del libro arriba en el celular.' },
          { title: 'Registra ventas y gastos con su IVA', text: 'La app aparta los impuestos sola y te dice cuánto te puedes retirar.' },
          { title: 'Retírate tu sueldo de dueño', text: 'Como transferencia a tu cuenta personal: entra a tu libro personal como ingreso.' },
          { title: 'Da de alta a tus clientes', text: 'Con su mensualidad: tu ingreso recurrente es la métrica que manda.' },
        ],
      },
      {
        kind: 'tips',
        title: 'Recomendaciones',
        tone: 'do',
        items: [
          'Registra las inversiones únicas (diseño, desarrollo) aparte y calcula en cuánto tiempo se recuperan.',
          'Nivel 6: tres meses seguidos con utilidad y un retiro de dueño, sin poner dinero de tu sueldo.',
        ],
      },
      {
        kind: 'tips',
        title: 'Evita',
        tone: 'avoid',
        items: [
          'Pagar gastos personales con la cuenta del negocio.',
          'Contar el IVA cobrado como ingreso.',
          'Que tu sueldo subsidie al negocio mes tras mes.',
        ],
      },
    ],
  },
  {
    slug: 'escenarios',
    title: '¿Qué hago si...?',
    question: 'Situaciones comunes y qué hacer en cada una.',
    lead: 'Situaciones de todos los días, con la jugada recomendada y dónde hacerla en la app.',
    blocks: [
      {
        kind: 'scenarios',
        title: 'Toca la que se parezca a la tuya',
        items: [
          {
            situation: 'Me llegó el aguinaldo, la PTU o un bono',
            answer: 'Va completo a lo que pide tu nivel.',
            steps: [
              'Regístralo cuando llegue; antes no cuenta.',
              'En el nivel 3, a tu deuda más cara; en los demás, a tu colchón o reserva.',
              'Si quieres darte un gusto, que sea un porcentaje chico decidido antes de cobrar, por ejemplo 10 %.',
            ],
          },
          {
            situation: 'Me salió un imprevisto de $5,000',
            answer: 'Para eso es el colchón.',
            steps: [
              'Págalo desde tu reserva y regístralo.',
              'Si bajaste de nivel, la app te lo dice y lo recuperas primero.',
              'Sin colchón, págalo con lo más barato que tengas (nunca un préstamo en línea) y súbele al colchón en el siguiente reparto.',
            ],
          },
          {
            situation: 'Me quedé sin ingreso',
            answer: 'Tu reserva te compra tiempo: protégela.',
            steps: [
              'Mira tus días de respaldo en Números: es cuánto aguantas.',
              'Recorta a lo esencial y pausa el abono extra; los mínimos sí se pagan.',
              'Habla con tus acreedores antes de atrasarte y pide cualquier reestructura por escrito.',
            ],
          },
          {
            situation: 'Quiero comprar algo a meses sin intereses',
            answer: 'Solo si la mensualidad ya cabe.',
            steps: [
              'Pregúntalo en ¿Me alcanza? con el precio total.',
              'Al registrarlo, elige los meses: la app aparta solo la mensualidad.',
              'No la apiles con otras compras a meses.',
            ],
          },
          {
            situation: 'Se me pasó el tope de comida',
            answer: 'No pasa nada: ajusta y sigue.',
            steps: [
              'Lo que te pasaste se resta de tu libre.',
              'El jueves revisa dónde dolió.',
              'Un ajuste típico: llevar comida un día o pedir solo una vez por semana.',
            ],
          },
          {
            situation: 'Me ofrecen un préstamo o una tarjeta nueva',
            answer: 'Solo si compra algo que produce y cumple las cuatro condiciones.',
            steps: [
              'Si es para consumo, no.',
              'Si es para juntar deudas, solo si baja el costo total y dejas de usar la tarjeta que pagas.',
              'Compara el CAT con los comparadores de la CONDUSEF.',
            ],
          },
          {
            situation: 'Quedé en negativo esta semana',
            answer: 'Cierra la semana igual: es cuando más sirve.',
            steps: [
              'Haz el cierre del jueves aunque no te guste el número.',
              'Mira dónde dolió: casi siempre son una o dos categorías.',
              'Elige un solo ajuste para la semana que entra.',
            ],
          },
          {
            situation: 'Cobré mucho en el negocio este mes',
            answer: 'Sigue las reglas, no el ánimo.',
            steps: [
              'Primero se apartan los impuestos.',
              'Retírate tu porcentaje de dueño, no más.',
              'La utilidad se queda en el negocio: es su reserva para los meses flojos.',
            ],
          },
          {
            situation: 'Quiero empezar a invertir',
            answer: 'Primero el orden.',
            steps: [
              '¿Tienes deuda cara? Primero eso: nivel 3.',
              '¿Tienes 90 días de respaldo? Si no, primero la reserva: nivel 4.',
              'Después, retiro deducible (nivel 5) y fondos de bajo costo. Usa el simulador para ver lo que hace el tiempo.',
            ],
          },
        ],
      },
    ],
  },
  {
    slug: 'practicas',
    title: 'Mejores prácticas',
    question: '¿Qué hábitos mueven la aguja?',
    lead: 'Lo que hacen las personas a las que su dinero les rinde, en reglas simples.',
    blocks: [
      {
        kind: 'split',
        title: 'Una referencia para tu ingreso del mes',
        parts: [
          { label: 'Esencial', percent: 50, detail: 'súper, renta, servicios, transporte y mínimos' },
          { label: 'Lo demás', percent: 30, detail: 'gustos, comida fuera y para ti' },
          { label: 'Ahorro y abono extra', percent: 20, detail: 'colchón, reserva, retiro y abono a deuda' },
        ],
        note: 'Es una referencia, no una regla. Si tu esencial pasa de 60 %, el ajuste grande está en renta, coche o deudas.',
      },
      {
        kind: 'steps',
        title: 'Las siete reglas de los números confiables',
        items: [
          { title: 'Lo esperado no es tuyo hasta que llega', text: 'Aguinaldo, PTU y prima se ven como por cobrar y no suman a tu libre.' },
          { title: 'Una deuda nunca es ingreso', text: 'Un préstamo sube tu efectivo y tu deuda al mismo tiempo: no eres más rico.' },
          { title: 'Cada peso se aparta una sola vez', text: 'Si ya tiene destino, no está libre.' },
          { title: 'La tarjeta se paga desde la compra', text: 'Al comprar con crédito, ese dinero deja de estar libre ese mismo día.' },
          { title: 'El negocio no es tu cartera', text: 'El negocio te paga un sueldo de dueño; lo demás es del negocio.' },
          { title: 'Los totales se calculan, nunca se teclean', text: 'Todo total sale de tus movimientos.' },
          { title: 'Mide contra tu gasto real', text: 'Tu respaldo se mide en días de tu gasto esencial, no contra el ingreso que quisieras.' },
        ],
      },
      {
        kind: 'tips',
        title: 'Hábitos que funcionan',
        tone: 'do',
        items: [
          'Aparta en lugar de decir "me ahorré": si no compraste algo de $4,000 pero tenías $800 libres, aparta los $800.',
          'Dinero para ti, sin culpa: un presupuesto sin gustos se rompe.',
          'Tope visible para comida; pausa de 24 horas para lo demás.',
          'Automatiza lo bueno: el reparto se aplica solo cada jueves.',
          'Celebra niveles, no rachas.',
          'Define tu "suficiente": sin un número, cualquier ingreso se siente poco.',
          'Mira dónde duele sin culparte: dice qué ajuste vale la pena.',
        ],
      },
      {
        kind: 'tips',
        title: 'Lo que la mayoría hace mal',
        tone: 'avoid',
        items: [
          'Pagar solo el mínimo.',
          'Contar el aguinaldo antes de cobrarlo.',
          'Apilar compras a meses sin intereses.',
          'Invertir con deuda cara viva.',
          'Mezclar el negocio con lo personal.',
          'Comprar terreno sin escritura.',
          'Retirar el PPR antes de tiempo.',
        ],
      },
      { kind: 'callout', tone: 'comprometido', text: DISCLAIMER },
    ],
  },
]

export function topicBySlug(slug: string): GuideTopic | undefined {
  return TOPICS.find((topic) => topic.slug === slug)
}

/** The topic after this one, to keep reading. */
export function nextTopic(slug: string): GuideTopic | undefined {
  const index = TOPICS.findIndex((topic) => topic.slug === slug)
  return index === -1 ? undefined : TOPICS[index + 1]
}
