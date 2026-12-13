/** Exit criteria as written in docs/METODO.md. */
export const LEVELS = [
  { name: 'Foto y control', exit: 'Tu Foto de hoy está completa y llevas 4 cierres de jueves seguidos sin quedar en negativo.' },
  { name: 'Colchón inicial', exit: 'Tienes un mes de gasto esencial guardado aparte, fuera de tu cuenta de gasto.' },
  { name: 'Deuda cara a cero', exit: '$0 de saldo que genere intereses caros (CAT mayor a 30 %). Las compras a meses sin intereses al corriente no cuentan.' },
  { name: 'Reserva completa', exit: 'Tienes de 3 a 6 meses de gasto esencial: 90 días de respaldo o más.' },
  { name: 'Futuro con ventaja fiscal', exit: 'Aportas cada mes a tu retiro con deducción: un PPR o tu Afore.' },
  { name: 'Tu negocio con reglas', exit: 'El negocio lleva 3 meses seguidos con utilidad y te paga un retiro de dueño sin tocar tu sueldo.' },
  { name: 'Patrimonio', exit: 'Reúnes el enganche de tu terreno o casa sin deuda cara viva.' },
  { name: 'Deuda positiva y libertad', exit: 'Toda tu deuda es productiva y tu ingreso pasivo es igual o mayor a tu gasto esencial.' },
]
