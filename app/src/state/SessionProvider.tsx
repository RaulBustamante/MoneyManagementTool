import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { api, ApiError, handleSignedOut, refreshCsrf } from '../lib/api'
import { disconnectDevice } from '../lib/push'
import type { Me } from '../lib/types'
import { SessionContext, type Session, type SessionActions } from './session'

async function whoAmI(): Promise<Session> {
  try {
    const { data } = await api<{ data: Me }>('GET', '/api/me')
    return { status: 'ready', me: data }
  } catch (error) {
    if (!(error instanceof ApiError)) throw error
    if (error.code === 'two_factor_required') return { status: 'enroll', password: null }
    // Too many requests is not a closed session: asking for the password again would not help.
    if (error.isOffline || error.status >= 500 || error.status === 429) return { status: 'offline' }
    if (error.code === 'two_factor_challenge_required') {
      // Signed in with the password alone: start over so the code is asked for.
      await api('POST', '/logout').catch(() => null)
    }
    return { status: 'guest' }
  }
}

export function SessionProvider({ children }: { children: ReactNode }) {
  const [session, setSession] = useState<Session>({ status: 'loading' })

  const check = useCallback(async () => setSession(await whoAmI()), [])

  useEffect(() => {
    let active = true
    void whoAmI().then((next) => active && setSession(next))
    handleSignedOut(() => setSession({ status: 'guest', notice: 'Tu sesión terminó por inactividad. Entra otra vez; lo que ya guardaste está a salvo.' }))
    return () => {
      active = false
      handleSignedOut(() => {})
    }
  }, [])

  /** Signed in with the password: the server says whether a second factor is still missing. */
  const enter = useCallback(async (password: string) => {
    const next = await whoAmI()
    setSession(next.status === 'enroll' ? { status: 'enroll', password } : next)
  }, [])

  const actions = useMemo<SessionActions>(() => ({
    session,
    check,
    signIn: async (email, password) => {
      await refreshCsrf()
      const answer = await api<{ two_factor: boolean }>('POST', '/login', { email, password })
      if (answer?.two_factor) setSession({ status: 'challenge' })
      else await enter(password)
    },
    answerChallenge: async (answer) => {
      await api('POST', '/two-factor-challenge', answer)
      await check()
    },
    register: async (form) => {
      await refreshCsrf()
      const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone
      await api('POST', '/register', { ...form, password_confirmation: form.password, timezone })
      await enter(form.password)
    },
    signOut: async () => {
      await disconnectDevice().catch(() => null) // the notices of one person do not reach the next one
      await api('POST', '/logout').catch(() => null)
      setSession({ status: 'guest' })
    },
  }), [session, check, enter])

  return <SessionContext value={actions}>{children}</SessionContext>
}
