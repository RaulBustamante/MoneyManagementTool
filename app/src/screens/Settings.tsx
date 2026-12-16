import { useState } from 'react'
import { Columns } from '../components/Columns'
import { Icon } from '../components/Icon'
import { Segmented } from '../components/form'
import { Money } from '../components/Money'
import { Remove } from '../components/Remove'
import { NoticesSection } from '../components/NoticesSection'
import { ScreenHead, Section } from '../components/ScreenHead'
import { Row, RowText } from '../components/rows'
import { dayName, weekdayName } from '../lib/dates'
import { MANUAL_PATH } from '../lib/guide'
import { ACCOUNT_TYPES } from '../lib/labels'
import { formatMoney } from '../lib/money'
import { navigate } from '../lib/router'
import { moneyAccounts } from '../lib/rules'
import { useScreenSize } from '../lib/screen'
import { applyTheme, readTheme, type Theme } from '../lib/theme'
import type { Account } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useSession } from '../state/session'
import { useUi } from '../state/ui'

export function Settings() {
  const { overview, connection } = useOverview()
  const { open } = useUi()
  const { session, signOut } = useSession()
  const unsent = connection.pending.length
  const [theme, setTheme] = useState<Theme>(readTheme)
  const isPersonal = overview.ledger.type === 'personal'
  const accounts = moneyAccounts(overview)
  const usd = overview.fx.find((quote) => quote.currency === 'USD')

  const isPhone = useScreenSize() === 'phone'

  const main = (
    <>
      <Section title={isPersonal ? 'Tus cuentas' : 'Cuentas del negocio'} aside={<button className="link" type="button" onClick={() => open({ kind: 'account' })}>Agregar</button>}>
        {accounts.length === 0
          ? <p className="empty">Todavía no hay cuentas.</p>
          : <ul className="rows">{accounts.map((account) => <AccountRow key={account.id} account={account} onClick={() => open({ kind: 'account', account })} />)}</ul>}
      </Section>

      {isPersonal && (
        <Section title="Tu cobro">
          <ul className="rows">
            <Row onClick={() => open({ kind: 'paySchedule' })}>
              <RowText title="Día y monto" sub={overview.pay === null ? 'Sin definir' : `Cada ${weekdayName(overview.pay.weekday)}, ${formatMoney(overview.pay.expected_net_cents)}`} />
              <span className="row-action">Cambiar</span>
            </Row>
            {overview.pay !== null && overview.cycle.next_payday !== null && (
              <Row onClick={() => open({ kind: 'movePayday' })}>
                <RowText title="Mi siguiente cobro cae otro día" sub={`Hoy está para el ${dayName(overview.cycle.next_payday)}`} />
                <span className="row-action">Mover</span>
              </Row>
            )}
          </ul>
        </Section>
      )}

    </>
  )
  const side = (
    <>
      <NoticesSection />

      <Section title="Dólar">
        <ul className="rows">
          <Row onClick={() => open({ kind: 'rate' })}>
            <RowText title="Tipo de cambio" sub={usd?.rate_on == null ? 'Llega solo de Banxico cuando tengas algo en dólares' : `Del ${dayName(usd.rate_on)}${usd.source === 'dof' ? ', FIX de Banxico' : ', el tuyo'}`} />
            <span className="row-amount num">{usd?.rate == null ? 'Poner' : `$${Number(usd.rate).toFixed(2)}`}</span>
          </Row>
        </ul>
      </Section>

      <Section title="Tema">
        <Segmented<Theme>
          label="Tema" value={theme} options={[{ value: 'system', label: 'Sistema' }, { value: 'light', label: 'Claro' }, { value: 'dark', label: 'Oscuro' }]}
          onChange={(next) => {
            applyTheme(next)
            setTheme(next)
          }}
        />
      </Section>

      <Section title="Guía">
        <p className="section-text">Cómo usar la app, con ejemplos, porcentajes y escenarios.</p>
        <div className="head-actions">
          <button className="btn btn-secondary" type="button" onClick={() => navigate('/guia')}><Icon name="book" small />Abrir la guía</button>
          <a className="btn btn-secondary" href={MANUAL_PATH} download="Manual de Solvencia.pdf"><Icon name="download" small />Descargar el manual</a>
        </div>
      </Section>

      <Section title="Tu sesión">
        {session.status === 'ready' && <p className="fine-print" style={{ marginTop: 0 }}>{session.me.name} · {session.me.email}</p>}
        <div className="choice-list" style={{ marginTop: 12 }}>
          {isPersonal && <button className="btn btn-secondary btn-block" type="button" onClick={() => navigate('/foto')}>Revisar mi Foto de hoy</button>}
          {unsent === 0
            ? <button className="btn btn-secondary btn-block" type="button" onClick={() => void signOut()}>Cerrar sesión</button>
            : <Remove label="Cerrar sesión" confirm={unsent === 1 ? 'Cerrar y perder 1 gasto sin enviar' : `Cerrar y perder ${unsent} gastos sin enviar`} busy={false} onConfirm={() => void signOut()} />}
        </div>
        <p className="fine-print">Tus últimos datos se guardan en este equipo para abrir sin conexión. Se borran al cerrar sesión.</p>
      </Section>
    </>
  )

  return (
    <>
      <ScreenHead back={isPhone ? { path: '/hoy', label: 'Hoy' } : undefined} title="Ajustes" />
      <Columns main={main} side={side} />
    </>
  )
}

function AccountRow({ account, onClick }: { account: Account; onClick: () => void }) {
  const sub = [ACCOUNT_TYPES[account.type], account.institution, account.for_living ? 'para vivir' : 'no cuenta en tu libre'].filter(Boolean).join(' · ')
  return (
    <Row onClick={onClick}>
      <RowText title={account.name} sub={sub} />
      <span className="row-amount"><Money cents={account.balance_cents} currency={account.currency} /></span>
    </Row>
  )
}
