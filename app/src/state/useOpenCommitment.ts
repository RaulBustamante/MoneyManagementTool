import { useCallback } from 'react'
import { navigate } from '../lib/router'
import type { Commitment } from '../lib/types'
import { useLedgerState } from './ledger'
import { useUi } from './ui'

/** A debt opens its own page; anything else opens ready to be paid (MOT-05). */
export function useOpenCommitment(): (commitment: Commitment) => void {
  const { type } = useLedgerState()
  const { open } = useUi()

  return useCallback((commitment) => {
    if (commitment.debt_id !== null && (commitment.payroll_deducted || !commitment.overdue)) navigate(`/deudas/${commitment.debt_id}`)
    else if (commitment.debt_id !== null) open({ kind: 'debtPayment', payment: commitment })
    else if (type === 'business') open({ kind: 'businessRecord', mode: 'expense', payment: commitment })
    else open({ kind: 'record', payment: commitment })
  }, [type, open])
}
