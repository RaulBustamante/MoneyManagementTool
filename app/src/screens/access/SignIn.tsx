import { useState } from 'react'
import { Form, Submit } from '../../components/form'
import { useSession } from '../../state/session'
import { AccessField } from './fields'
import { useAccessForm } from './useAccessForm'

export function SignIn({ notice, onRegister }: { notice?: string; onRegister: () => void }) {
  const { signIn } = useSession()
  const { busy, error, run } = useAccessForm()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')

  return (
    <>
      <h1 className="screen-title">Solvencia</h1>
      <p className="screen-lead">Cuánto tienes libre, qué vence y cuál es tu siguiente paso.</p>
      {notice !== undefined && <p className="note" role="status">{notice}</p>}
      <Form onSubmit={() => void run(() => signIn(email, password))}>
        <AccessField label="Correo" type="email" autoComplete="username" inputMode="email" value={email} onChange={setEmail} autoFocus />
        <AccessField label="Contraseña" type="password" autoComplete="current-password" value={password} onChange={setPassword} />
        <Submit busy={busy} busyText="Entrando…" error={error} disabled={email === '' || password === ''}>Entrar</Submit>
      </Form>
      <button className="btn btn-plain btn-block" type="button" onClick={onRegister}>Tengo una invitación</button>
    </>
  )
}
