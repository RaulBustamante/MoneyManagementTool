import { useState } from 'react'
import { connectionText } from '../lib/connection'
import { navigate } from '../lib/router'
import { useLedgerState } from '../state/ledger'

/** OFF-01, OFF-02: what is being seen and what is still on its way. */
export function ConnectionNote() {
  const { connection } = useLedgerState()
  const [openedAt] = useState(() => Date.now())
  const refused = connection.pending.filter((item) => item.failure !== null).length
  const text = connectionText({ ...connection, waiting: connection.pending.length - refused }, Math.max(openedAt, connection.at ?? 0))
  if (text === null && refused === 0) return null

  return (
    <div className="connection" role="status">
      {text !== null && <p>{text}</p>}
      {refused > 0 && (
        <p><span className="is-faltante">{refused === 1 ? '1 gasto no se pudo guardar.' : `${refused} gastos no se pudieron guardar.`}</span> <button className="link" type="button" onClick={() => navigate('/movimientos')}>Revisar</button></p>
      )}
    </div>
  )
}
