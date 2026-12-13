import { Sheet } from '../components/Sheet'
import { Breakdown } from '../screens/today/Breakdown'
import { useOverview } from '../state/ledger'

export function BreakdownSheet() {
  const { overview } = useOverview()
  const { free } = overview
  if (free === null) return null
  return <Sheet title="Cómo salió"><Breakdown free={free} /></Sheet>
}
