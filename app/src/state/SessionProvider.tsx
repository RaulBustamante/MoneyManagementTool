import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { api, ApiError, handleSignedOut, refreshCsrf } from '../lib/api'
import { clearQueueOf, forgetKept, keepSession, recallSession } from '../lib/device'
import { disconnectDevice } from '../lib/push'
import type { Me } from '../lib/types'
import { SessionContext, type Session, type SessionActions } from './session'

/** With a network this slow, the app opens with what it already has. */
const SLOW_MS = 4_000

/** Signed out without a network: the server still has to be told. */
const LEAVING = 'solvencia.leaving'

/** Who is signed in. Without an answer of the server, whoever was the last time (OFF-01). */
async function whoAmI(): Promise<Session> {
  const kept = await recallSession()
  const answer = await (kept === null ? askServer() : Promise.race([askServer(), later(SLOW_MS)]))
  if (answer.status === 'offline' && kept !== null) return { status: 'ready', me: kept.value }
  if (answer.status === 'ready') await keepSession(answer.me)
  if (answer.status === 'guest') await forgetKept()
  return answer
}

const later = (ms: number) => new Promise<Session>((resolve) => window.setTimeout(() => resolve({ status: 'offline' }), ms))

async function askServer(): Promise<Session> {
  try {
    if (localStorage.getItem(LEAVING) !== null) {
      await api('POST', '/logout')
      localStorage.removeItem(LEAVING)
      return { status: 'guest' }
    }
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
    handleSignedOut(() => {
      setSession({ status: 'guest', notice: 'Tu sesión terminó por inactividad. Entra otra vez; lo que ya guardaste está a salvo.' })
      void forgetKept()
    })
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
      localStorage.removeItem(LEAVING)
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
      localStorage.removeItem(LEAVING)
      await refreshCsrf()
      const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone
      await api('POST', '/register', { ...form, password_confirmation: form.password, timezone })
      await enter(form.password)
    },
    signOut: async () => {
      await disconnectDevice().catch(() => null) // the notices of one person do not reach the next one
      await api('POST', '/logout').catch((error: unknown) => {
        if (error instanceof ApiError && error.isOffline) localStorage.setItem(LEAVING, '1')
      })
      setSession({ status: 'guest' })
      await forgetKept()
      if (session.status === 'ready') await clearQueueOf(session.me.id)
    },
  }), [session, check, enter])

  return <SessionContext value={actions}>{children}</SessionContext>
}
