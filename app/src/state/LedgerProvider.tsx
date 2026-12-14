import { useCallback, useEffect, useMemo, useRef, useState, type ReactNode } from 'react'
import { api, ApiError } from '../lib/api'
import { dayOfMoment } from '../lib/dates'
import { addToQueue, keep, queueOf, recall, removeFromQueue } from '../lib/device'
import { isUnreachable, sendPending } from '../lib/outbox'
import { applyExpense, moveToDay, withPending, type ExpenseBody, type PendingExpense } from '../lib/pending'
import type { Ledger, LedgerType, Overview } from '../lib/types'
import { LedgerContext, Queued, type LedgerState } from './ledger'

const STALE_AFTER_MS = 60_000
const RETRY_EVERY_MS = 30_000
/** With a network this slow, the last figures come first and the new ones replace them. */
const SLOW_MS = 2_500

type PerLedger<T> = Partial<Record<LedgerType, T>>

/**
 * One overview per ledger, with whatever is still waiting to be sent already added (OFF-02). The server
 * is the authority: each answer replaces what the app had worked out (D-08).
 */
export function LedgerProvider({ userId, children }: { userId: number; children: ReactNode }) {
  const [type, setType] = useState<LedgerType>('personal')
  /** The last answer of the server for each ledger and when it gave it, in milliseconds. */
  const [snapshots, setSnapshots] = useState<PerLedger<{ overview: Overview; at: number }>>({})
  const [pending, setPending] = useState<PendingExpense[]>([])
  const [failure, setFailure] = useState<string | null>(null)
  const [isOffline, setOffline] = useState(false)
  const [deviceDay, setDeviceDay] = useState(thisDay)
  const ids = useRef<PerLedger<number> | null>(null)
  const loadedAt = useRef(0)
  /** Reads are numbered: an older answer that arrives late never replaces a newer one. */
  const asked = useRef(0)
  const answered = useRef<PerLedger<number>>({})
  /** Ledgers that already have figures on screen. */
  const shown = useRef(new Set<LedgerType>())
  /** Already in the server, but the figures on screen are from before: uuid and ledger. */
  const unsettled = useRef(new Map<string, number>())
  const sending = useRef<Promise<void> | null>(null)
  const isHere = useRef(true)

  useEffect(() => {
    isHere.current = true
    return () => {
      isHere.current = false
    }
  }, [])

  const showKept = useCallback(async (which: LedgerType): Promise<boolean> => {
    const kept = await recall<Overview>(keyOf(which))
    if (kept === null) return false
    setSnapshots((previous) => (previous[which] === undefined ? { ...previous, [which]: { overview: kept.value, at: kept.at } } : previous))
    shown.current.add(which)
    return true
  }, [])

  const load = useCallback(async (which: LedgerType): Promise<Overview> => {
    try {
      if (ids.current === null) {
        const { data } = await api<{ data: Ledger[] }>('GET', '/api/ledgers')
        ids.current = Object.fromEntries(data.map((ledger) => [ledger.type, ledger.id]))
      }
      const id = ids.current[which]
      // What was sent before asking is already inside the answer.
      const settled = [...unsettled.current].filter(([, ledgerId]) => ledgerId === id).map(([uuid]) => uuid)
      asked.current += 1
      const turn = asked.current
      const { data } = await api<{ data: Overview }>('GET', `/api/ledgers/${id}/overview`)
      if (turn < (answered.current[which] ?? 0)) return data
      answered.current[which] = turn
      shown.current.add(which)
      const at = Date.now()
      loadedAt.current = at
      setSnapshots((previous) => ({ ...previous, [which]: { overview: data, at } }))
      setPending((items) => items.filter((item) => !settled.includes(item.uuid)))
      settled.forEach((uuid) => unsettled.current.delete(uuid))
      setFailure(null)
      setOffline(false)
      if (isHere.current) void keep(keyOf(which), data) // not after signing out
      return data
    } catch (error) {
      if (isUnreachable(error)) await showKept(which)
      setDeviceDay(thisDay())
      setOffline(error instanceof ApiError && error.isOffline)
      setFailure(error instanceof ApiError ? error.message : 'No se pudo cargar.')
      throw error
    }
  }, [showKept])

  const sendWaiting = useCallback(async (): Promise<void> => {
    const items = await queueOf(userId)
    if (items.length === 0) return
    setPending((current) => [...current.filter((item) => !items.some(({ uuid }) => uuid === item.uuid)), ...items])
    await sendPending(items, {
      post: (item) => api('POST', `/api/ledgers/${item.ledger_id}/expenses`, item.body),
      sent: async (item) => {
        unsettled.current.set(item.uuid, item.ledger_id)
        setPending((current) => current.map((other) => (other.uuid === item.uuid ? { ...other, sent: true } : other)))
        await removeFromQueue(item.uuid)
      },
      refused: async (item, reason) => {
        const refused = { ...item, failure: reason }
        setPending((current) => current.map((other) => (other.uuid === item.uuid ? refused : other)))
        await addToQueue(refused).catch(() => null)
      },
    })
  }, [userId])

  /** First what is waiting, then the figures: never the same expense twice, not even for a moment. */
  const sync = useCallback(async (which: LedgerType): Promise<Overview> => {
    let isDone = false
    const slow = window.setTimeout(() => {
      if (!shown.current.has(which)) void showKept(which).then((isKept) => isKept && !isDone && setOffline(true))
    }, SLOW_MS)
    try {
      sending.current ??= sendWaiting().finally(() => {
        sending.current = null
      })
      await sending.current
      return await load(which)
    } finally {
      isDone = true
      window.clearTimeout(slow)
    }
  }, [showKept, sendWaiting, load])

  // The first read, and the one of the other ledger when it is chosen.
  useEffect(() => {
    sync(type).catch(() => null)
  }, [sync, type])

  // Coming back to the app, or to the network, shows today's figures and sends what is waiting.
  const hasWaiting = pending.some((item) => item.failure === null)
  useEffect(() => {
    const again = () => void sync(type).catch(() => null)
    const onVisible = () => {
      if (document.visibilityState !== 'visible') return
      setDeviceDay(thisDay())
      if (hasWaiting || Date.now() - loadedAt.current > STALE_AFTER_MS) again()
    }
    const onOffline = () => {
      setDeviceDay(thisDay())
      setOffline(true)
    }
    document.addEventListener('visibilitychange', onVisible)
    window.addEventListener('online', again)
    window.addEventListener('offline', onOffline)
    // Some phones never say that the network is back.
    const retry = isOffline || hasWaiting ? window.setInterval(() => document.visibilityState === 'visible' && again(), RETRY_EVERY_MS) : undefined
    return () => {
      document.removeEventListener('visibilitychange', onVisible)
      window.removeEventListener('online', again)
      window.removeEventListener('offline', onOffline)
      window.clearInterval(retry)
    }
  }, [sync, type, isOffline, hasWaiting])

  const value = useMemo<LedgerState>(() => {
    const snapshot = snapshots[type]
    // Without a network the day moves on by itself; with one, the day is the one the server says.
    const overview = snapshot === undefined ? null : withPending(isOffline ? moveToDay(snapshot.overview, deviceDay) : snapshot.overview, pending)
    const urlOf = (which: LedgerType) => `/api/ledgers/${snapshots[which]?.overview.ledger.id ?? 0}`
    return {
      type,
      overview,
      failure,
      url: urlOf(type),
      urlOf,
      switchTo: setType,
      refresh: () => sync(type),
      peek: load,
      connection: { isOffline, at: snapshot?.at ?? null, pending: pending.filter((item) => item.sent !== true) },
      recordExpense: async (body: ExpenseBody) => {
        try {
          return await api('POST', `${urlOf(type)}/expenses`, body)
        } catch (error) {
          if (overview === null || !(error instanceof ApiError) || !error.isOffline) throw error
          const item: PendingExpense = { uuid: body.client_uuid, user_id: userId, ledger_id: overview.ledger.id, at: Date.now(), body, failure: null }
          await addToQueue(item).catch(() => {
            throw error // not even here: the person keeps the form with what they wrote
          })
          setPending((items) => [...items.filter((other) => other.uuid !== item.uuid), item])
          setOffline(true)
          return new Queued(applyExpense(overview, body))
        }
      },
      dropPending: async (uuid: string) => {
        await removeFromQueue(uuid)
        setPending((items) => items.filter((item) => item.uuid !== uuid))
      },
    }
  }, [type, snapshots, pending, failure, isOffline, deviceDay, userId, sync, load])

  return <LedgerContext value={value}>{children}</LedgerContext>
}

const keyOf = (type: LedgerType) => `overview:${type}`
const thisDay = () => dayOfMoment(new Date().toISOString())
