import { useState } from 'react'
import type { WishItem } from '../lib/types'
import { isReady, pauseText } from '../lib/wishes'
import { useUi } from '../state/ui'
import { Money } from './Money'
import { Row, RowText } from './rows'

/** One thing to decide, with how much of its 24 hours is left. */
export function WishRow({ wish }: { wish: WishItem }) {
  const { open } = useUi()
  const [now] = useState(() => Date.now())
  return (
    <Row onClick={() => open({ kind: 'wish', wish })}>
      <RowText title={wish.description} sub={pauseText(wish, now)} />
      <span className="row-amount">
        <Money cents={wish.amount_cents} tone="muted" />
        {isReady(wish, now) && <span className="row-action">Decidir</span>}
      </span>
    </Row>
  )
}
