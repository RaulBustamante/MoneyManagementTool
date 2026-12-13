import { useState } from 'react'
import { Form, Submit } from '../../components/form'
import { useSession } from '../../state/session'
import { AccessField } from './fields'
import { useAccessForm } from './useAccessForm'

export function Challenge() {
  const { answerChallenge, signOut } = useSession()
  const { busy, error, run } = useAccessForm()
  const [code, setCode] = useState('')
  const [usesRecovery, setUsesRecovery] = useState(false)
  const clean = usesRecovery ? code.trim() : code.replace(/\D/g, '')

  return (
    <>
      <h1 className="screen-title">Escribe tu código</h1>
      <p className="screen-lead">{usesRecovery ? 'Uno de los códigos de respaldo que guardaste. Cada uno sirve una sola vez.' : 'Los 6 dígitos de tu app de autenticación.'}</p>
      <Form onSubmit={() => void run(() => answerChallenge(usesRecovery ? { recovery_code: clean } : { code: clean }))}>
        <AccessField
          key={String(usesRecovery)} label={usesRecovery ? 'Código de respaldo' : 'Código'} autoFocus value={code} onChange={setCode}
          autoComplete={usesRecovery ? 'off' : 'one-time-code'} inputMode={usesRecovery ? undefined : 'numeric'}
        />
        <Submit busy={busy} busyText="Revisando…" error={error} disabled={usesRecovery ? clean === '' : clean.length !== 6}>Entrar</Submit>
      </Form>
      <button className="btn btn-plain btn-block" type="button" onClick={() => { setUsesRecovery(!usesRecovery); setCode('') }}>
        {usesRecovery ? 'Usar mi app de autenticación' : 'No tengo mi teléfono: usar un código de respaldo'}
      </button>
      <button className="btn btn-plain btn-block" type="button" onClick={() => void signOut()}>Volver</button>
    </>
  )
}
