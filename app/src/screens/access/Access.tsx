import { useState } from 'react'
import { usePath } from '../../lib/router'
import { useSession } from '../../state/session'
import { Challenge } from './Challenge'
import { Enroll } from './Enroll'
import { Register } from './Register'
import { SignIn } from './SignIn'

export function Access() {
  const { session } = useSession()
  const path = usePath()
  const [wantsToRegister, setWantsToRegister] = useState(path === '/invitacion')

  return (
    <main className="app app-focus access">
      {session.status === 'challenge' && <Challenge />}
      {session.status === 'enroll' && <Enroll knownPassword={session.password} />}
      {session.status === 'guest' && (wantsToRegister
        ? <Register onSignIn={() => setWantsToRegister(false)} />
        : <SignIn notice={session.notice} onRegister={() => setWantsToRegister(true)} />)}
    </main>
  )
}
