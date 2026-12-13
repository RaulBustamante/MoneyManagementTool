import { useState } from 'react'

/** Anything that undoes work asks once more, in place. */
export function Remove({ label, confirm, busy, onConfirm }: { label: string; confirm: string; busy: boolean; onConfirm: () => void }) {
  const [isAsking, setAsking] = useState(false)
  return isAsking
    ? <button className="btn btn-danger btn-block" type="button" disabled={busy} onClick={onConfirm}>{confirm}</button>
    : <button className="btn btn-plain btn-block" type="button" disabled={busy} onClick={() => setAsking(true)}>{label}</button>
}
