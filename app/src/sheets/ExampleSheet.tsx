import { useState } from 'react'
import { Form, Submit } from '../components/form'
import { Sheet } from '../components/Sheet'
import { api, ApiError } from '../lib/api'
import { clearQueueOf, forgetKept } from '../lib/device'
import { useSession } from '../state/session'

/** The example goes all at once, and the app opens again at the Foto de hoy, empty. */
export function EraseExamplesSheet() {
  const { session } = useSession()
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const erase = async () => {
    setBusy(true)
    setError(null)
    try {
      await api('DELETE', '/api/example-data')
      await forgetKept()
      if (session.status === 'ready') await clearQueueOf(session.me.id)
      window.location.assign('/foto')
    } catch (failure) {
      setError(failure instanceof ApiError ? failure.message : 'No se pudieron borrar. Inténtalo otra vez.')
      setBusy(false)
    }
  }

  return (
    <Sheet title="Borrar los datos de ejemplo">
      <Form onSubmit={() => void erase()}>
        <p className="screen-lead" style={{ marginTop: 0 }}>Se borra todo lo que hay en tu libro personal y en el del negocio, también lo que hayas agregado tú mientras probabas. Tu cuenta y tus avisos se quedan.</p>
        <p className="fine-print">Después sigue tu Foto de hoy, con tus cuentas y tus números.</p>
        <Submit busy={busy} busyText="Borrando…" error={error}>Borrar y empezar mi Foto de hoy</Submit>
      </Form>
    </Sheet>
  )
}
