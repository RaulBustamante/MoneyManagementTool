import { Columns } from '../components/Columns'
import { StatementLine } from '../components/Figures'
import { Icon } from '../components/Icon'
import { InternalLink } from '../components/InternalLink'
import { Money } from '../components/Money'
import { ScreenHead, Section } from '../components/ScreenHead'
import { CYCLE, FIRST_WEEK, GUIDE_LEAD, MANUAL_PATH, PLACES, TOPICS, nextTopic, topicBySlug, type GuideBlock, type GuideTopic } from '../lib/guide'
import { formatMoney } from '../lib/money'
import { useOverview } from '../state/ledger'

/** GUI-01: how to use the app and what to do with the money, inside the app (/guia and /guia/<tema>). */
export function Guide({ path }: { path: string }) {
  const topic = topicBySlug(path.split('/')[2] ?? '')
  return topic === undefined ? <GuideHome /> : <TopicPage key={topic.slug} topic={topic} />
}

function GuideHome() {
  return (
    <>
      <ScreenHead title="Guía">{GUIDE_LEAD}</ScreenHead>
      <Columns
        main={(
          <>
            <Block block={FIRST_WEEK} />
            <Section title="Tu semana en Solvencia">
              <ol className="cycle">
                {CYCLE.map((step) => (
                  <li key={step.phase}>
                    <span className="cycle-when">{step.when}</span>
                    <strong>{step.phase}</strong>
                    <span>{step.text}</span>
                  </li>
                ))}
              </ol>
            </Section>
            <Section title="Temas"><TopicList /></Section>
          </>
        )}
        side={(
          <>
            <Block block={PLACES} />
            <ManualLink />
          </>
        )}
      />
    </>
  )
}

function TopicPage({ topic }: { topic: GuideTopic }) {
  const next = nextTopic(topic.slug)
  return (
    <>
      <ScreenHead title={topic.title} eyebrow={topic.question} back={{ path: '/guia', label: 'Guía' }}>{topic.lead}</ScreenHead>
      <Columns
        main={(
          <>
            {topic.blocks.map((block, index) => <Block key={`${block.kind}-${index}`} block={block} />)}
            {next !== undefined && (
              <InternalLink className="next-topic" path={`/guia/${next.slug}`}>
                <span><span className="next-topic-kicker">Sigue</span>{next.title}</span>
                <Icon name="chevronRight" />
              </InternalLink>
            )}
          </>
        )}
        side={(
          <>
            <Section title="Más temas"><TopicList current={topic.slug} /></Section>
            <ManualLink />
          </>
        )}
      />
    </>
  )
}

function TopicList({ current }: { current?: string }) {
  return (
    <ul className="rows">
      {TOPICS.map((topic) => (
        <li key={topic.slug}>
          <InternalLink className="row topic-row" path={`/guia/${topic.slug}`} isCurrent={topic.slug === current}>
            <span className="row-main">
              <span className="row-title">{topic.title}</span>
              <span className="row-sub">{topic.question}</span>
            </span>
            <Icon name="chevronRight" small />
          </InternalLink>
        </li>
      ))}
    </ul>
  )
}

function ManualLink() {
  return (
    <Section title="Manual en PDF">
      <p className="section-text">La misma guía para imprimir o leer sin abrir la app.</p>
      <div className="head-actions">
        <a className="btn btn-secondary" href={MANUAL_PATH} download="Manual de Solvencia.pdf"><Icon name="download" small />Descargar el manual</a>
      </div>
    </Section>
  )
}

