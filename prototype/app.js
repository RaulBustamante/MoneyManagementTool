/* Solvencia prototype. All data is fictional: this repository is public. */
(function () {
  'use strict';

  var mxn = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
  var DOW = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
  var DOW_SHORT = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
  var MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

  function d(y, m, day) { return new Date(y, m - 1, day); }
  var mxnCents = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', minimumFractionDigits: 2, maximumFractionDigits: 2 });
  // NFR-09: whole pesos unless the amount has cents.
  function money(n) { var c = Math.round(n * 100); return c % 100 === 0 ? mxn.format(c / 100) : mxnCents.format(c / 100); }
  function sum(list, key) { return list.reduce(function (t, x) { return t + (key ? x[key] : x); }, 0); }
  function dayName(date) { return DOW[date.getDay()] + ' ' + date.getDate(); }
  function longDate(date) { return DOW[date.getDay()] + ' ' + date.getDate() + ' de ' + MONTHS[date.getMonth()]; }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  var ICONS = {
    chevronDown: '<path d="m6 9 6 6 6-6"/>',
    chevronRight: '<path d="m9 6 6 6-6 6"/>',
    chevronLeft: '<path d="m15 6-6 6 6 6"/>',
    settings: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
    home: '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
    list: '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    calendar: '<rect x="3" y="4.5" width="18" height="16.5" rx="2.5"/><path d="M16 2.5v4M8 2.5v4M3 10h18"/>',
    steps: '<path d="M3 20h5v-5h5v-5h5V5h3"/>',
    x: '<path d="M18 6 6 18M6 6l12 12"/>',
    wifiOff: '<path d="M2 2l20 20"/><path d="M8.5 16.4a5 5 0 0 1 7 0"/><path d="M5 12.9a10 10 0 0 1 4.2-2.5"/><path d="M19 12.9a10 10 0 0 0-2.1-1.6"/><path d="M12 20h.01"/>',
    payroll: '<path d="M4 7h16v10H4z"/><path d="M8 12h.01M16 12h.01"/><circle cx="12" cy="12" r="2"/>'
  };
  function icon(name, cls) {
    return '<svg class="icon ' + (cls || '') + '" viewBox="0 0 24 24" aria-hidden="true">' + ICONS[name] + '</svg>';
  }

  /* ------------------------------------------------------------------ */
  /* Fictional data                                                      */
  /* ------------------------------------------------------------------ */

  function initialData() {
    return {
      today: d(2026, 12, 14),
      payday: d(2026, 12, 17),
      payAmount: 7850,
      week: 51,
      cuentas: [
        { id: 'norte', nombre: 'Banco Norte', detalle: 'Débito de nómina', tipo: 'debito', saldo: 4350, paraVivir: true },
        { id: 'efectivo', nombre: 'Efectivo', detalle: 'Cartera', tipo: 'efectivo', saldo: 650, paraVivir: true },
        { id: 'digital', nombre: 'Cuenta digital', detalle: 'Débito', tipo: 'debito', saldo: 1000, paraVivir: true },
        { id: 'oro', nombre: 'Tarjeta Oro', detalle: 'Crédito', tipo: 'credito', saldo: 0, paraVivir: false },
        { id: 'colchon', nombre: 'Colchón', frase: 'tu colchón', detalle: 'Ahorro a la vista', tipo: 'ahorro', saldo: 9500, paraVivir: false },
        { id: 'cetes', nombre: 'CETES', frase: 'tus CETES', detalle: 'Inversión', tipo: 'inversion', saldo: 3000, paraVivir: false }
      ],
      deudas: [
        { id: 'oro', nombre: 'Tarjeta Oro', tipo: 'Tarjeta de crédito', saldo: 8940, original: 14400, cat: 'CAT 68 %', cara: true,
          corte: 'día 3 de cada mes', limite: d(2026, 12, 15), saldoCorte: 6250, sinIntereses: 6250, minimo: 780, plan: 1250, interesEstimado: 200,
          msi: [{ que: 'Celular', pagadas: 4, total: 12, mensualidad: 650, termina: 'agosto 2027' }] },
        { id: 'linea', nombre: 'Préstamo en línea', tipo: 'Préstamo personal', saldo: 4200, original: 6000, cat: 'CAT 95 %', cara: true, cuota: 300, frecuencia: 'cada semana' },
        { id: 'nomina', nombre: 'Crédito por nómina', tipo: 'Se descuenta del cobro', saldo: 7800, original: 17300, cat: 'CAT 28 %', porNomina: true, cuota: 520, frecuencia: 'cada jueves' }
      ],
      compromisos: [
        { id: 'c1', deuda: 'oro', nombre: 'Tarjeta Oro', detalle: 'Tu plan: $1,250. Sin intereses: $6,250', fecha: d(2026, 12, 15), monto: 1250 },
        { id: 'c2', nombre: 'Internet y celular', detalle: 'Servicio mensual', fecha: d(2026, 12, 16), monto: 650 },
        { id: 'c3', deuda: 'linea', nombre: 'Préstamo en línea', detalle: 'Cuota 15 de 30', fecha: d(2026, 12, 16), monto: 300 },
        { id: 'c4', deuda: 'nomina', nombre: 'Crédito por nómina', detalle: 'Se descuenta de tu cobro', fecha: d(2026, 12, 17), monto: 520, porNomina: true },
        { id: 'c5', nombre: 'Luz', detalle: 'Bimestral', fecha: d(2026, 12, 21), monto: 420 },
        { id: 'c6', deuda: 'linea', nombre: 'Préstamo en línea', detalle: 'Cuota 16 de 30', fecha: d(2026, 12, 23), monto: 300 },
        { id: 'c7', deuda: 'nomina', nombre: 'Crédito por nómina', detalle: 'Se descuenta de tu cobro', fecha: d(2026, 12, 24), monto: 520, porNomina: true },
        { id: 'c8', deuda: 'oro', nombre: 'Tarjeta Oro', detalle: 'Corte del 3 de enero', fecha: d(2027, 1, 15), monto: 1250 },
        { id: 'c9', nombre: 'Predial 2027', detalle: 'Anual; con descuento si pagas en enero', fecha: d(2027, 1, 31), monto: 1800 }
      ],
      esencial: [
        { id: 'super', nombre: 'Súper', monto: 900 },
        { id: 'gasolina', nombre: 'Gasolina', monto: 500 }
      ],
      apartados: [
        { id: 'deuda', nombre: 'Abono extra a deuda', monto: 800 }
      ],
      topes: [
        { id: 'fuera', nombre: 'Comida fuera', limite: 800, gastado: 300 },
        { id: 'parati', nombre: 'Para ti', limite: 400, gastado: 100 }
      ],
      movimientos: [
        { fecha: d(2026, 12, 14), nombre: 'Café', cat: 'Café', cuenta: 'Efectivo', monto: 55, planeado: false },
        { fecha: d(2026, 12, 13), nombre: 'Súper', cat: 'Súper', cuenta: 'Banco Norte', monto: 340, planeado: true },
        { fecha: d(2026, 12, 12), nombre: 'Farmacia', cat: 'Farmacia', cuenta: 'Efectivo', monto: 180, planeado: true },
        { fecha: d(2026, 12, 12), nombre: 'Cine', cat: 'Para ti', cuenta: 'Cuenta digital', monto: 100, planeado: true },
        { fecha: d(2026, 12, 11), nombre: 'Pedido al salir tarde', cat: 'Comida fuera', cuenta: 'Banco Norte', monto: 300, planeado: false },
        { fecha: d(2026, 12, 11), nombre: 'Gasolina', cat: 'Gasolina', cuenta: 'Banco Norte', monto: 500, planeado: true },
        { fecha: d(2026, 12, 10), nombre: 'Súper', cat: 'Súper', cuenta: 'Banco Norte', monto: 760, planeado: true },
        { fecha: d(2026, 12, 10), nombre: 'Abono a Tarjeta Oro', cat: 'Abono', cuenta: 'Banco Norte', monto: 1000, tipo: 'abono' },
        { fecha: d(2026, 12, 10), nombre: 'Cobro de nómina', cat: 'Ingreso', cuenta: 'Banco Norte', monto: 7850, tipo: 'ingreso' }
      ],
      nivel: { n: 2, total: 8, nombre: 'Colchón inicial', actual: 9500, meta: 12000 },
      negocio: { caja: 5760, iva: 960, isr: 60, retiro: 1800, cobrado: 6000, clientes: 2, gastos: 1200 },
      pensando: []
    };
  }

  // Exit criteria copied from docs/METODO.md. Levels 5 to 8 are measured from Phase 3 on (NIV-01).
  var LEVELS = [
    { name: 'Foto y control', exit: 'Tu Foto de hoy está completa y llevas 4 cierres de jueves seguidos sin quedar en negativo.' },
    { name: 'Colchón inicial', exit: 'Tienes un mes de gasto esencial guardado aparte, fuera de tu cuenta de gasto (unos 30 días de respaldo).' },
    { name: 'Deuda cara a cero', exit: '$0 de saldo que genere intereses caros (CAT mayor a 30 %). No cuentan las compras a meses sin intereses al corriente ni las compras del periodo que ya tienen su apartado.' },
    { name: 'Reserva completa', exit: 'Tienes de 3 a 6 meses de gasto esencial, es decir, 90 días de respaldo o más.' },
    { name: 'Futuro con ventaja fiscal', exit: 'Aportas cada mes a tu retiro con deducción: un PPR o aportaciones a tu Afore que cumplen la permanencia hasta los 65 años.', later: true },
    { name: 'Tu negocio con reglas', exit: 'El negocio lleva 3 meses seguidos con utilidad y te paga un retiro de dueño sin tocar tu sueldo.', later: true },
    { name: 'Patrimonio', exit: 'Reúnes el enganche de tu terreno o casa sin deuda cara viva y con INFONAVIT a tu favor.', later: true },
    { name: 'Deuda positiva y libertad', exit: 'Toda tu deuda es productiva y tu ingreso pasivo es igual o mayor a tu gasto esencial (el punto de cruce).', later: true }
  ];
  var CATEGORIES = [
    { id: 'Súper', esencial: 'super' },
    { id: 'Gasolina', esencial: 'gasolina' },
    { id: 'Comida fuera', tope: 'fuera' },
    { id: 'Café' },
    { id: 'Farmacia' },
    { id: 'Para ti', tope: 'parati' },
    { id: 'Otro' }
  ];

  /* ------------------------------------------------------------------ */
  /* State                                                               */
  /* ------------------------------------------------------------------ */

  var params = new URLSearchParams(location.search);
  var state = {
    data: initialData(),
    ledger: 'personal',
    screen: 'hoy',
    deudaId: null,
    cierreStep: 1,
    compromisosView: 'fecha',
    movFilter: 'todo',
    demo: params.get('demo') || 'normal',
    sheet: null,
    draft: { monto: params.get('monto') || '', cat: 'Comida fuera', cuenta: 'norte', planeado: null, deuda: 'oro', usarApartado: true }
  };

  function applyDemo() {
    var data = state.data;
    if (state.demo === 'negativo') {
      data.cuentas[0].saldo = 2200;
    }
    if (state.demo === 'cobro') {
      data.today = d(2026, 12, 17);
      data.payday = d(2026, 12, 17);
    }
  }

  /* ------------------------------------------------------------------ */
  /* Money engine: every peso has one job                                */
  /* ------------------------------------------------------------------ */

  function libre() {
    var data = state.data;
    var vivir = data.cuentas.filter(function (c) { return c.paraVivir; });
    var enCuentas = sum(vivir, 'saldo');
    // RN-09: payments due on payday still belong to the cycle that ends.
    var pendientes = data.compromisos.filter(function (c) { return !c.porNomina && !c.pagado && c.fecha <= data.payday; });
    var pagos = pendientes.filter(function (c) { return c.deuda !== 'oro'; });
    var porPagar = sum(pagos, 'monto');
    // RN-02 / D-19: card reserve = max(statement payment due, envelope before the cut) + envelope after the cut.
    // In this prototype every card purchase happens after the last cut, so the pre-cut part is zero.
    var pagoEstado = sum(pendientes.filter(function (c) { return c.deuda === 'oro'; }), 'monto');
    var comprasNuevas = apartado('tarjeta-oro').monto;
    var tarjeta = Math.max(pagoEstado, 0) + comprasNuevas;
    var esencial = sum(data.esencial, 'monto');
    var apartados = data.apartados.filter(function (a) { return a.id !== 'tarjeta-oro'; });
    var apartado_ = sum(apartados, 'monto');
    return {
      vivir: vivir,
      pagos: pagos,
      enCuentas: enCuentas,
      porPagar: porPagar,
      pagoEstado: pagoEstado,
      comprasNuevas: comprasNuevas,
      tarjeta: tarjeta,
      esencial: esencial,
      apartados: apartados,
      apartado: apartado_,
      total: enCuentas - porPagar - tarjeta - esencial - apartado_
    };
  }

  function category(id) {
    return CATEGORIES.filter(function (c) { return c.id === id; })[0] || { id: id };
  }

  function tope(id) {
    return state.data.topes.filter(function (t) { return t.id === id; })[0];
  }

  function account(id) {
    return state.data.cuentas.filter(function (c) { return c.id === id; })[0];
  }

  function debt(id) {
    return state.data.deudas.filter(function (x) { return x.id === id; })[0];
  }

  function apartado(id) {
    var list = state.data.apartados;
    var found = list.filter(function (a) { return a.id === id; })[0];
    if (!found) {
      found = { id: id, nombre: id === 'tarjeta-oro' ? 'Pago de Tarjeta Oro' : id, monto: 0 };
      list.push(found);
    }
    return found;
  }

  /* A purchase reduces "libre" once. Planned essentials were already reserved, and card purchases move money into the card payment so the bill never surprises. */
  function registerExpense(monto, catId, cuentaId, planeado) {
    var data = state.data;
    var cat = category(catId);
    var cuenta = account(cuentaId);
    if (cat.esencial) {
      var item = data.esencial.filter(function (e) { return e.id === cat.esencial; })[0];
      item.monto -= Math.min(item.monto, monto);
    }
    if (cuenta.tipo === 'credito') {
      // The whole purchase moves into the card payment envelope, so paying the card never counts twice.
      debt('oro').saldo += monto;
      apartado('tarjeta-oro').monto += monto;
    } else {
      cuenta.saldo -= monto;
    }
    if (cat.tope) {
      tope(cat.tope).gastado += monto;
    }
    data.movimientos.unshift({ fecha: data.today, nombre: catId, cat: catId, cuenta: cuenta.nombre, monto: monto, planeado: planeado });
  }

  function payDebt(deudaId, monto, usarApartado) {
    var data = state.data;
    var deuda = debt(deudaId);
    var pendiente = data.compromisos.filter(function (c) { return c.deuda === deudaId && !c.pagado && c.fecha < data.payday; })[0];
    var cubre = 0;
    if (pendiente) {
      cubre = Math.min(monto, pendiente.monto);
      pendiente.monto -= cubre;
      if (pendiente.monto === 0) { pendiente.pagado = true; }
    }
    var resto = monto - cubre;
    if (deudaId === 'oro' && resto > 0) {
      var tarjeta = apartado('tarjeta-oro');
      var deTarjeta = Math.min(resto, tarjeta.monto);
      tarjeta.monto -= deTarjeta;
      resto -= deTarjeta;
    }
    var reserva = apartado('deuda');
    if (usarApartado && resto > 0) {
      reserva.monto -= Math.min(resto, reserva.monto);
    }
    account('norte').saldo -= monto;
    deuda.saldo = Math.max(0, deuda.saldo - monto);
    data.movimientos.unshift({ fecha: data.today, nombre: 'Abono a ' + deuda.nombre, cat: 'Abono', cuenta: 'Banco Norte', monto: monto, tipo: 'abono' });
  }

  /* ------------------------------------------------------------------ */
  /* Screens                                                             */
  /* ------------------------------------------------------------------ */

  function exampleTag() {
    return '<span class="example-pill" title="Prototipo: todas las cifras son inventadas">Datos de ejemplo</span>';
  }

  function ledgerName() {
    return state.ledger === 'personal' ? 'Personal' : 'Mi negocio';
  }

  function topbar() {
    var middle = state.demo === 'offline'
      ? '<span class="offline-pill">' + icon('wifiOff', 'icon-sm') + 'Sin conexión</span>'
      : exampleTag();
    return '<header class="topbar">' +
      '<button class="ledger-switch" type="button" data-action="toggle-ledger" aria-label="Cambiar de libro. Ahora: ' + ledgerName() + '">' +
      ledgerName() + icon('chevronDown', 'icon-sm') + '</button>' +
      middle +
      '<button class="icon-button" type="button" data-action="open-sheet" data-sheet="ajustes" aria-label="Ajustes y estados de demostración">' + icon('settings') + '</button>' +
      '</header>';
  }

  function screenHoy() {
    if (state.ledger === 'potencia') { return screenPotencia(); }
    var data = state.data;
    var l = libre();
    var head = '<p class="eyebrow-line">' + capitalize(longDate(data.today)) + ' · semana ' + data.week + '</p>';

    var hero;
    if (state.demo === 'cargando') {
      hero = '<section class="hero" aria-busy="true" aria-label="Cargando">' +
        '<div class="skeleton" style="width:110px;height:22px"></div>' +
        '<div class="skeleton" style="width:220px;height:56px;margin:10px 0"></div>' +
        '<div class="skeleton" style="width:200px;height:22px"></div></section>';
    } else if (state.demo === 'cobro') {
      hero = '<section class="hero">' +
        '<p class="hero-line">Hoy cobras</p>' +
        '<p class="hero-amount is-neutral num">' + money(data.payAmount) + '</p>' +
        '<p class="hero-line">Dale destino a cada peso antes de gastarlo.</p>' +
        '<div class="actions" style="margin-top:20px"><button class="btn btn-primary" type="button" data-action="start-cierre">Hacer el cierre del jueves</button></div>' +
        '</section>';
    } else if (l.total < 0) {
      hero = '<section class="hero">' +
        '<p class="hero-line">Te faltan</p>' +
        '<button class="hero-amount is-short num" type="button" data-action="open-sheet" data-sheet="desglose" aria-label="Te faltan ' + money(-l.total) + ' para llegar al ' + dayName(data.payday) + '. Ver cómo salió">' + money(-l.total) + '</button>' +
        '<p class="hero-line">para llegar al <strong>' + dayName(data.payday) + '</strong></p>' +
        '<p class="hero-note"><strong>Jugada sugerida:</strong> usa ' + money(-l.total) + ' de tu apartado para deuda. El abono extra puede esperar una semana; un pago atrasado no.</p>' +
        '</section>';
    } else {
      hero = '<section class="hero">' +
        '<p class="hero-line">Te quedan</p>' +
        '<button class="hero-amount num" type="button" data-action="open-sheet" data-sheet="desglose" aria-label="' + money(l.total) + ' libres hasta el ' + dayName(data.payday) + '. Ver cómo salió">' + money(l.total) + '</button>' +
        '<p class="hero-line">libres hasta el <strong>' + dayName(data.payday) + '</strong></p>' +
        '<button class="hero-link" type="button" data-action="open-sheet" data-sheet="desglose">Cómo salió' + icon('chevronRight', 'icon-sm') + '</button>' +
        '</section>';
    }

    var actions = state.demo === 'cobro' ? '' :
      '<div class="actions">' +
      '<button class="btn btn-primary" type="button" data-action="open-sheet" data-sheet="alcanza">¿Me alcanza?</button>' +
      '<button class="btn btn-secondary" type="button" data-action="open-sheet" data-sheet="abonar">Abonar a deuda</button>' +
      '</div>';

    var antes = data.compromisos.filter(function (c) { return !c.pagado && c.fecha <= data.payday; });
    var porPagar = sum(antes.filter(function (c) { return !c.porNomina; }), 'monto');
    var agenda = '<section class="section" aria-labelledby="antes-title">' +
      '<div class="section-head"><h2 class="section-title" id="antes-title">Hasta el jueves</h2>' +
      '<span class="section-aside is-comprometido num">' + money(porPagar) + ' por pagar</span></div>' +
      '<ul class="rows">' + antes.map(commitmentRow).join('') + '</ul></section>';

    var n = data.nivel;
    var pct = Math.round((n.actual / n.meta) * 100);
    var nivel = '<section class="section" aria-labelledby="nivel-title">' +
      '<div class="panel">' +
      '<p class="panel-kicker">Nivel ' + n.n + ' de ' + n.total + '</p>' +
      '<h2 class="panel-title" id="nivel-title">' + n.nombre + '</h2>' +
      '<div class="meter" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct + '" aria-label="Avance del nivel"><span style="width:' + pct + '%"></span></div>' +
      '<p class="panel-text"><strong class="num">' + money(n.actual) + '</strong> de ' + money(n.meta) + '. Te faltan <strong class="num">' + money(n.meta - n.actual) + '</strong> para pasar a Deuda cara a cero.</p>' +
      '<button class="hero-link" type="button" data-action="go" data-screen="plan">Ver tu plan' + icon('chevronRight', 'icon-sm') + '</button>' +
      '</div></section>';

    var semana = '<section class="section" aria-labelledby="semana-title">' +
      '<div class="section-head"><h2 class="section-title" id="semana-title">Esta semana</h2></div>' +
      data.topes.map(function (t) {
        var restante = t.limite - t.gastado;
        var p = Math.min(100, Math.round((t.gastado / t.limite) * 100));
        var over = restante < 0;
        return '<div class="budget"><div class="budget-line"><span class="label">' + t.nombre + '</span>' +
          '<span class="value">' + (over ? '<strong class="is-faltante num">Te pasaste ' + money(-restante) + '</strong>' : 'Te quedan <strong class="num">' + money(restante) + '</strong> de ' + money(t.limite)) + '</span></div>' +
          '<div class="meter' + (over ? ' is-faltante' : '') + '"><span style="width:' + p + '%"></span></div></div>';
      }).join('') +
      data.apartados.filter(function (a) { return a.monto > 0; }).map(function (a) {
        return '<div class="budget"><div class="budget-line"><span class="label">' + a.nombre + '</span>' +
          '<span class="value"><strong class="is-comprometido num">' + money(a.monto) + '</strong> apartados</span></div></div>';
      }).join('') +
      '</section>';

    return head + hero + actions + agenda + nivel + semana;
  }

  function commitmentRow(c) {
    var amountClass = c.porNomina ? 'is-muted' : (c.fecha < state.data.today ? 'is-faltante' : 'is-comprometido');
    var sub = c.porNomina ? 'Por nómina: ya viene descontado de tu cobro' : c.detalle;
    var target = c.deuda ? ' data-action="go" data-screen="deuda" data-deuda="' + c.deuda + '"' : '';
    var otherMonth = c.fecha.getMonth() !== state.data.today.getMonth();
    var top = otherMonth ? MONTHS[c.fecha.getMonth()].slice(0, 3) : DOW_SHORT[c.fecha.getDay()];
    return '<li><button class="row" type="button"' + target + '>' +
      '<span class="row-date"><span class="dow">' + top + '</span><span class="day num">' + c.fecha.getDate() + '</span></span>' +
      '<span class="row-main"><span class="row-title">' + c.nombre + '</span><span class="row-sub">' + sub + '</span></span>' +
      '<span class="row-amount num ' + amountClass + '">' + money(c.monto) + '</span>' +
      '</button></li>';
  }

  function screenPotencia() {
    var p = state.data.negocio;
    return '<p class="eyebrow-line">' + capitalize(longDate(state.data.today)) + ' · libro del negocio</p>' +
      '<section class="hero">' +
      '<p class="hero-line">Mi negocio tiene</p>' +
      '<p class="hero-amount is-neutral num">' + money(p.caja) + '</p>' +
      '<p class="hero-line">en caja. <strong class="num is-comprometido">' + money(p.iva + p.isr) + '</strong> son impuestos apartados.</p>' +
      '<p class="screen-lead">Te puedes retirar <strong class="num is-libre">' + money(p.retiro) + '</strong> este mes sin tocar la operación.</p>' +
      '</section>' +
      '<div class="actions">' +
      '<button class="btn btn-primary" type="button" data-action="toast" data-msg="En la app real: cliente, subtotal, IVA, retenciones y cuenta del negocio.">Registrar cobro</button>' +
      '<button class="btn btn-secondary" type="button" data-action="toast" data-msg="Retiro de dueño: sale del negocio y entra a Personal sin tocar la utilidad.">Retirarme ' + money(p.retiro) + '</button>' +
      '</div>' +
      '<section class="section" aria-labelledby="mes-title"><div class="section-head"><h2 class="section-title" id="mes-title">Diciembre</h2></div>' +
      '<dl class="figures">' +
      figure('Cobrado sin IVA (' + p.clientes + ' clientes)', money(p.cobrado)) +
      figure('IVA cobrado (es del SAT)', money(p.iva), 'is-comprometido') +
      figure('Gastos (servidor, APIs, dominio)', '−' + money(p.gastos)) +
      figure('Utilidad sin IVA', money(p.cobrado - p.gastos)) +
      '</dl></section>' +
      '<section class="section" aria-labelledby="reparto-title"><div class="section-head"><h2 class="section-title" id="reparto-title">Cada cobro se reparte</h2></div>' +
      '<p class="screen-lead">Primero se apartan los impuestos (IVA e ISR). Lo cobrado sin IVA se reparte así:</p>' +
      '<dl class="figures">' + figure('Tu retiro', '30 %') + figure('Utilidad del negocio', '10 %') + figure('Operación', '60 %') + '</dl>' +
      '</section>';
  }

  function figure(label, value, cls) {
    return '<div class="figure"><dt>' + label + '</dt><dd class="num ' + (cls || '') + '">' + value + '</dd></div>';
  }

  function screenMovimientos() {
    var data = state.data;
    var gastos = data.movimientos.filter(function (m) { return !m.tipo; });
    var sinPlan = gastos.filter(function (m) { return !m.planeado; });
    var list = state.movFilter === 'sin-plan' ? sinPlan : data.movimientos;
    var groups = {};
    var order = [];
    list.forEach(function (m) {
      var key = m.fecha.toDateString();
      if (!groups[key]) { groups[key] = []; order.push(key); }
      groups[key].push(m);
    });
    return '<div class="screen-head"><h1 class="screen-title">Movimientos</h1>' +
      '<p class="screen-lead">Esta semana gastaste <strong class="num">' + money(sum(gastos, 'monto')) + '</strong>; <strong class="num">' + money(sum(sinPlan, 'monto')) + '</strong> sin planear.</p></div>' +
      '<div class="segmented" role="group" aria-label="Filtro">' +
      '<button type="button" data-action="mov-filter" data-filter="todo" aria-pressed="' + (state.movFilter === 'todo') + '">Todo</button>' +
      '<button type="button" data-action="mov-filter" data-filter="sin-plan" aria-pressed="' + (state.movFilter === 'sin-plan') + '">Sin planear</button>' +
      '</div>' +
      order.map(function (key) {
        var items = groups[key];
        return '<section class="section" style="margin-top:24px"><h2 class="eyebrow-line" style="margin-bottom:4px">' + capitalize(longDate(items[0].fecha)) + '</h2><ul class="rows">' +
          items.map(function (m) {
            var sign = m.tipo === 'ingreso' ? '+' : (m.tipo === 'abono' ? '' : '−');
            var cls = m.tipo === 'ingreso' ? 'is-libre' : '';
            var sub = m.cuenta + (m.tipo === 'abono' ? ' · baja tu deuda, no es gasto' : (m.tipo ? '' : (m.planeado ? '' : ' · sin planear')));
            return '<li><div class="row"><span class="row-main"><span class="row-title">' + esc(m.nombre) + '</span><span class="row-sub">' + sub + '</span></span>' +
              '<span class="row-amount num ' + cls + '">' + sign + money(m.monto) + '</span></div></li>';
          }).join('') + '</ul></section>';
      }).join('');
  }

  function screenCompromisos() {
    var data = state.data;
    var total = sum(data.deudas, 'saldo');
    var l = libre();
    var body;
    if (state.compromisosView === 'fecha') {
      var antes = data.compromisos.filter(function (c) { return !c.pagado && c.fecha <= data.payday; });
      var semana = data.compromisos.filter(function (c) { return !c.pagado && c.fecha > data.payday && c.fecha <= d(2026, 12, 24); });
      var despues = data.compromisos.filter(function (c) { return !c.pagado && c.fecha > d(2026, 12, 24); });
      body = group('Hasta el jueves 17', antes) + group('Del 18 al 24 de diciembre', semana) + group('Más adelante', despues);
    } else {
      body = '<ul class="rows" style="margin-top:16px">' + data.deudas.map(function (x) {
        var p = Math.round(((x.original - x.saldo) / x.original) * 100);
        var tag = x.cara ? ' <span class="tag tag-faltante">cara</span>' : (x.porNomina ? ' <span class="tag">por nómina</span>' : '');
        return '<li><button class="row" type="button" data-action="go" data-screen="deuda" data-deuda="' + x.id + '" style="display:block">' +
          '<span style="display:flex;justify-content:space-between;gap:12px"><span class="row-title">' + x.nombre + tag + '</span><span class="row-amount num">' + money(x.saldo) + '</span></span>' +
          '<span class="row-sub" style="margin:4px 0 8px">' + x.cat + ' · llevas ' + p + ' % pagado</span>' +
          '<span class="meter" style="display:block"><span style="width:' + p + '%"></span></span>' +
          '</button></li>';
      }).join('') + '</ul>';
    }
    return '<div class="screen-head"><h1 class="screen-title">Compromisos</h1>' +
      '<p class="screen-lead">Debes <strong class="num">' + money(total) + '</strong> en ' + data.deudas.length + ' deudas. Hasta el jueves pagas <strong class="num is-comprometido">' + money(l.porPagar + l.pagoEstado) + '</strong>.</p></div>' +
      '<div class="segmented" role="group" aria-label="Vista">' +
      '<button type="button" data-action="comp-view" data-view="fecha" aria-pressed="' + (state.compromisosView === 'fecha') + '">Por fecha</button>' +
      '<button type="button" data-action="comp-view" data-view="deuda" aria-pressed="' + (state.compromisosView === 'deuda') + '">Por deuda</button>' +
      '</div>' + body;

    function group(title, items) {
      if (!items.length) { return ''; }
      var t = sum(items.filter(function (c) { return !c.porNomina; }), 'monto');
      return '<section class="section" style="margin-top:24px"><div class="section-head"><h2 class="section-title" style="font-size:1.0625rem">' + title + '</h2>' +
        '<span class="section-aside num is-comprometido">' + money(t) + '</span></div><ul class="rows">' + items.map(commitmentRow).join('') + '</ul></section>';
    }
  }

  function screenDeuda() {
    var x = debt(state.deudaId) || debt('oro');
    var p = Math.round(((x.original - x.saldo) / x.original) * 100);
    var back = '<button class="btn-plain" type="button" data-action="go" data-screen="compromisos" style="display:inline-flex;align-items:center;margin-left:-8px">' + icon('chevronLeft', 'icon-sm') + 'Compromisos</button>';
    var head = '<div class="screen-head">' + back + '<p class="eyebrow-line">' + x.tipo + ' · ' + x.cat + '</p><h1 class="screen-title">' + x.nombre + '</h1>' +
      '<p class="screen-lead">Debes <strong class="num">' + money(x.saldo) + '</strong>. Llevas ' + p + ' % pagado.</p></div>' +
      '<div class="meter"><span style="width:' + p + '%"></span></div>';
    var detail;
    if (x.id === 'oro') {
      detail = '<section class="section"><ul class="statement">' +
        '<li><span>Corte</span><span>' + x.corte + '</span></li>' +
        '<li><span>Fecha límite</span><span class="is-comprometido">' + longDate(x.limite) + '</span></li>' +
        '<li><span>Saldo al corte</span><span class="num">' + money(x.saldoCorte) + '</span></li>' +
        '<li><span>Pago para no generar intereses</span><span class="num">' + money(x.sinIntereses) + '</span></li>' +
        '<li><span>Pago mínimo</span><span class="num">' + money(x.minimo) + '</span></li>' +
        '<li><span>Tu plan para esta fecha</span><span class="num is-comprometido">' + money(x.plan) + '</span></li>' +
        '</ul>' +
        '<p class="hero-note" style="background:var(--comprometido-soft)">Si pagas ' + money(x.plan) + ', pagarás cerca de <strong class="num">' + money(x.interesEstimado) + '</strong> de intereses este mes. Pagar ' + money(x.sinIntereses) + ' te ahorra ese costo.</p></section>' +
        '<section class="section"><div class="section-head"><h2 class="section-title">Meses sin intereses</h2></div><ul class="rows">' +
        x.msi.map(function (m) {
          return '<li><div class="row"><span class="row-main"><span class="row-title">' + m.que + '</span><span class="row-sub">' + m.pagadas + ' de ' + m.total + ' · terminas en ' + m.termina + '</span></span><span class="row-amount num">' + money(m.mensualidad) + ' al mes</span></div></li>';
        }).join('') + '</ul></section>';
    } else {
      detail = '<section class="section"><ul class="statement">' +
        '<li><span>Pago</span><span class="num">' + money(x.cuota) + ' ' + x.frecuencia + '</span></li>' +
        '<li><span>Costo</span><span>' + x.cat + '</span></li>' +
        (x.porNomina ? '<li><span>Cómo se paga</span><span>Se descuenta de tu cobro</span></li>' : '') +
        '</ul>' +
        (x.porNomina ? '<p class="fine-print">Como se descuenta de tu nómina, no cuenta en "por pagar": tu cobro ya llega sin ese dinero. Cada jueves la app baja el saldo sola.</p>' : '<p class="fine-print">Es tu deuda más cara por tasa. En el nivel 3, cada peso extra va aquí primero.</p>') +
        '</section>';
    }
    var cta = x.porNomina ? '' : '<div class="section"><button class="btn btn-primary btn-block" type="button" data-action="open-sheet" data-sheet="abonar" data-deuda="' + x.id + '">Abonar a ' + x.nombre + '</button></div>';
    return head + detail + cta;
  }

  function screenPlan() {
    var data = state.data;
    var n = data.nivel;
    var diario = n.meta / 30;
    var dias = Math.floor(account('colchon').saldo / diario);
    return '<div class="screen-head"><h1 class="screen-title">Tu plan</h1>' +
      '<p class="screen-lead">Vas en el <strong>nivel ' + n.n + ': ' + n.nombre + '</strong>. Te faltan <strong class="num">' + money(n.meta - n.actual) + '</strong> para el nivel ' + (n.n + 1) + '.</p></div>' +
      '<ol class="levels">' + LEVELS.map(function (lv, i) {
        var idx = i + 1;
        var cls = idx < n.n ? 'is-done' : (idx === n.n ? 'is-current' : 'is-future');
        var mark = idx < n.n ? '✓' : idx;
        var extra = idx === n.n
          ? '<div class="meter" style="margin-top:12px"><span style="width:' + Math.round((n.actual / n.meta) * 100) + '%"></span></div>' +
            '<p class="panel-text"><strong class="num">' + money(n.actual) + '</strong> de ' + money(n.meta) + ' · lo mueve tu apartado semanal al colchón.</p>'
          : '';
        return '<li class="level ' + cls + '"><span class="level-index" aria-hidden="true">' + mark + '</span>' +
          '<div class="level-body"><p class="level-name">' + lv.name + (idx < n.n ? '<span class="visually-hidden"> (completado)</span>' : '') + (idx === n.n ? '<span class="visually-hidden"> (nivel actual)</span>' : '') + '</p>' +
          '<p class="level-exit">' + lv.exit + (lv.later ? ' <em>Se mide en la Fase 3.</em>' : '') + '</p>' + extra + '</div></li>';
      }).join('') + '</ol>' +
      '<section class="section" aria-labelledby="kpi-title"><div class="section-head"><h2 class="section-title" id="kpi-title">Tus indicadores</h2></div>' +
      '<dl class="figures">' +
      figure('Días de respaldo', dias + ' días') +
      figure('Intereses que pagas al mes', '≈ ' + money(530)) +
      figure('Gasto sin planear (semana pasada)', '30 %') +
      figure('Tasa de ahorro', '11 %') +
      '</dl>' +
      '<p class="fine-print">Días de respaldo = tu colchón entre tu gasto esencial diario real. No se mide contra una meta de ingreso.</p></section>' +
      '<div class="section"><button class="btn btn-secondary btn-block" type="button" data-action="start-cierre">Ver un cierre del jueves</button></div>';
  }

  // Closing of week 51 (Dec 10 to 16) on payday Thursday Dec 17. Figures match the Hoy screen of Dec 14.
  var CIERRE = {
    semana: 51,
    rango: '10 al 16 de diciembre',
    cobro: 7850,
    siguiente: 'jueves 24',
    sobrante: 505,
    cuentas: [
      { nombre: 'Banco Norte', app: 2175, banco: 2140 },
      { nombre: 'Efectivo', app: 480, banco: 480 },
      { nombre: 'Cuenta digital', app: 900, banco: 900 }
    ],
    obligado: [
      ['Pagos (luz y préstamo)', 720],
      ['Esencial de la semana (súper y gasolina)', 3000],
      ['Tarjeta Oro: su próximo pago vence el 15 de enero', 0]
    ],
    topes: [['Comida fuera', 800, 'tope de la semana'], ['Para ti', 400, 'tope de la semana']],
    reglas: [['Abono extra a deuda', 6000, 'apartado'], ['Colchón', 2500, 'a tu reserva'], ['Caridad', 500, 'apartado'], ['Imprevistos', 1000, 'se queda libre']]
  };

  function screenCierre() {
    var step = state.cierreStep;
    var c = CIERRE;
    var stepper = '<div class="stepper" aria-hidden="true">' + [1, 2, 3, 4].map(function (i) { return '<span class="' + (i <= step ? 'is-done' : '') + '"></span>'; }).join('') + '</div>';
    var head = '<div class="screen-head" style="padding-bottom:0">' +
      '<div class="cierre-top"><button class="btn-plain" type="button" data-action="go" data-screen="hoy" style="display:inline-flex;align-items:center;margin-left:-8px">' + icon('x', 'icon-sm') + 'Salir</button>' + exampleTag() + '</div>' +
      '<p class="eyebrow-line">Cierre de la semana ' + c.semana + ' · paso ' + step + ' de 4</p>';

    if (step === 1) {
      return head + '<h1 class="screen-title">Concilia tus saldos</h1></div>' + stepper +
        '<p class="screen-lead" style="margin-top:0">Antes de repartir, confirma que la app dice lo mismo que tus bancos.</p>' +
        '<ul class="statement" style="margin-top:12px">' + c.cuentas.map(function (a) {
          var diff = a.banco - a.app;
          return '<li><span>' + a.nombre + '<span class="detail">La app dice ' + money(a.app) + ' · tu banco dice ' + money(a.banco) + '</span></span>' +
            (diff === 0 ? '<span class="num is-muted">Coincide</span>' : '<span class="num is-faltante">' + (diff < 0 ? '−' : '+') + money(Math.abs(diff)) + '</span>') + '</li>';
        }).join('') + '</ul>' +
        '<p class="hero-note" style="background:var(--comprometido-soft)">Banco Norte tiene <strong class="num">' + money(35) + '</strong> menos. ¿Una comisión que no registraste? Se anota como ajuste con su motivo.</p>' +
        nextButton('Registrar el ajuste y seguir');
    }

    if (step === 2) {
      var obligado = sum(c.obligado.map(function (o) { return o[1]; }));
      var resto = c.cobro - obligado;
      var topes = sum(c.topes.map(function (t) { return t[1]; }));
      var base = resto - topes;
      var asignado = 0;
      var filas = c.reglas.map(function (r, i) {
        var monto = i === c.reglas.length - 1 ? base - asignado : Math.round(base * r[1] / 10000 * 100) / 100;
        asignado += monto;
        return { nombre: r[0], pct: r[1] / 100, destino: r[2], monto: monto };
      });
      var libreNuevo = c.sobrante + topes + filas[filas.length - 1].monto;
      return head + '<h1 class="screen-title">Cobraste ' + money(c.cobro) + '. Dale destino.</h1></div>' + stepper +
        '<section class="section" style="margin-top:4px"><div class="section-head"><h2 class="section-title" style="font-size:1.0625rem">1. Lo obligado hasta el ' + c.siguiente + '</h2><span class="section-aside num is-comprometido">' + money(obligado) + '</span></div>' +
        c.obligado.map(function (o) { return '<div class="allocation"><span>' + o[0] + '</span><span class="num">' + money(o[1]) + '</span></div>'; }).join('') + '</section>' +
        '<section class="section" style="margin-top:20px"><div class="section-head"><h2 class="section-title" style="font-size:1.0625rem">2. Lo demás, con tus reglas</h2><span class="section-aside num">' + money(resto) + '</span></div>' +
        c.topes.map(function (t) { return '<div class="allocation"><span>' + t[0] + '<span class="pct">' + t[2] + '</span></span><span class="num">' + money(t[1]) + '</span></div>'; }).join('') +
        filas.map(function (f) { return '<div class="allocation"><span>' + f.nombre + '<span class="pct">' + f.pct + ' % · ' + f.destino + '</span></span><span class="num">' + money(f.monto) + '</span></div>'; }).join('') +
        '<div class="allocation" style="border-bottom:0"><span style="font-weight:700">Sin destino</span><span class="num is-libre" style="font-weight:700">$0</span></div></section>' +
        '<p class="fine-print">Libre hasta el ' + c.siguiente + ': <strong class="num is-libre">' + money(libreNuevo) + '</strong> (los ' + money(c.sobrante) + ' que te sobraron, tus topes y tus imprevistos).</p>' +
        nextButton('Confirmar reparto');
    }

    if (step === 3) {
      return head + '<h1 class="screen-title">Tu semana del ' + c.rango + '</h1></div>' + stepper +
        '<dl class="figures">' +
        figure('Sin planear', money(1450)) +
        figure('Abonaste a deuda', money(2550)) +
        figure('Te sobró', money(c.sobrante), 'is-libre') +
        '</dl>' +
        '<section class="section"><div class="section-head"><h2 class="section-title">Dónde dolió</h2><span class="section-aside is-muted">' + Math.round(1050 / 1450 * 100) + ' % en un solo rubro</span></div>' +
        '<ul class="rows pareto">' +
        paretoRow('Comida fuera improvisada', 1050, 1450, '3 pedidos, los 3 después de las 8 de la noche al salir tarde') +
        paretoRow('Café y antojos', 250, 1450, '5 compras chicas') +
        paretoRow('Ropa', 150, 1450, '1 compra') +
        '</ul></section>' +
        '<section class="section"><div class="section-head"><h2 class="section-title">Tres preguntas</h2><span class="section-aside is-muted">ya las contesté</span></div>' +
        checkRow(true, '¿Pagaste todo lo que vencía?', 'Sí: tarjeta, internet y préstamo antes de su fecha.') +
        checkRow(false, '¿Respetaste tus topes?', 'No: comida fuera se pasó ' + money(250) + '.') +
        checkRow(true, '¿Cero deuda cara nueva?', 'Sí: la ropa fue con débito.') +
        '</section>' + nextButton('Seguir');
    }

    return head + '<h1 class="screen-title">¿Qué ajustas esta semana?</h1></div>' + stepper +
      '<p class="screen-lead" style="margin-top:0">Una sola acción concreta. La revisamos el próximo jueves.</p>' +
      '<div class="section" style="margin-top:16px"><label class="visually-hidden" for="ajuste">Tu ajuste</label>' +
      '<input class="text-input" id="ajuste" type="text" value="Dejar lista la cena del miércoles" autocomplete="off">' +
      '<div class="chips" style="margin-top:12px"><button class="chip" type="button" aria-pressed="false">Bajar el tope de comida fuera a $600</button><button class="chip" type="button" aria-pressed="false">Llevar comida al trabajo 2 días</button></div></div>' +
      '<div class="panel section"><p class="panel-kicker">Nivel 2 · Colchón inicial</p><p class="panel-title" style="margin-bottom:12px">Subiste de 79 % a 85 %</p><div class="meter"><span style="width:85%"></span></div>' +
      '<p class="panel-text">El colchón recibió <strong class="num">' + money(732.5) + '</strong> de este reparto.</p></div>' +
      '<div class="section"><button class="btn btn-primary btn-block" type="button" data-action="finish-cierre">Cerrar la semana ' + c.semana + '</button></div>';

    function nextButton(label) {
      return '<div class="section"><button class="btn btn-primary btn-block" type="button" data-action="cierre-next">' + label + '</button></div>';
    }
    function paretoRow(label, value, total, detail) {
      var p = Math.round((value / total) * 100);
      return '<li><span><span class="row-title">' + label + '</span><span class="row-sub">' + detail + '</span></span><span class="num" style="font-weight:600">' + money(value) + '</span>' +
        '<span class="meter"><span style="width:' + p + '%"></span></span></li>';
    }
    function checkRow(ok, q, a) {
      return '<div class="check"><span class="check-mark ' + (ok ? 'is-yes' : 'is-no') + '" aria-hidden="true">' + (ok ? 'Sí' : 'No') + '</span><span><strong style="display:block;font-weight:600">' + q + '</strong><span class="row-sub">' + a + '</span></span></div>';
    }
  }

  function screenFoto() {
    return '<section class="onboarding">' + exampleTag() +
      '<p class="eyebrow-line" style="margin-top:16px">Bienvenido a Solvencia</p>' +
      '<h1 class="screen-title">Empecemos por la foto de hoy</h1>' +
      '<p class="screen-lead">Con saldos de hoy, no de memoria. Ten abiertas las apps de tus bancos; toma unos 15 minutos.</p>' +
      '<ol class="onboarding-steps">' +
      '<li><span><strong>Tu cobro</strong><span>Cuánto te cae cada jueves y qué te descuentan.</span></span></li>' +
      '<li><span><strong>Tus cuentas</strong><span>Cuáles son para vivir y cuáles son reserva o inversión.</span></span></li>' +
      '<li><span><strong>Tus deudas</strong><span>Saldo, pago, fecha y si se descuenta por nómina.</span></span></li>' +
      '<li><span><strong>Lo que vence antes del jueves</strong><span>Pagos y servicios de esta semana.</span></span></li>' +
      '<li><span><strong>Tu gasto esencial</strong><span>Súper, gasolina y lo indispensable de una semana normal.</span></span></li>' +
      '</ol>' +
      '<button class="btn btn-primary btn-block" type="button" data-action="demo" data-demo="normal">Empezar</button>' +
      '<button class="btn btn-plain btn-block" type="button" data-action="demo" data-demo="normal" style="margin-top:8px">Ver con datos de ejemplo</button>' +
      '</section>';
  }

  /* ------------------------------------------------------------------ */
  /* Sheets                                                              */
  /* ------------------------------------------------------------------ */

  function sheetDesglose() {
    var l = libre();
    var data = state.data;
    var fuera = data.cuentas.filter(function (c) { return !c.paraVivir && c.tipo !== 'credito'; });
    var tarjetaDetalle = 'Pago del estado ' + money(l.pagoEstado) + (l.comprasNuevas > 0 ? ' + compras nuevas ' + money(l.comprasNuevas) : ' · sin compras nuevas');
    return sheetHead('Cómo salió') +
      '<ul class="statement">' +
      '<li><span>En cuentas para vivir<span class="detail">' + l.vivir.map(function (c) { return c.nombre + ' ' + money(c.saldo); }).join(' · ') + '</span></span><span class="num">' + money(l.enCuentas) + '</span></li>' +
      '<li><span>Pagos hasta el jueves<span class="detail">' + l.pagos.map(function (c) { return c.nombre + ' ' + money(c.monto); }).join(' · ') + '</span></span><span class="num is-comprometido">−' + money(l.porPagar) + '</span></li>' +
      '<li><span>Tarjeta Oro<span class="detail">' + tarjetaDetalle + '</span></span><span class="num is-comprometido">−' + money(l.tarjeta) + '</span></li>' +
      '<li><span>Esencial que falta<span class="detail">' + data.esencial.map(function (e) { return e.nombre + ' ' + money(e.monto); }).join(' · ') + '</span></span><span class="num is-comprometido">−' + money(l.esencial) + '</span></li>' +
      '<li><span>Apartados<span class="detail">' + l.apartados.filter(function (a) { return a.monto > 0; }).map(function (a) { return a.nombre + ' ' + money(a.monto); }).join(' · ') + '</span></span><span class="num is-comprometido">−' + money(l.apartado) + '</span></li>' +
      '<li class="total"><span>Libre hasta el ' + dayName(data.payday) + '</span><span class="num ' + (l.total < 0 ? 'is-faltante' : 'is-libre') + '">' + money(l.total) + '</span></li>' +
      '</ul>' +
      '<p class="fine-print">No cuentan: ' + fuera.map(function (c) { return c.frase + ' (' + money(c.saldo) + ')'; }).join(' ni ') + ', porque no son para vivir. El crédito por nómina (' + money(520) + ') ya viene descontado de tu cobro. Una compra con tarjeta cuenta desde el día en que la haces, y su pago no se cuenta otra vez.</p>';
  }

  function sheetRegistrar() {
    var dr = state.draft;
    var monto = parseFloat(dr.monto) || 0;
    var planeado = dr.planeado === null ? defaultPlaneado(dr.cat, monto) : dr.planeado;
    return sheetHead('Registrar gasto') +
      '<div class="stack">' +
      amountField('monto-registrar', dr.monto) +
      '<div class="chips" role="group" aria-label="Categoría">' + CATEGORIES.map(function (c) {
        return '<button class="chip" type="button" data-action="pick-cat" data-cat="' + c.id + '" aria-pressed="' + (dr.cat === c.id) + '">' + c.id + '</button>';
      }).join('') + '</div>' +
      '<div><div class="field"><label for="cuenta">Desde</label><select id="cuenta" data-bind="cuenta">' +
      state.data.cuentas.filter(function (c) { return c.paraVivir || c.tipo === 'credito'; }).map(function (c) {
        return '<option value="' + c.id + '"' + (dr.cuenta === c.id ? ' selected' : '') + '>' + c.nombre + (c.tipo === 'credito' ? ' (crédito)' : '') + '</option>';
      }).join('') + '</select></div></div>' +
      '<div class="segmented" role="group" aria-label="¿Lo tenías planeado?">' +
      '<button type="button" data-action="set-planeado" data-value="1" aria-pressed="' + planeado + '">Planeado</button>' +
      '<button type="button" data-action="set-planeado" data-value="0" aria-pressed="' + !planeado + '">Improvisado</button>' +
      '</div>' +
      '<button class="btn btn-primary btn-block" type="button" data-action="save-gasto"' + (monto > 0 ? '' : ' disabled') + '>' + (monto > 0 ? 'Registrar ' + money(monto) : 'Registrar') + '</button>' +
      '</div>';
  }

  function sheetAlcanza() {
    var dr = state.draft;
    var monto = parseFloat(dr.monto) || 0;
    var l = libre();
    var restante = l.total - monto;
    var cat = category(dr.cat);
    var t = cat.tope ? tope(cat.tope) : null;
    var verdict;
    if (!monto) {
      verdict = '<div class="verdict"><p>Escribe cuánto cuesta y te digo cómo quedas.</p><span class="verdict-amount num">' + money(l.total) + '</span><p>libres hoy hasta el ' + dayName(state.data.payday) + '</p></div>';
    } else if (restante >= 0) {
      var topeLine = '';
      if (t) {
        var queda = t.limite - t.gastado - monto;
        topeLine = queda >= 0
          ? '<p class="verdict-sub">y <strong class="num">' + money(queda) + '</strong> para ' + t.nombre.toLowerCase() + ' esta semana</p>'
          : '<p class="verdict-sub">pero tu tope de ' + t.nombre.toLowerCase() + ' se pasaría <strong class="num is-faltante">' + money(-queda) + '</strong></p>';
      }
      verdict = '<div class="verdict" aria-live="polite"><p>Te quedarían</p><span class="verdict-amount num">' + money(restante) + '</span><p>libres hasta el ' + dayName(state.data.payday) + '</p>' + topeLine + '</div>';
    } else {
      verdict = '<div class="verdict is-short" aria-live="polite"><p>Te faltarían</p><span class="verdict-amount num">' + money(-restante) + '</span><p>para llegar al ' + dayName(state.data.payday) + '. Hoy no te alcanza sin tocar un pago o un apartado.</p></div>';
    }
    return sheetHead('¿Me alcanza?') +
      '<div class="stack">' +
      amountField('monto-alcanza', dr.monto) +
      '<div class="chips" role="group" aria-label="Para qué es">' + CATEGORIES.filter(function (c) { return c.id !== 'Súper' && c.id !== 'Gasolina'; }).map(function (c) {
        return '<button class="chip" type="button" data-action="pick-cat" data-cat="' + c.id + '" aria-pressed="' + (dr.cat === c.id) + '">' + c.id + '</button>';
      }).join('') + '</div>' +
      verdict +
      '<div class="choice-list">' +
      '<button class="btn btn-primary btn-block" type="button" data-action="buy"' + (monto > 0 && restante >= 0 ? '' : ' disabled') + '>Lo compro</button>' +
      '<button class="btn btn-secondary btn-block" type="button" data-action="think"' + (monto > 0 ? '' : ' disabled') + '>Lo pienso 24 horas</button>' +
      '<button class="btn btn-plain btn-block" type="button" data-action="set-aside"' + (monto > 0 && l.total > 0 ? '' : ' disabled') + '>Mejor lo aparto para mi deuda</button>' +
      '</div></div>';
  }

  function sheetAbonar() {
    var dr = state.draft;
    var options = state.data.deudas.filter(function (x) { return !x.porNomina; });
    var x = debt(dr.deuda) || options[0];
    var monto = parseFloat(dr.monto) || 0;
    var reserva = apartado('deuda').monto;
    return sheetHead('Abonar a deuda') +
      '<div class="stack">' +
      '<div class="segmented" role="group" aria-label="Deuda">' + options.map(function (o) {
        return '<button type="button" data-action="pick-deuda" data-deuda="' + o.id + '" aria-pressed="' + (x.id === o.id) + '">' + o.nombre + '</button>';
      }).join('') + '</div>' +
      amountField('monto-abonar', dr.monto) +
      '<ul class="statement">' +
      '<li><span>Debes hoy</span><span class="num">' + money(x.saldo) + '</span></li>' +
      '<li><span>Quedarías debiendo</span><span class="num is-libre">' + money(Math.max(0, x.saldo - monto)) + '</span></li>' +
      '</ul>' +
      '<div class="segmented" role="group" aria-label="De dónde sale">' +
      '<button type="button" data-action="set-apartado" data-value="1" aria-pressed="' + dr.usarApartado + '">De mi apartado (' + money(reserva) + ')</button>' +
      '<button type="button" data-action="set-apartado" data-value="0" aria-pressed="' + !dr.usarApartado + '">De mi libre</button>' +
      '</div>' +
      '<button class="btn btn-primary btn-block" type="button" data-action="save-abono"' + (monto > 0 ? '' : ' disabled') + '>' + (monto > 0 ? 'Abonar ' + money(monto) : 'Abonar') + '</button>' +
      '</div>';
  }

  function sheetAjustes() {
    var theme = document.documentElement.getAttribute('data-theme') || 'sistema';
    var demos = [['normal', 'Normal'], ['negativo', 'Libre negativo'], ['cobro', 'Hoy cobras'], ['offline', 'Sin conexión'], ['cargando', 'Cargando'], ['primer-uso', 'Primer uso']];
    return sheetHead('Ajustes') +
      '<div class="stack">' +
      '<div><p class="eyebrow-line" style="margin-bottom:8px">Tema</p><div class="segmented" role="group" aria-label="Tema">' +
      [['sistema', 'Sistema'], ['light', 'Claro'], ['dark', 'Oscuro']].map(function (t) {
        return '<button type="button" data-action="theme" data-theme="' + t[0] + '" aria-pressed="' + (theme === t[0]) + '">' + t[1] + '</button>';
      }).join('') + '</div></div>' +
      '<div><p class="eyebrow-line" style="margin-bottom:8px">Estados de demostración</p><div class="chips">' +
      demos.map(function (m) {
        return '<button class="chip" type="button" data-action="demo" data-demo="' + m[0] + '" aria-pressed="' + (state.demo === m[0]) + '">' + m[1] + '</button>';
      }).join('') + '</div></div>' +
      '<p class="fine-print">Prototipo de diseño con datos ficticios. Ningún dato real vive en este repositorio.</p>' +
      '</div>';
  }

  function sheetHead(title) {
    return '<div class="sheet-grabber" aria-hidden="true"></div><div class="sheet-head"><h2 class="sheet-title" id="sheet-title" tabindex="-1">' + title + '</h2>' +
      '<button class="icon-button" type="button" data-action="close-sheet" aria-label="Cerrar">' + icon('x') + '</button></div>';
  }

  function amountField(id, value) {
    return '<div class="amount-field"><span class="currency" aria-hidden="true">$</span>' +
      '<label class="visually-hidden" for="' + id + '">Monto en pesos</label>' +
      '<input id="' + id + '" data-bind="monto" inputmode="decimal" autocomplete="off" placeholder="0" value="' + esc(value) + '"></div>';
  }

  function defaultPlaneado(catId, monto) {
    var cat = category(catId);
    if (cat.esencial) { return true; }
    if (cat.tope) {
      var t = tope(cat.tope);
      return t.gastado + monto <= t.limite;
    }
    return false;
  }

  /* ------------------------------------------------------------------ */
  /* Rendering                                                           */
  /* ------------------------------------------------------------------ */

  var appEl = document.getElementById('app');
  var sheetEl = document.getElementById('sheet');
  var backdropEl = document.getElementById('backdrop');
  var toastEl = document.getElementById('toast');
  var lastFocus = null;

  function render() {
    var screen = state.demo === 'primer-uso' ? 'foto' : state.screen;
    var html;
    switch (screen) {
      case 'foto': html = screenFoto(); break;
      case 'movimientos': html = topbar() + screenMovimientos(); break;
      case 'compromisos': html = topbar() + screenCompromisos(); break;
      case 'deuda': html = topbar() + screenDeuda(); break;
      case 'plan': html = topbar() + screenPlan(); break;
      case 'cierre': html = screenCierre(); break;
      default: html = topbar() + screenHoy();
    }
    appEl.innerHTML = html;
    renderTabs(screen);
  }

  function renderTabs(screen) {
    var tabbar = document.getElementById('tabbar');
    var hidden = screen === 'foto' || screen === 'cierre';
    tabbar.hidden = hidden;
    var current = screen === 'deuda' ? 'compromisos' : screen;
    Array.prototype.forEach.call(tabbar.querySelectorAll('[data-screen]'), function (b) {
      if (b.getAttribute('data-screen') === current) { b.setAttribute('aria-current', 'page'); } else { b.removeAttribute('aria-current'); }
    });
  }

  function renderSheet() {
    var builders = { desglose: sheetDesglose, registrar: sheetRegistrar, alcanza: sheetAlcanza, abonar: sheetAbonar, ajustes: sheetAjustes };
    var tabbarEl = document.getElementById('tabbar');
    if (!state.sheet) {
      sheetEl.classList.remove('is-open');
      backdropEl.classList.remove('is-open');
      sheetEl.setAttribute('aria-hidden', 'true');
      appEl.inert = false;
      tabbarEl.inert = false;
      if (lastFocus && document.body.contains(lastFocus)) { lastFocus.focus(); }
      lastFocus = null;
      return;
    }
    appEl.inert = true;
    tabbarEl.inert = true;
    var active = document.activeElement;
    var activeId = active && active.id;
    var caret = active && typeof active.selectionStart === 'number' ? active.selectionStart : null;
    sheetEl.innerHTML = builders[state.sheet]();
    sheetEl.setAttribute('aria-hidden', 'false');
    sheetEl.classList.add('is-open');
    backdropEl.classList.add('is-open');
    if (activeId && document.getElementById(activeId)) {
      var el = document.getElementById(activeId);
      el.focus();
      if (caret !== null && el.setSelectionRange) { el.setSelectionRange(caret, caret); }
    }
  }

  function openSheet(name, opener) {
    lastFocus = opener || document.activeElement;
    state.sheet = name;
    renderSheet();
    var first = sheetEl.querySelector('input') || sheetEl.querySelector('#sheet-title');
    if (first) { first.focus({ preventScroll: true }); }
  }

  function closeSheet() {
    state.sheet = null;
    renderSheet();
  }

  var toastTimer = null;
  function toast(msg) {
    toastEl.textContent = msg;
    toastEl.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.classList.remove('is-visible'); }, 3600);
  }

  function capitalize(s) { return s.charAt(0).toUpperCase() + s.slice(1); }

  function freeLine() {
    var l = libre();
    return l.total >= 0
      ? 'Te quedan ' + money(l.total) + ' libres hasta el ' + dayName(state.data.payday) + '.'
      : 'Te faltan ' + money(-l.total) + ' para llegar al ' + dayName(state.data.payday) + '.';
  }

  function offlineSuffix() {
    return state.demo === 'offline' ? ' Se guardó en tu teléfono y se sube en cuanto haya red.' : '';
  }

  /* ------------------------------------------------------------------ */
  /* Events                                                              */
  /* ------------------------------------------------------------------ */

  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-action]');
    if (!el) { return; }
    var a = el.getAttribute('data-action');
    var dr = state.draft;
    switch (a) {
      case 'go':
        state.screen = el.getAttribute('data-screen');
        if (el.getAttribute('data-deuda')) { state.deudaId = el.getAttribute('data-deuda'); }
        closeSheet();
        render();
        window.scrollTo(0, 0);
        break;
      case 'open-sheet':
        if (el.getAttribute('data-deuda')) { dr.deuda = el.getAttribute('data-deuda'); }
        if (el.getAttribute('data-sheet') === 'abonar' && !dr.monto) { dr.monto = String(apartado('deuda').monto || ''); }
        openSheet(el.getAttribute('data-sheet'), el);
        break;
      case 'close-sheet':
        closeSheet();
        break;
      case 'toggle-ledger':
        state.ledger = state.ledger === 'personal' ? 'potencia' : 'personal';
        state.screen = 'hoy';
        render();
        toast(state.ledger === 'personal' ? 'Libro Personal' : 'Libro Mi negocio: su dinero nunca se suma a tu libre.');
        break;
      case 'pick-cat':
        dr.cat = el.getAttribute('data-cat');
        dr.planeado = null;
        renderSheet();
        break;
      case 'set-planeado':
        dr.planeado = el.getAttribute('data-value') === '1';
        renderSheet();
        break;
      case 'pick-deuda':
        dr.deuda = el.getAttribute('data-deuda');
        renderSheet();
        break;
      case 'set-apartado':
        dr.usarApartado = el.getAttribute('data-value') === '1';
        renderSheet();
        break;
      case 'save-gasto': {
        var monto = parseFloat(dr.monto) || 0;
        var planeado = dr.planeado === null ? defaultPlaneado(dr.cat, monto) : dr.planeado;
        registerExpense(monto, dr.cat, dr.cuenta, planeado);
        resetDraft();
        closeSheet();
        render();
        toast('Listo. ' + freeLine() + offlineSuffix());
        break;
      }
      case 'buy': {
        var m = parseFloat(dr.monto) || 0;
        registerExpense(m, dr.cat, 'norte', defaultPlaneado(dr.cat, m));
        resetDraft();
        closeSheet();
        render();
        toast('Registrado. ' + freeLine() + offlineSuffix());
        break;
      }
      case 'think': {
        state.data.pensando.push({ monto: parseFloat(dr.monto) || 0, cat: dr.cat });
        resetDraft();
        closeSheet();
        render();
        toast('Te lo recuerdo mañana a esta hora. Mientras, tu libre sigue igual.');
        break;
      }
      case 'set-aside': {
        var want = parseFloat(dr.monto) || 0;
        var free = libre().total;
        var moved = Math.min(want, free);
        apartado('deuda').monto += moved;
        resetDraft();
        closeSheet();
        render();
        toast(moved < want
          ? 'Solo tenías ' + money(moved) + ' libres: eso apartaste. Lo demás no era dinero ahorrado.'
          : 'Apartaste ' + money(moved) + ' para tu deuda. ' + freeLine());
        break;
      }
      case 'save-abono': {
        var amt = parseFloat(dr.monto) || 0;
        var deuda = debt(dr.deuda);
        payDebt(dr.deuda, amt, dr.usarApartado);
        resetDraft();
        closeSheet();
        render();
        toast('Abonaste ' + money(amt) + ' a ' + deuda.nombre + '. Debes ' + money(deuda.saldo) + '. ' + freeLine());
        break;
      }
      case 'mov-filter':
        state.movFilter = el.getAttribute('data-filter');
        render();
        break;
      case 'comp-view':
        state.compromisosView = el.getAttribute('data-view');
        render();
        break;
      case 'start-cierre':
        state.screen = 'cierre';
        state.cierreStep = 1;
        render();
        window.scrollTo(0, 0);
        break;
      case 'cierre-next':
        state.cierreStep = Math.min(4, state.cierreStep + 1);
        render();
        window.scrollTo(0, 0);
        break;
      case 'finish-cierre':
        state.screen = 'hoy';
        if (state.demo === 'cobro') { state.demo = 'normal'; state.data = initialData(); }
        render();
        toast('Semana 51 cerrada. Tu ajuste: dejar lista la cena del miércoles.');
        break;
      case 'theme': {
        var t = el.getAttribute('data-theme');
        if (t === 'sistema') { document.documentElement.removeAttribute('data-theme'); } else { document.documentElement.setAttribute('data-theme', t); }
        renderSheet();
        break;
      }
      case 'demo':
        state.demo = el.getAttribute('data-demo');
        state.data = initialData();
        applyDemo();
        state.screen = 'hoy';
        state.ledger = 'personal';
        closeSheet();
        render();
        break;
      case 'toast':
        toast(el.getAttribute('data-msg'));
        break;
    }
  });

  document.addEventListener('input', function (e) {
    var bind = e.target.getAttribute('data-bind');
    if (bind === 'monto') {
      var clean = e.target.value.replace(/[^0-9.]/g, '');
      state.draft.monto = clean;
      renderSheet();
    }
  });

  document.addEventListener('change', function (e) {
    if (e.target.getAttribute('data-bind') === 'cuenta') {
      state.draft.cuenta = e.target.value;
    }
  });

  document.addEventListener('keydown', function (e) {
    if (!state.sheet) { return; }
    if (e.key === 'Escape') { closeSheet(); return; }
    if (e.key !== 'Tab') { return; }
    var focusable = sheetEl.querySelectorAll('button:not([disabled]), input, select');
    if (!focusable.length) { return; }
    var first = focusable[0];
    var last = focusable[focusable.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  });

  backdropEl.addEventListener('click', closeSheet);

  function resetDraft() {
    state.draft = { monto: '', cat: 'Comida fuera', cuenta: 'norte', planeado: null, deuda: 'oro', usarApartado: true };
  }

  /* ------------------------------------------------------------------ */
  /* Boot: ?tema=claro|oscuro&demo=...&sheet=...&monto=...#screen         */
  /* ------------------------------------------------------------------ */

  var tema = params.get('tema');
  if (tema === 'oscuro') { document.documentElement.setAttribute('data-theme', 'dark'); }
  if (tema === 'claro') { document.documentElement.setAttribute('data-theme', 'light'); }
  applyDemo();
  var hash = location.hash.replace('#', '');
  if (hash.indexOf('cierre') === 0) {
    state.screen = 'cierre';
    state.cierreStep = parseInt(hash.split('-')[1], 10) || 1;
  } else if (hash.indexOf('deuda-') === 0) {
    state.screen = 'deuda';
    state.deudaId = hash.split('-')[1];
  } else if (hash === 'potencia') {
    state.ledger = 'potencia';
  } else if (hash) {
    state.screen = hash;
  }
  if (params.get('vista') === 'deuda') { state.compromisosView = 'deuda'; }
  if (params.get('cat')) { state.draft.cat = params.get('cat'); }
  render();
  if (params.get('sheet')) {
    if (params.get('sheet') === 'abonar' && !state.draft.monto) { state.draft.monto = '800'; }
    state.sheet = params.get('sheet');
    renderSheet();
  }
})();
