const KEY = 'solvencia.snapshot-later'

/** Only for this visit: the next time the app opens it offers to finish again. */
export function isSnapshotPostponed(): boolean {
  return sessionStorage.getItem(KEY) !== null
}

export function postponeSnapshot(): void {
  sessionStorage.setItem(KEY, '1')
}
