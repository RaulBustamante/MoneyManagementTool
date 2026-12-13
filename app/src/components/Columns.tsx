import type { ReactNode } from 'react'

/** Two columns where there is room for both; on the phone, one after the other in the same order. */
export function Columns({ main, side }: { main: ReactNode; side: ReactNode }) {
  return <div className="columns"><div className="column">{main}</div><div className="column">{side}</div></div>
}
