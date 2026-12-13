import { useOverview } from '../state/ledger'
import { BusinessToday } from './today/BusinessToday'
import { PersonalToday } from './today/PersonalToday'

export function Today() {
  const { overview } = useOverview()
  return overview.business === null ? <PersonalToday /> : <BusinessToday business={overview.business} />
}
