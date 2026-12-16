import { useEffect } from 'react'
import { ConnectionNote } from './components/ConnectionNote'
import { ExampleNote } from './components/ExampleNote'
import { Failure, Loading } from './components/Loading'
import { SideMenu } from './components/SideMenu'
import { TabBar } from './components/TabBar'
import { TopBar } from './components/TopBar'
import { navigate, usePath } from './lib/router'
import { useScreenSize } from './lib/screen'
import { Access } from './screens/access/Access'
import { Clients } from './screens/Clients'
import { Commitments } from './screens/Commitments'
import { Import } from './screens/Import'
import { DebtScreen } from './screens/DebtScreen'
import { Guide } from './screens/Guide'
import { Movements } from './screens/Movements'
import { Numbers } from './screens/Numbers'
import { Plan } from './screens/Plan'
import { Settings } from './screens/Settings'
import { Snapshot } from './screens/Snapshot'
import { isSnapshotPostponed } from './screens/snapshotLater'
import { Today } from './screens/Today'
import { WeekClose } from './screens/WeekClose'
import { Wealth } from './screens/Wealth'
import { Wishes } from './screens/Wishes'
import { SheetHost } from './sheets/SheetHost'
import { LedgerProvider } from './state/LedgerProvider'
import { SessionProvider } from './state/SessionProvider'
import { UiProvider } from './state/UiProvider'
import { useLedgerState } from './state/ledger'
import { useSession } from './state/session'
import { useNoticeLinks } from './state/useNoticeLinks'

export default function App() {
  return <SessionProvider><Gate /></SessionProvider>
}

/** Nothing about money is even mounted until the session is ready (D-06). */
function Gate() {
  const { session, check } = useSession()
  if (session.status === 'loading') return <main className="app"><Loading /></main>
  if (session.status === 'offline') {
    return <main className="app"><Failure message="No hay conexión con Solvencia. Tus datos están a salvo en el servidor." onRetry={() => void check()} /></main>
  }
  if (session.status !== 'ready') return <Access />

  return <LedgerProvider key={session.me.id} userId={session.me.id}><UiProvider><Shell /></UiProvider></LedgerProvider>
}

function Shell() {
  const { overview, failure, refresh } = useLedgerState()
  const path = usePath()
  const isPhone = useScreenSize() === 'phone'
  useNoticeLinks()
  const isFirstTime = overview !== null && overview.ledger.type === 'personal' && !overview.ledger.setup_completed

  // First use: nothing to look at yet, so the Foto de hoy opens by itself (ONB-01).
  useEffect(() => {
    if (isFirstTime && !isSnapshotPostponed() && path === '/hoy') navigate('/foto', { replace: true })
    if (!SCREENS.test(path)) navigate('/hoy', { replace: true })
  }, [isFirstTime, path])

  // One thing at a time, without the menu: the Foto de hoy and the weekly close.
  if (overview !== null && (path === '/foto' || path === '/cierre')) {
    return <><main className="app app-focus app-steps"><ExampleNote /><ConnectionNote />{path === '/foto' ? <Snapshot /> : <WeekClose />}</main><SheetHost /></>
  }

  return (
    <div className="frame">
      {!isPhone && <SideMenu path={path} />}
      <div className="app">
        {isPhone && <TopBar />}
        <main>
          {overview !== null && <><ExampleNote /><ConnectionNote /><Screen path={path} /></>}
          {overview === null && (failure === null ? <Loading /> : <Failure message={failure} onRetry={() => void refresh().catch(() => null)} />)}
        </main>
      </div>
      {isPhone && <TabBar path={path} />}
      {overview !== null && <SheetHost />}
    </div>
  )
}

const SCREENS = /^\/(hoy|movimientos|compromisos|plan|numeros|importar|clientes|patrimonio|ajustes|guia|guia\/[a-z]+|foto|cierre|quiero|deudas\/\d+)$/

function Screen({ path }: { path: string }) {
  if (path === '/movimientos') return <Movements />
  if (path === '/compromisos') return <Commitments />
  if (path === '/plan') return <Plan />
  if (path === '/numeros') return <Numbers />
  if (path === '/importar') return <Import />
  if (path === '/clientes') return <Clients />
  if (path === '/patrimonio') return <Wealth />
  if (path === '/ajustes') return <Settings />
  if (path === '/guia' || path.startsWith('/guia/')) return <Guide path={path} />
  if (path === '/quiero') return <Wishes />
  if (path.startsWith('/deudas/')) return <DebtScreen key={path} id={Number(path.split('/')[2])} />
  return <Today />
}
