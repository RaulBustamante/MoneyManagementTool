import type { ReactNode } from 'react'
import { useUi, type SheetRequest } from '../state/ui'
import { AccountSheet } from './AccountSheet'
import { AffordSheet } from './AffordSheet'
import { AllocateSheet, AllocationRulesSheet, BusinessSplitSheet } from './AllocationSheets'
import { BenefitSheet } from './BenefitSheet'
import { BreakdownSheet } from './BreakdownSheet'
import { BusinessRecordSheet } from './BusinessRecordSheet'
import { CategorySheet } from './CategorySheet'
import { ClientSheet } from './ClientSheet'
import { CommitmentSheet } from './CommitmentSheet'
import { DebtPaymentSheet } from './DebtPaymentSheet'
import { DebtSheet } from './DebtSheet'
import { EnvelopeSheet } from './EnvelopeSheet'
import { EraseExamplesSheet } from './ExampleSheet'
import { IncomeTaxSheet, RateSheet, TaxesSheet } from './SmallSheets'
import { MovementSheet } from './MovementSheet'
import { MovePaydaySheet, PayScheduleSheet, PaydaySheet } from './PaySheets'
import { OwnerTransferSheet } from './OwnerTransferSheet'
import { PendingSheet } from './PendingSheet'
import { ReconcileSheet } from './ReconcileSheet'
import { RecordSheet } from './RecordSheet'
import { StatementSheet } from './StatementSheet'
import { DebtReviewSheet, ValuationSheet, WealthGoalSheet } from './WealthSheets'
import { WeekSheet } from './WeekSheet'
import { WishSheet } from './WishSheet'

export function SheetHost() {
  const { sheet } = useUi()
  return sheet === null ? null : <div key={sheet.id}>{content(sheet.request)}</div>
}

function content(request: SheetRequest): ReactNode {
  switch (request.kind) {
    case 'breakdown': return <BreakdownSheet />
    case 'record': return <RecordSheet payment={request.payment} movement={request.movement} wish={request.wish} />
    case 'afford': return <AffordSheet />
    case 'debtPayment': return <DebtPaymentSheet debtId={request.debtId} payment={request.payment} />
    case 'payday': return <PaydaySheet />
    case 'paySchedule': return <PayScheduleSheet />
    case 'movePayday': return <MovePaydaySheet />
    case 'commitment': return <CommitmentSheet commitment={request.commitment} />
    case 'account': return <AccountSheet account={request.account} reserve={request.reserve} longTerm={request.longTerm} />
    case 'reconcile': return <ReconcileSheet account={request.account} owed={request.owed} target={request.target} />
    case 'debt': return <DebtSheet debt={request.debt} />
    case 'statement': return <StatementSheet debt={request.debt} statement={request.statement} />
    case 'envelope': return <EnvelopeSheet envelope={request.envelope} />
    case 'category': return <CategorySheet category={request.category} />
    case 'client': return <ClientSheet client={request.client} />
    case 'valuation': return <ValuationSheet investment={request.investment} />
    case 'wealthGoal': return <WealthGoalSheet goal={request.goal} />
    case 'debtReview': return <DebtReviewSheet debt={request.debt} />
    case 'benefit': return <BenefitSheet benefit={request.benefit} />
    case 'wish': return <WishSheet wish={request.wish} />
    case 'pending': return <PendingSheet item={request.item} />
    case 'rate': return <RateSheet />
    case 'incomeTax': return <IncomeTaxSheet />
    case 'allocate': return <AllocateSheet />
    case 'allocationRules': return <AllocationRulesSheet />
    case 'businessSplit': return <BusinessSplitSheet />
    case 'movement': return <MovementSheet movement={request.movement} />
    case 'week': return <WeekSheet week={request.week} />
    case 'businessRecord': return <BusinessRecordSheet mode={request.mode} payment={request.payment} />
    case 'taxes': return <TaxesSheet />
    case 'ownerTransfer': return <OwnerTransferSheet mode={request.mode} />
    case 'eraseExamples': return <EraseExamplesSheet />
  }
}