function Block({ block }: { block: GuideBlock }) {
  switch (block.kind) {
    case 'steps':
      return (
        <Section title={block.title}>
          <ol className="onboarding-steps guide-steps">
            {block.items.map((item) => <li key={item.title}><div><strong>{item.title}</strong><span>{item.text}</span></div></li>)}
          </ol>
        </Section>
      )
    case 'example':
      return (
        <Section title={block.title}>
          <ul className="statement">
            {block.lines.map((line) => (
              <StatementLine key={line.label} label={line.label} detail={line.detail} value={<Money cents={Math.abs(line.cents)} sign={line.cents < 0 ? '−' : undefined} />} />
            ))}
            <StatementLine total label={block.total.label} value={<Money cents={block.total.cents} />} />
          </ul>
          {block.note !== undefined && <p className="fine-print">{block.note}</p>}
        </Section>
      )
    case 'split':
      return (
        <Section title={block.title}>
          <ShareBar parts={block.parts.map((part) => ({ label: part.label, percent: part.percent }))} />
          <ul className="share-legend">
            {block.parts.map((part, index) => (
              <li key={part.label}>
                <span className={`swatch share-${index + 1}`} aria-hidden="true" />
                <span className="share-label">{part.label}{part.detail !== undefined && <span className="detail">{part.detail}</span>}</span>
                <span className="share-figures">
                  <span className="num">{part.percent} %</span>
                  {block.baseCents !== undefined && <span className="num share-amount">{formatMoney(Math.round((block.baseCents * part.percent) / 100))}</span>}
                </span>
              </li>
            ))}
          </ul>
          {block.note !== undefined && <p className="fine-print">{block.note}</p>}
        </Section>
      )
    case 'splits':
      return (
        <Section title={block.title}>
          <ul className="share-key" aria-label="Destinos">
            {block.legend.map((name, index) => <li key={name}><span className={`swatch share-${index + 1}`} aria-hidden="true" />{name}</li>)}
          </ul>
          <ul className="share-rows">
            {block.rows.map((row) => (
              <li key={row.label}>
                <p className="share-row-label">{row.label}</p>
                <ShareBar parts={row.percents.map((percent, index) => ({ label: block.legend[index], percent }))} />
                <p className="share-row-text">{row.percents.map((percent, index) => `${block.legend[index]}\u00a0${percent}\u00a0%`).join(' · ')}</p>
              </li>
            ))}
          </ul>
          {block.note !== undefined && <p className="fine-print">{block.note}</p>}
        </Section>
      )
    case 'ranges':
      return (
        <Section title={block.title}>
          <ul className="ranges">
            {block.items.map((item) => {
              const at = (value: number) => `${(value / item.max) * 100}%`
              const edge = item.to === item.max ? item.from : item.to
              return (
                <li key={item.label}>
                  <p className="range-head"><strong>{item.label}</strong><span>Sano: {item.healthy}</span></p>
                  <div className="range-track" role="img" aria-label={`${item.label}. Sano: ${item.healthy}`}>
                    <span className="range-band" style={{ left: at(item.from), width: at(item.to - item.from) }} />
                  </div>
                  <p className="range-scale num" aria-hidden="true">
                    <span>0</span>
                    <span className="range-edge" style={{ left: at(edge) }}>{edge}</span>
                    <span>{item.max} {item.unit}</span>
                  </p>
                  <p className="range-formula">{item.formula}</p>
                </li>
              )
            })}
          </ul>
        </Section>
      )
    case 'tips':
      return (
        <Section title={block.title}>
          <ul className={`tips is-${block.tone}`}>
            {block.items.map((text) => <li key={text}><Icon name={block.tone === 'do' ? 'check' : 'x'} small /><span>{text}</span></li>)}
          </ul>
        </Section>
      )
    case 'scenarios':
      return (
        <Section title={block.title}>
          <div className="scenarios">
            {block.items.map((item) => (
              <details className="scenario" key={item.situation}>
                <summary><span className="scenario-situation">{item.situation}</span><span className="scenario-answer">{item.answer}</span></summary>
                <ol className="scenario-steps">{item.steps.map((step) => <li key={step}>{step}</li>)}</ol>
              </details>
            ))}
          </div>
        </Section>
      )
    case 'callout':
      return <p className={`callout tone-${block.tone}`}>{block.text}</p>
    case 'ladder':
      return <Ladder block={block} />
    case 'compare':
      return (
        <Section title={block.title}>
          <div className="compare">
            {block.items.map((item) => (
              <div className="panel" key={item.name}>
                <h3 className="panel-title">{item.name}</h3>
                <p className="compare-text">{item.text}</p>
                <p className="panel-text"><strong>{item.best}</strong></p>
              </div>
            ))}
          </div>
        </Section>
      )
    case 'screen':
      return (
        <figure className="guide-screen">
          <figcaption className="panel-kicker">{block.caption}</figcaption>
          <div className={block.tone === 'faltante' ? 'hero-card is-short' : 'hero-card'}>
            <p className="hero-line">{block.before}</p>
            <p className="guide-screen-amount num">{formatMoney(block.cents)}</p>
            <p className="hero-line">{block.after}</p>
          </div>
        </figure>
      )
    case 'defs':
      return (
        <Section title={block.title}>
          <dl className="defs">
            {block.items.map((item) => <div key={item.term}><dt>{item.term}</dt><dd>{item.text}</dd></div>)}
          </dl>
        </Section>
      )
  }
}

/** The levels with the person's own one marked. */
function Ladder({ block }: { block: Extract<GuideBlock, { kind: 'ladder' }> }) {
  const { overview } = useOverview()
  const current = overview.level?.current ?? null
  return (
    <Section title={block.title}>
      <ol className="levels guide-levels">
        {block.items.map((item, index) => {
          const number = index + 1
          const state = current === null ? '' : number < current ? ' is-done' : number === current ? ' is-current' : ''
          return (
            <li className={`level${state}`} key={item.name}>
              <span className="level-index">{number}</span>
              <div>
                <p className="level-name">{item.name}{number === current && <> <span className="tag">Vas aquí</span></>}</p>
                <p className="level-exit"><strong>Sales cuando:</strong> {item.exit}</p>
                <p className="level-exit"><strong>Qué haces:</strong> {item.doing}</p>
              </div>
            </li>
          )
        })}
      </ol>
    </Section>
  )
}

function ShareBar({ parts }: { parts: { label: string; percent: number }[] }) {
  return (
    <div className="share-bar" role="img" aria-label={parts.map((part) => `${part.label} ${part.percent} %`).join(', ')}>
      {parts.map((part, index) => part.percent > 0 && <span key={part.label} className={`share-${index + 1}`} style={{ width: `${part.percent}%` }} />)}
    </div>
  )
}
