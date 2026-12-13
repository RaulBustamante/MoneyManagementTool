import { useState } from 'react'
import { Form, Submit } from '../../components/form'
import { useSession } from '../../state/session'
import { AccessField } from './fields'
import { useAccessForm } from './useAccessForm'

const MIN_PASSWORD = 12

export function Register({ onSignIn }: { onSignIn: () => void }) {
  const { register } = useSession()
  const { busy, error, run } = useAccessForm()
  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [invitation, setInvitation] = useState('')
  const [password, setPassword] = useState('')
  const isReady = name.trim() !== '' && email !== '' && invitation !== '' && password.length >= MIN_PASSWORD

  return (
    <>
      <h1 className="screen-title">Crea tu cuenta</h1>
      <p className="screen-lead">Solvencia funciona con invitación. Al terminar activas tu segundo factor y empiezas tu Foto de hoy.</p>
      <Form onSubmit={() => void run(() => register({ name: name.trim(), email, password, invitation: invitation.trim() }))}>
        <AccessField label="Código de invitación" autoComplete="off" value={invitation} onChange={setInvitation} autoFocus />
        <AccessField label="Tu nombre" autoComplete="name" value={name} onChange={setName} />
        <AccessField label="Correo" hint="El mismo al que se hizo la invitación." type="email" autoComplete="username" inputMode="email" value={email} onChange={setEmail} />
        <AccessField label="Contraseña" hint={`Mínimo ${MIN_PASSWORD} caracteres. Una frase larga es más fácil de recordar.`} type="password" autoComplete="new-password" value={password} onChange={setPassword} />
        <Submit busy={busy} busyText="Creando…" error={error} disabled={!isReady}>Crear mi cuenta</Submit>
      </Form>
      <button className="btn btn-plain btn-block" type="button" onClick={onSignIn}>Ya tengo cuenta</button>
    </>
  )
}
