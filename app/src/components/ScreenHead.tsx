import type { ReactNode } from 'react'
import { navigate } from '../lib/router'
import { Icon } from './Icon'
import { InternalLink } from './InternalLink'

export function ScreenHead({ title, eyebrow, back, guide, children }: {
  title: string
  eyebrow?: ReactNode
  back?: { path: string; label: string }
  /** The topic of the guide that explains this screen (GUI-02). */
  guide?: string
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
      {guide !== undefined && <InternalLink className="guide-link" path={`/guia/${guide}`}><Icon name="book" small />Cómo funciona</InternalLink>}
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
