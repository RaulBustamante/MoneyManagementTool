/** Pure parts of the notices (AVI-01 to AVI-05); what talks to the browser is in push.ts. */

export interface Notices {
  /** Public key of the server; null while it cannot send any. */
  push_key: string | null
  email_available: boolean
  daily_reminder: boolean
  /** Hour of the person, "18:00". */
  daily_reminder_at: string
  notices_by_email: boolean
}

export type PushSupport = 'ready' | 'install' | 'unsupported'

/** On iPhone and iPad the notices only exist once the app is on the home screen (D-09). */
export function supportOf(browser: { hasPush: boolean; isApplePhone: boolean; isInstalled: boolean }): PushSupport {
  if (browser.hasPush) return 'ready'
  return browser.isApplePhone && !browser.isInstalled ? 'install' : 'unsupported'
}

/** The browser wants the key as bytes; it travels as base64url. */
export function bytesOf(key: string): Uint8Array<ArrayBuffer> {
  const text = atob(key.replaceAll('-', '+').replaceAll('_', '/').padEnd(Math.ceil(key.length / 4) * 4, '='))
  const bytes = new Uint8Array(text.length)
  for (let i = 0; i < text.length; i += 1) bytes[i] = text.charCodeAt(i)
  return bytes
}

/** "18:30" is "6:30 p.m." */
export function hourText(hour: string): string {
  const [hours, minutes] = hour.split(':').map(Number)
  return `${hours % 12 === 0 ? 12 : hours % 12}:${String(minutes).padStart(2, '0')} ${hours < 12 ? 'a.m.' : 'p.m.'}`
}

/** Every half hour while notices are allowed, plus the current one if it is a different minute. */
export function reminderHours(current: string): string[] {
  const hours = Array.from({ length: 25 }, (_, i) => `${String(9 + Math.floor(i / 2)).padStart(2, '0')}:${i % 2 === 0 ? '00' : '30'}`)
  return hours.includes(current) ? hours : [...hours, current].sort()
}
