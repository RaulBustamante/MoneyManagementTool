import { useState } from 'react'
import { api, ApiError } from '../lib/api'
import { hourText } from '../lib/dates'
import { reminderHours, type Notices } from '../lib/notices'
import { useScreenSize } from '../lib/screen'
import { useUi } from '../state/ui'
import { useDevice } from '../state/useDevice'
import { useRemote } from '../state/useRemote'
import { SelectRow, ToggleRow } from './form'
import { Row, RowText } from './rows'
import { Section } from './ScreenHead'

/** AVI-01 to AVI-05: which notices arrive here. It does not appear while the server cannot send any. */
export function NoticesSection() {
  const { data } = useRemote<{ data: Notices }>('/api/notices')
  if (data === null || (data.data.push_key === null && !data.data.email_available)) return null

  return (
    <Section title="Avisos">
      <p className="fine-print" style={{ marginTop: 0 }}>Lo que vence mañana, tu día de cobro, el cierre de la semana y lo que dejaste en pausa. Nunca dicen montos ni a quién le debes.</p>
      <NoticesForm saved={data.data} />
    </Section>
  )
}

function NoticesForm({ saved }: { saved: Notices }) {
  const { toast } = useUi()
  const device = useDevice()
  const [notices, setNotices] = useState(saved)
  const [isSending, setSending] = useState(false)
  const here = useScreenSize() === 'phone' ? 'este celular' : 'este equipo'
  const isOn = device.status === 'on' && notices.push_key !== null

  // The switch moves at once and goes back if it could not be saved.
  const change = (next: Partial<Notices>) => {
    const before = notices
    setNotices({ ...notices, ...next })
    api('PATCH', '/api/notices', next).catch((error: unknown) => {
      setNotices(before)
      toast(error instanceof ApiError ? error.message : 'No se pudo guardar. Inténtalo otra vez.')
    })
  }

  const sample = async () => {
    setSending(true)
    const isDelivered = await api<{ data: { delivered: boolean } }>('POST', '/api/notices/sample').then(({ data }) => data.delivered, () => false)
    setSending(false)
    toast(isDelivered ? 'Va en camino. Debe llegarte en unos segundos.' : 'No se pudo mandar. Quita los avisos, actívalos otra vez y vuelve a probar.')
  }

  return (
    <>
      {notices.push_key !== null && !isOn && <DeviceOff here={here} device={device} onConnect={device.connect} pushKey={notices.push_key} />}
      {isOn && (
        <ul className="rows">
          <Row onClick={() => void device.disconnect()}>
            <RowText title={`En ${here}`} sub="Activos" />
            <span className="row-action">{device.busy ? 'Quitando…' : 'Quitar'}</span>
          </Row>
        </ul>
      )}
      {(isOn || notices.notices_by_email) && (
        <div>
          <ToggleRow label="Recordarme registrar" hint="Solo los días que no registraste nada" checked={notices.daily_reminder} onChange={(checked) => change({ daily_reminder: checked })} />
          {notices.daily_reminder && (
            <SelectRow label="A qué hora" value={notices.daily_reminder_at} options={reminderHours(notices.daily_reminder_at).map((hour) => ({ value: hour, label: hourText(hour) }))} onChange={(hour) => change({ daily_reminder_at: hour })} />
          )}
        </div>
      )}
      {notices.email_available && (
        <div><ToggleRow label="También por correo" hint="Cuando ningún equipo los reciba" checked={notices.notices_by_email} onChange={(checked) => change({ notices_by_email: checked })} /></div>
      )}
      {isOn && <button className="btn btn-secondary btn-block" style={{ marginTop: 12 }} type="button" disabled={isSending} onClick={() => void sample()}>{isSending ? 'Enviando…' : 'Mandarme uno de prueba'}</button>}
      {device.error !== null && <p className="form-error" role="alert">{device.error}</p>}
    </>
  )
}

function DeviceOff({ here, device, pushKey, onConnect }: {
  here: string
  device: Pick<ReturnType<typeof useDevice>, 'status' | 'busy'>
  pushKey: string
  onConnect: (key: string) => Promise<void>
}) {
  if (device.status === 'checking') return null
  if (device.status === 'install') {
    return <p className="note">Para recibirlos en tu iPhone, primero instala Solvencia: toca Compartir, luego "Agregar a inicio", y ábrela desde su ícono. Después vuelve aquí.</p>
  }
  if (device.status === 'blocked') return <p className="note">Están bloqueados en {here}. Permite las notificaciones de Solvencia en los ajustes del sistema y vuelve a entrar.</p>
  if (device.status === 'unsupported') return <p className="note">El navegador de {here} no recibe avisos. Actualízalo o actívalos en otro equipo.</p>

  return (
    <button className="btn btn-primary btn-block" style={{ marginTop: 12 }} type="button" disabled={device.busy} onClick={() => void onConnect(pushKey)}>
      {device.busy ? 'Activando…' : `Activar avisos en ${here}`}
    </button>
  )
}
