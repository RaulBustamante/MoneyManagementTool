import type { PendingExpense } from './pending'
import type { Me } from './types'

/**
 * What the app keeps on this phone or PC to work without a network (OFF-01, OFF-02): the last answers of
 * the server, which leave with the session, and the expenses waiting to be sent. Every reader accepts
 * that there is nothing: a browser can refuse to store or clean up on its own.
 */
const NAME = 'solvencia'
const KEPT = 'kept'
const QUEUE = 'queue'
const SESSION = 'session'

/** As long as the session of the server (D-06). */
const MAX_AGE_MS = 30 * 86_400_000

interface Kept<T> {
  value: T
  /** When the server said it, in milliseconds. */
  at: number
}

let database: Promise<IDBDatabase> | null = null

function open(): Promise<IDBDatabase> {
  database ??= new Promise<IDBDatabase>((resolve, reject) => {
    const request = indexedDB.open(NAME, 1)
    request.onupgradeneeded = () => {
      request.result.createObjectStore(KEPT)
      request.result.createObjectStore(QUEUE, { keyPath: 'uuid' })
    }
    request.onsuccess = () => {
      // Closed by the browser or by another tab: the next one opens it again.
      request.result.onclose = () => (database = null)
      resolve(request.result)
    }
    request.onerror = () => reject(request.error ?? new Error('No storage.'))
  }).catch((error: unknown) => {
    database = null
    throw error
  })
  return database
}

/** Resolves when it is written, not just asked for. */
async function run<T>(store: string, mode: IDBTransactionMode, ask: (store: IDBObjectStore) => IDBRequest<T>): Promise<T> {
  const transaction = (await open()).transaction(store, mode)
  const request = ask(transaction.objectStore(store))
  return new Promise<T>((resolve, reject) => {
    transaction.oncomplete = () => resolve(request.result)
    transaction.onerror = () => reject(transaction.error ?? new Error('Not stored.'))
    transaction.onabort = () => reject(transaction.error ?? new Error('Not stored.'))
  })
}

export async function keep(key: string, value: unknown): Promise<void> {
  await run(KEPT, 'readwrite', (store) => store.put({ value, at: Date.now() }, key)).catch(() => null)
}

export async function recall<T>(key: string): Promise<Kept<T> | null> {
  const kept = await run<Kept<T> | undefined>(KEPT, 'readonly', (store) => store.get(key)).catch(() => undefined)
  return kept === undefined || Date.now() - kept.at > MAX_AGE_MS ? null : kept
}

/** The figures leave with the session; what is waiting to be sent stays for when its owner comes back. */
export async function forgetKept(): Promise<void> {
  await run(KEPT, 'readwrite', (store) => store.clear()).catch(() => null)
}

/** Whoever signed in last on this device. The data of somebody else leaves first. */
export async function keepSession(me: Me): Promise<void> {
  const previous = await recall<Me>(SESSION)
  if (previous !== null && previous.value.id !== me.id) await forgetKept()
  await keep(SESSION, me)
}

export const recallSession = () => recall<Me>(SESSION)

/** This one does fail when it cannot be stored: the person has to know that the expense was not saved. */
export async function addToQueue(item: PendingExpense): Promise<void> {
  await run(QUEUE, 'readwrite', (store) => store.put(item))
  // Asks the browser not to clean this up when it needs space.
  void navigator.storage?.persist?.().catch(() => false)
}

export async function removeFromQueue(uuid: string): Promise<void> {
  await run(QUEUE, 'readwrite', (store) => store.delete(uuid)).catch(() => null)
}

export async function queueOf(userId: number): Promise<PendingExpense[]> {
  const items = await run<PendingExpense[]>(QUEUE, 'readonly', (store) => store.getAll()).catch(() => [])
  return items.filter((item) => item.user_id === userId).sort((a, b) => a.at - b.at)
}

export async function clearQueueOf(userId: number): Promise<void> {
  for (const { uuid } of await queueOf(userId)) await removeFromQueue(uuid)
}
