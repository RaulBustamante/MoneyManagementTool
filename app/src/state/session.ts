import { createContext, useContext } from 'react'
import type { Me } from '../lib/types'

/** What the person can see right now. Nothing financial is reachable before "ready" (D-06). */
export type Session =
  | { status: 'loading' }
  | { status: 'offline' }
  | { status: 'guest'; notice?: string }
  | { status: 'challenge' }
  | { status: 'enroll'; password: string | null }
  | { status: 'ready'; me: Me }

export interface SessionActions {
  session: Session
  /** Asks the server who is signed in. */
  check: () => Promise<void>
  signIn: (email: string, password: string) => Promise<void>
  answerChallenge: (answer: { code: string } | { recovery_code: string }) => Promise<void>
  register: (form: { name: string; email: string; password: string; invitation: string }) => Promise<void>
  signOut: () => Promise<void>
}

export const SessionContext = createContext<SessionActions | null>(null)

export function useSession(): SessionActions {
  const value = useContext(SessionContext)
  if (value === null) throw new Error('useSession needs a SessionProvider.')
  return value
}
