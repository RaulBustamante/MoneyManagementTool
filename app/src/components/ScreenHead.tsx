import type { ReactNode } from 'react'
import { navigate } from '../lib/router'
import { Icon } from './Icon'

export function ScreenHead({ title, eyebrow, back, children }: {
  title: string
  eyebrow?: ReactNode
  back?: { path: string; label: string }
  children?: ReactNode
}) {
  return (
    <div className="screen-head">
      {back !== undefined && (
        <button className="back" type="button" onClick={() => navigate(back.path)}><Icon name="chevronLeft" small />{back.label}</button>
      )}
      {eyebrow !== undefined && <p className="eyebrow-line">{eyebrow}</p>}
      <h1 className="screen-title">{title}</h1>
      {children !== undefined && <p className="screen-lead">{children}</p>}
    </div>
  )
}

export function Section({ title, aside, small = false, children }: { title: ReactNode; aside?: ReactNode; small?: boolean; children: ReactNode }) {
  return (
    <section className={small ? 'section section-small' : 'section'}>
      <div className="section-head"><h2 className="section-title">{title}</h2>{aside !== undefined && <span className="section-aside">{aside}</span>}</div>
      {children}
    </section>
  )
}
