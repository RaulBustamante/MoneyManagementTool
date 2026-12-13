import { navigate } from '../lib/router'
import { Icon } from './Icon'
import { currentSection, SECTIONS, useMenu } from './sections'

export function TabBar({ path }: { path: string }) {
  const { record, canRecord } = useMenu()
  const current = currentSection(path)
  const tab = ({ path: to, label, icon }: (typeof SECTIONS)[number]) => (
    <button key={to} className="tab" type="button" aria-current={current === to ? 'page' : undefined} onClick={() => navigate(to)}>
      <Icon name={icon} />{label}
    </button>
  )

  return (
    <nav className="tabbar" aria-label="Secciones">
      {SECTIONS.slice(0, 2).map(tab)}
      <button className="tab tab-add" type="button" disabled={!canRecord} onClick={record}>
        <span className="tab-add-circle"><Icon name="plus" /></span>Registrar
      </button>
      {SECTIONS.slice(2).map(tab)}
    </nav>
  )
}
