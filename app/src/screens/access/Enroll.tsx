import { useCallback, useEffect, useRef, useState } from 'react'
import { Form, Submit } from '../../components/form'
import { api, ApiError } from '../../lib/api'
import { useSession } from '../../state/session'
import { AccessField } from './fields'
import { useAccessForm } from './useAccessForm'

interface Secret {
  qr: string
  key: string
  link: string
}

/** Turns the second factor on: without it the API answers nothing (D-06). */
export function Enroll({ knownPassword }: { knownPassword: string | null }) {
  const { check, signOut } = useSession()
  const { busy, error, run } = useAccessForm()
  const [secret, setSecret] = useState<Secret | null>(null)
  const [recoveryCodes, setRecoveryCodes] = useState<string[] | null>(null)
  const [password, setPassword] = useState('')
  const [code, setCode] = useState('')
  const started = useRef(false)

  const start = useCallback(async (withPassword: string) => {
    await api('POST', '/user/confirm-password', { password: withPassword })
    await api('POST', '/user/two-factor-authentication')
    const [qr, key] = await Promise.all([
      api<{ svg: string; url: string }>('GET', '/user/two-factor-qr-code'),
      api<{ secretKey: string }>('GET', '/user/two-factor-secret-key'),
    ])
    // As an image, the SVG of the server can never run anything on this page.
    setSecret({ qr: `data:image/svg+xml;utf8,${encodeURIComponent(qr.svg)}`, key: key.secretKey, link: qr.url })
  }, [])

  // The password was typed a moment ago: asking for it again would only be in the way.
  useEffect(() => {
    if (knownPassword === null || started.current) return
    started.current = true
    void run(() => start(knownPassword))
  }, [knownPassword, run, start])

  const confirm = () => run(async () => {
    try {
      await api('POST', '/user/confirmed-two-factor-authentication', { code: code.replace(/\D/g, '') })
    } catch (failure) {
      throw failure instanceof ApiError && failure.status === 422 ? new ApiError(422, 'Ese código no coincide. Escribe el que aparece ahora en tu app.') : failure
    }
    setRecoveryCodes(await api<string[]>('GET', '/user/two-factor-recovery-codes'))
  })

  if (recoveryCodes !== null) return <RecoveryCodes codes={recoveryCodes} onDone={() => void check()} />

  if (secret === null) {
    return (
      <>
        <h1 className="screen-title">Activa tu segundo factor</h1>
        <p className="screen-lead">Tus finanzas se abren con tu contraseña y un código de tu teléfono. Confirma tu contraseña para empezar.</p>
        <Form onSubmit={() => void run(() => start(password))}>
          <AccessField label="Contraseña" type="password" autoComplete="current-password" value={password} onChange={setPassword} />
          <Submit busy={busy} busyText="Preparando…" error={error} disabled={password === ''}>Seguir</Submit>
        </Form>
        <button className="btn btn-plain btn-block" type="button" onClick={() => void signOut()}>Salir</button>
      </>
    )
  }

  return (
    <>
      <h1 className="screen-title">Activa tu segundo factor</h1>
      <p className="screen-lead">Abre tu app de autenticación (Contraseñas de iPhone, Google Authenticator u otra) y agrega esta cuenta.</p>
      <a className="btn btn-secondary btn-block" href={secret.link}>Agregarla en este teléfono</a>
      <details className="more">
        <summary>Escanear con otro teléfono</summary>
        <div><img className="qr" src={secret.qr} alt="Código QR para tu app de autenticación" width={192} height={192} /></div>
      </details>
      <details className="more">
        <summary>Escribir la clave a mano</summary>
        <div><p className="secret-key">{secret.key.match(/.{1,4}/g)?.join(' ')}</p></div>
      </details>
      <Form onSubmit={() => void confirm()}>
        <AccessField label="Código de 6 dígitos" autoComplete="one-time-code" inputMode="numeric" value={code} onChange={setCode} />
        <Submit busy={busy} busyText="Revisando…" error={error} disabled={code.replace(/\D/g, '').length !== 6}>Activar</Submit>
      </Form>
    </>
  )
}

function RecoveryCodes({ codes, onDone }: { codes: string[]; onDone: () => void }) {
  const [isCopied, setCopied] = useState(false)
  return (
    <>
      <h1 className="screen-title">Guarda tus códigos de respaldo</h1>
      <p className="screen-lead">Si pierdes tu teléfono, son la única forma de entrar. Guárdalos en tu gestor de contraseñas; no se vuelven a mostrar.</p>
      <ul className="codes">{codes.map((item) => <li key={item}>{item}</li>)}</ul>
      <div className="choice-list">
        <button className="btn btn-secondary btn-block" type="button" onClick={() => void navigator.clipboard.writeText(codes.join('\n')).then(() => setCopied(true))}>{isCopied ? 'Copiados' : 'Copiar los códigos'}</button>
        <button className="btn btn-primary btn-block" type="button" onClick={onDone}>Ya los guardé</button>
      </div>
    </>
  )
}
