import { api } from './api'
import { bytesOf, supportOf, type PushSupport } from './notices'

const DEVICES = '/api/push-subscriptions'

export class NoticesBlocked extends Error {}

export function pushSupport(): PushSupport {
  return supportOf({
    hasPush: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
    // An iPad says it is a Mac; only its screen gives it away.
    isApplePhone: /iPhone|iPad|iPod/.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1),
    isInstalled: window.matchMedia('(display-mode: standalone)').matches,
  })
}

/** Permission and address of this device, if it has them. */
export async function currentDevice(): Promise<PushSubscription | null> {
  if (pushSupport() !== 'ready' || Notification.permission !== 'granted') return null
  const worker = await navigator.serviceWorker.getRegistration()
  return (await worker?.pushManager.getSubscription()) ?? null
}

/** Has to start from a tap: the browser asks for permission here. */
export async function connectDevice(key: string): Promise<void> {
  if ((await Notification.requestPermission()) !== 'granted') throw new NoticesBlocked()
  const worker = (await navigator.serviceWorker.getRegistration()) ?? (await navigator.serviceWorker.register('/sw.js'))
  await navigator.serviceWorker.ready
  await (await worker.pushManager.getSubscription())?.unsubscribe() // it could be tied to a key that is no longer used
  const device = await worker.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytesOf(key) })
  await api('POST', DEVICES, device.toJSON())
}

/** The address can change on its own; this way the server always has the good one. */
export async function refreshDevice(): Promise<void> {
  const device = await currentDevice()
  if (device !== null) await api('POST', DEVICES, device.toJSON())
}

export async function disconnectDevice(): Promise<void> {
  const device = await currentDevice()
  if (device === null) return
  await api('DELETE', DEVICES, { endpoint: device.endpoint }).catch(() => null) // without its address the server forgets it in the next notice
  await device.unsubscribe()
}
