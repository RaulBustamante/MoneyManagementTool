/**
 * Builds the printed manual (public/manual-solvencia.pdf) from the same content as the guide inside the
 * app (src/lib/guide.ts), so both always say the same thing. Run it after changing the guide:
 *
 *   npm run manual
 *
 * It needs Node 23.6 or newer (it reads the TypeScript data as it is) and Edge or Chrome to print. Set
 * BROWSER to the browser's path when it is not in the usual place.
 */
import { spawnSync } from 'node:child_process'
import { existsSync, mkdirSync, mkdtempSync, rmSync, statSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { dirname, join } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'
import { ICON_PATHS } from '../src/components/iconPaths.ts'
import { CYCLE, DISCLAIMER, FIRST_WEEK, GUIDE_LEAD, PLACES, TOPICS } from '../src/lib/guide.ts'

const APP = join(dirname(fileURLToPath(import.meta.url)), '..')
const OUT = join(APP, 'public', 'manual-solvencia.pdf')
const EDITION = 'Diciembre de 2026'

const pesos = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 })
const money = (cents) => pesos.format(cents / 100)
const esc = (text) => String(text).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;')
const icon = (name, size = 18) => `<svg class="icon" width="${size}" height="${size}" viewBox="0 0 24 24" aria-hidden="true">${ICON_PATHS[name].map((d) => `<path d="${d}"/>`).join('')}</svg>`

function shareBar(percents) {
  return `<div class="share-bar">${percents.map((percent, index) => (percent > 0 ? `<span class="share-${index + 1}" style="width:${percent}%"></span>` : '')).join('')}</div>`
}

function block(item) {
  switch (item.kind) {
    case 'steps':
      return `<section class="block"><h3>${esc(item.title)}</h3><ol class="steps">${item.items.map((step) => `<li><strong>${esc(step.title)}</strong><span>${esc(step.text)}</span></li>`).join('')}</ol></section>`
    case 'example':
      return `<section class="block example"><h3>${esc(item.title)}</h3><ul class="statement">${item.lines.map((line) => `<li><span>${esc(line.label)}${line.detail ? `<em>${esc(line.detail)}</em>` : ''}</span><b class="num">${line.cents < 0 ? '−' : ''}${money(Math.abs(line.cents))}</b></li>`).join('')}<li class="total"><span>${esc(item.total.label)}</span><b class="num">${money(item.total.cents)}</b></li></ul>${item.note ? `<p class="note">${esc(item.note)}</p>` : ''}</section>`
    case 'split':
      return `<section class="block"><h3>${esc(item.title)}</h3>${shareBar(item.parts.map((part) => part.percent))}<ul class="legend">${item.parts.map((part, index) => `<li><i class="swatch share-${index + 1}"></i><span>${esc(part.label)}${part.detail ? `<em>${esc(part.detail)}</em>` : ''}</span><b class="num">${part.percent} %${item.baseCents === undefined ? '' : `<em>${money(Math.round((item.baseCents * part.percent) / 100))}</em>`}</b></li>`).join('')}</ul>${item.note ? `<p class="note">${esc(item.note)}</p>` : ''}</section>`
    case 'splits':
      return `<section class="block"><h3>${esc(item.title)}</h3><ul class="key">${item.legend.map((name, index) => `<li><i class="swatch share-${index + 1}"></i>${esc(name)}</li>`).join('')}</ul><ul class="share-rows">${item.rows.map((row) => `<li><strong>${esc(row.label)}</strong>${shareBar(row.percents)}<span class="row-text">${row.percents.map((percent, index) => `${esc(item.legend[index])}&nbsp;${percent}&nbsp;%`).join(' · ')}</span></li>`).join('')}</ul>${item.note ? `<p class="note">${esc(item.note)}</p>` : ''}</section>`
    case 'ranges':
      return `<section class="block"><h3>${esc(item.title)}</h3><ul class="ranges">${item.items.map((range) => {
        const at = (value) => `${(value / range.max) * 100}%`
        const edge = range.to === range.max ? range.from : range.to
        return `<li><p class="range-head"><strong>${esc(range.label)}</strong><span>Sano: ${esc(range.healthy)}</span></p><div class="track"><span class="band" style="left:${at(range.from)};width:${at(range.to - range.from)}"></span></div><p class="scale num"><span>0</span><span class="edge" style="left:${at(edge)}">${edge}</span><span>${range.max} ${range.unit}</span></p><p class="formula">${esc(range.formula)}</p></li>`
      }).join('')}</ul></section>`
    case 'tips':
      return `<section class="block"><h3>${esc(item.title)}</h3><ul class="tips is-${item.tone}">${item.items.map((text) => `<li>${icon(item.tone === 'do' ? 'check' : 'x', 14)}<span>${esc(text)}</span></li>`).join('')}</ul></section>`
    case 'scenarios':
      return `<section class="scenarios">${item.items.map((scenario) => `<article class="scenario"><h3>${esc(scenario.situation)}</h3><p class="answer">${esc(scenario.answer)}</p><ol>${scenario.steps.map((step) => `<li>${esc(step)}</li>`).join('')}</ol></article>`).join('')}</section>`
    case 'callout':
      return `<p class="callout tone-${item.tone}">${esc(item.text)}</p>`
    case 'ladder':
      return `<section class="block"><ol class="ladder">${item.items.map((level, index) => `<li><span class="index">${index + 1}</span><div><strong>${esc(level.name)}</strong><p><b>Sales cuando:</b> ${esc(level.exit)}</p><p><b>Qué haces:</b> ${esc(level.doing)}</p></div></li>`).join('')}</ol></section>`
    case 'compare':
      return `<section class="block"><h3>${esc(item.title)}</h3><div class="compare">${item.items.map((option) => `<div class="panel"><strong>${esc(option.name)}</strong><p>${esc(option.text)}</p><p class="best">${esc(option.best)}</p></div>`).join('')}</div></section>`
    case 'screen':
      return phone(item.caption, item.before, item.cents, item.tone, item.after)
    case 'defs':
      return `<section class="block"><h3>${esc(item.title)}</h3><dl class="defs">${item.items.map((def) => `<div><dt>${esc(def.term)}</dt><dd>${esc(def.text)}</dd></div>`).join('')}</dl></section>`
    default:
      throw new Error(`The manual does not know how to draw "${item.kind}".`)
  }
}

/** A figure as the app shows it, inside a sentence, on a small screen with the tab bar. */
function phone(caption, before, cents, tone, after) {
  const tabs = [['home', 'Hoy'], ['list', 'Movimientos'], ['plus', 'Registrar'], ['calendar', 'Compromisos'], ['steps', 'Plan']]
  return `<figure class="phone"><figcaption>${esc(caption)}</figcaption><div class="screen"><p class="line">${esc(before)}</p><p class="amount num is-${tone}">${money(cents)}</p><p class="line">${esc(after)}</p></div><div class="tabbar">${tabs.map(([name, label]) => `<span class="${name === 'plus' ? 'add' : ''}">${icon(name, name === 'plus' ? 14 : 16)}${label}</span>`).join('')}</div></figure>`
}

const cover = `
<section class="cover">
  <p class="brand">Solvencia</p>
  <h1>Manual de uso</h1>
  <p class="lead">${esc(GUIDE_LEAD)}</p>
  <div class="cover-grid">
    ${phone('Así se ve Hoy', 'Te quedan', 122_000, 'libre', 'libres hasta el jueves 17.')}
    <div>
      <h3>Tu semana en Solvencia</h3>
      <ol class="cycle">${CYCLE.map((step) => `<li><span class="when">${esc(step.when)}</span><strong>${esc(step.phase)}</strong><span>${esc(step.text)}</span></li>`).join('')}</ol>
    </div>
  </div>
  <p class="edition">${EDITION}. La misma guía está dentro de la app: menú Guía en la PC, o el ícono del libro arriba en el celular.</p>
</section>`

const start = `
<section class="topic">
  <p class="kicker">Antes de empezar</p>
  <h2>Cómo empezar y dónde está cada cosa</h2>
  <div class="flow">${block(FIRST_WEEK)}${block(PLACES)}</div>
  <section class="block"><h3>Temas de este manual</h3><ol class="contents">${TOPICS.map((topic) => `<li><strong>${esc(topic.title)}</strong><span>${esc(topic.question)}</span></li>`).join('')}</ol></section>
</section>`

const topics = TOPICS.map((topic, index) => `
<section class="topic">
  <p class="kicker">Tema ${index + 1} de ${TOPICS.length} · ${esc(topic.question)}</p>
  <h2>${esc(topic.title)}</h2>
  <p class="lead">${esc(topic.lead)}</p>
  <div class="flow">${topic.blocks.filter((item) => item.kind !== 'callout' || item.text !== DISCLAIMER).map(block).join('\n')}</div>
</section>`).join('\n')

const closing = `<p class="disclaimer">${esc(DISCLAIMER)}</p>`

const css = `
@page { size: letter; margin: 0.6in 0.65in 0.75in; @bottom-left { content: "Solvencia · Manual de uso"; font: 500 8pt system-ui, "Segoe UI", sans-serif; color: oklch(0.47 0.008 160); } @bottom-right { content: counter(page) " de " counter(pages); font: 500 8pt system-ui, "Segoe UI", sans-serif; color: oklch(0.47 0.008 160); } }
@page :first { @bottom-left { content: none; } @bottom-right { content: none; } }
:root {
  --ink: oklch(0.18 0.006 160); --muted: oklch(0.47 0.008 160); --hairline: oklch(0.9 0.004 160); --bg: oklch(1 0 0);
  --surface: oklch(0.968 0.004 160); --surface-2: oklch(0.935 0.005 160);
  --libre: oklch(0.45 0.105 160); --libre-soft: oklch(0.95 0.03 160);
  --comprometido: oklch(0.53 0.115 65); --comprometido-soft: oklch(0.965 0.03 80);
  --faltante: oklch(0.46 0.165 28); --faltante-soft: oklch(0.96 0.025 28);
  --brand: oklch(0.42 0.075 212); --brand-soft: oklch(0.95 0.022 212);
  --data-1: oklch(0.4 0.075 212); --data-2: oklch(0.53 0.09 205); --data-3: oklch(0.65 0.095 190); --data-4: oklch(0.77 0.08 178); --data-5: oklch(0.87 0.05 170);
  --hero-bg: oklch(0.38 0.07 212); --hero-glow: oklch(0.48 0.1 172); --hero-ink: oklch(0.995 0.003 212); --hero-muted: oklch(0.93 0.02 212);
}
* { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
html { font: 9.6pt/1.4 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; color: var(--ink); background: var(--bg); }
body { margin: 0; }
h1, h2, h3 { margin: 0; text-wrap: balance; }
p { margin: 0; }
em { font-style: normal; }
.num { font-variant-numeric: tabular-nums; white-space: nowrap; }
.icon { fill: none; stroke: currentColor; stroke-width: 1.75; stroke-linecap: round; stroke-linejoin: round; flex: none; }
.is-libre { color: var(--libre); } .is-comprometido { color: var(--comprometido); } .is-faltante { color: var(--faltante); }

.cover { break-after: page; padding-top: 0.4in; }
.brand { font-size: 13pt; font-weight: 700; letter-spacing: -0.01em; color: var(--brand); }
.cover h1 { margin-top: 6pt; font-size: 40pt; line-height: 1.02; letter-spacing: -0.03em; }
.cover .lead { max-width: 5.2in; margin-top: 12pt; font-size: 13pt; color: var(--muted); }
.cover-grid { display: grid; grid-template-columns: 2.7in 1fr; gap: 0.4in; align-items: start; margin-top: 0.45in; }
.cover h3 { font-size: 12pt; margin-bottom: 8pt; }
.cycle { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 6pt; counter-reset: fase; }
.cycle li { display: grid; gap: 1pt; padding: 8pt 10pt 10pt; border-radius: 10px; background: var(--surface); counter-increment: fase; }
.cycle .when { color: var(--muted); font-size: 8pt; font-weight: 500; }
.cycle strong { font-size: 12pt; }
.cycle strong::before { content: counter(fase) " "; color: var(--brand); }
.cycle li > span:last-child { color: var(--muted); font-size: 8.5pt; }
.edition { margin-top: 0.5in; padding-top: 10pt; border-top: 1px solid var(--hairline); color: var(--muted); font-size: 9pt; max-width: 5.6in; }

.phone { margin: 0; break-inside: avoid; }
.phone figcaption { color: var(--muted); font-size: 8.5pt; font-weight: 600; margin-bottom: 6pt; }
.phone .screen { padding: 18pt 16pt 22pt; border-radius: 14px 14px 0 0; background: radial-gradient(130% 120% at 100% 0%, var(--hero-glow) 0%, transparent 62%), var(--hero-bg); }
.phone .line { font-size: 12pt; font-weight: 500; color: var(--hero-muted); }
.phone .amount { font-size: 30pt; font-weight: 700; line-height: 1.05; letter-spacing: -0.03em; margin: 2pt 0; color: var(--hero-ink); }
.tabbar { display: grid; grid-template-columns: repeat(5, 1fr); padding: 7pt 4pt 8pt; border-radius: 0 0 14px 14px; background: var(--surface-2); }
.tabbar span { display: grid; justify-items: center; gap: 2pt; font-size: 6pt; color: var(--muted); }
.tabbar .add .icon { width: 20px; height: 20px; padding: 3px; border-radius: 999px; background: var(--brand); color: var(--bg); }
.tabbar span:first-child { color: var(--brand); font-weight: 600; }
.block + .phone, .callout + .phone { margin-top: 14pt; }

.topic { break-before: page; }
.kicker { color: var(--brand); font-size: 9pt; font-weight: 600; }
.topic h2 { margin-top: 3pt; font-size: 20pt; letter-spacing: -0.02em; line-height: 1.12; }
.topic > .lead { margin-top: 5pt; max-width: 6.2in; font-size: 10.5pt; color: var(--muted); }
.block { margin-top: 16pt; }
/* Two columns per topic, so each one fits in about a page; a list may continue in the next column, an item never splits. */
.flow { columns: 2; column-gap: 0.32in; margin-top: 14pt; }
.flow > * { margin: 0 0 11pt; }
.flow h3 { break-after: avoid; }
.flow li, .flow .defs > div, .example, .callout, .phone, .compare .panel, .scenario, .range-head { break-inside: avoid; }
.flow .compare, .flow .defs { grid-template-columns: 1fr; gap: 8pt; }
.flow .scenarios { display: block; }
.flow .scenario { margin-bottom: 7pt; }
.block h3 { font-size: 12pt; margin-bottom: 6pt; }
.note { margin-top: 6pt; color: var(--muted); font-size: 9pt; }

.steps { list-style: none; margin: 0; padding: 0; counter-reset: paso; }
.steps li { position: relative; display: grid; padding: 5pt 0 5pt 28pt; border-bottom: 1px solid var(--hairline); counter-increment: paso; }
.steps li:last-child { border-bottom: 0; }
.steps li::before { content: counter(paso); position: absolute; left: 0; top: 5pt; display: grid; place-items: center; width: 20pt; height: 20pt; border-radius: 999px; background: var(--brand-soft); color: var(--brand); font-size: 9pt; font-weight: 700; }
.steps strong { font-weight: 600; }
.steps span { color: var(--muted); font-size: 9pt; }

.example { padding: 12pt 14pt; border-radius: 12px; background: var(--surface); }
.statement { list-style: none; margin: 0; padding: 0; }
.statement li { display: flex; justify-content: space-between; gap: 12pt; padding: 6pt 0; border-bottom: 1px solid var(--hairline); }
.statement li em { display: block; color: var(--muted); font-size: 8.5pt; }
.statement .total { border-bottom: 0; border-top: 2px solid var(--ink); margin-top: 2pt; padding-top: 8pt; font-size: 12pt; font-weight: 700; }

.share-bar { display: flex; height: 12px; border-radius: 999px; overflow: hidden; background: var(--surface-2); }
.share-bar span { height: 100%; border-right: 2px solid var(--bg); }
.share-bar span:last-child { border-right: 0; }
.share-1 { background: var(--data-1); }
.share-2 { background: var(--data-2); }
.share-3 { background: var(--data-3); }
.share-4 { background: var(--data-4); }
.share-5 { background: var(--data-5); }
.swatch { display: inline-block; width: 9pt; height: 9pt; border-radius: 2px; flex: none; }
.legend { list-style: none; margin: 6pt 0 0; padding: 0; }
.legend li { display: grid; grid-template-columns: 9pt 1fr auto; gap: 8pt; align-items: center; padding: 3pt 0; border-bottom: 1px solid var(--hairline); }
.legend li:last-child { border-bottom: 0; }
.legend em { display: block; color: var(--muted); font-size: 8.5pt; font-weight: 500; text-align: inherit; }
.legend b { text-align: right; }
.key { list-style: none; margin: 0 0 8pt; padding: 0; display: flex; flex-wrap: wrap; gap: 4pt 12pt; font-size: 8.5pt; }
.key li { display: inline-flex; align-items: center; gap: 5pt; }
.share-rows { list-style: none; margin: 0; padding: 0; display: grid; gap: 9pt; }
.share-rows strong { display: block; margin-bottom: 3pt; font-size: 9.5pt; }
.row-text { display: block; margin-top: 3pt; color: var(--muted); font-size: 8.5pt; }

.ranges { list-style: none; margin: 0; padding: 0; display: grid; gap: 11pt; }
.range-head { display: flex; justify-content: space-between; gap: 2pt 10pt; flex-wrap: wrap; margin-bottom: 4pt; }
.range-head span { color: var(--libre); font-size: 9pt; font-weight: 600; }
.track { position: relative; height: 8px; border-radius: 999px; background: var(--surface-2); }
.band { position: absolute; top: 0; bottom: 0; border-radius: 999px; background: var(--libre); }
.scale { position: relative; display: flex; justify-content: space-between; margin-top: 2pt; color: var(--muted); font-size: 7.5pt; }
.scale .edge { position: absolute; transform: translateX(-50%); }
.formula { margin-top: 2pt; color: var(--muted); font-size: 8.5pt; }

.tips { list-style: none; margin: 0; padding: 0; display: grid; gap: 4pt; }
.tips li { display: grid; grid-template-columns: 14px 1fr; gap: 8pt; align-items: start; }
.tips .icon { margin-top: 2px; stroke-width: 2.4; }
.tips.is-do .icon { color: var(--libre); }
.tips.is-avoid .icon { color: var(--faltante); }

.scenarios { display: grid; grid-template-columns: 1fr 1fr; gap: 10pt; margin-top: 16pt; }
.scenario { padding: 9pt 11pt; border-radius: 12px; background: var(--surface); break-inside: avoid; }
.scenario h3 { font-size: 10.5pt; }
.scenario .answer { margin-top: 2pt; color: var(--muted); font-weight: 600; font-size: 9pt; }
.scenario ol { margin: 5pt 0 0; padding-left: 14pt; display: grid; gap: 2pt; font-size: 8.8pt; }

.callout { margin-top: 16pt; padding: 10pt 12pt; border-radius: 12px; break-inside: avoid; }
.callout.tone-libre { background: var(--libre-soft); }
.callout.tone-comprometido { background: var(--comprometido-soft); }
.callout.tone-faltante { background: var(--faltante-soft); }

.ladder { list-style: none; margin: 0; padding: 0; }
.ladder li { display: grid; grid-template-columns: 22pt 1fr; gap: 10pt; padding: 7pt 0; border-bottom: 1px solid var(--hairline); break-inside: avoid; }
.ladder li:last-child { border-bottom: 0; }
.ladder .index { display: grid; place-items: center; width: 22pt; height: 22pt; border-radius: 999px; background: var(--brand); color: var(--bg); font-weight: 700; font-size: 9.5pt; }
.ladder strong { font-size: 11pt; }
.ladder p { margin-top: 2pt; color: var(--muted); font-size: 9pt; }
.ladder p b { color: var(--ink); font-weight: 600; }

.compare { display: grid; grid-template-columns: 1fr 1fr; gap: 10pt; }
.panel { padding: 11pt 12pt; border-radius: 12px; background: var(--surface); }
.panel strong { font-size: 11pt; }
.panel p { margin-top: 3pt; font-size: 9.5pt; }
.panel .best { color: var(--muted); font-weight: 600; }

.defs { margin: 0; display: grid; grid-template-columns: 1fr 1fr; column-gap: 18pt; }
.defs div { padding: 5pt 0; border-bottom: 1px solid var(--hairline); break-inside: avoid; }
.defs dt { font-weight: 600; }
.defs dd { margin: 1pt 0 0; color: var(--muted); font-size: 9pt; }

.contents { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 0 18pt; counter-reset: tema; }
.contents li { display: grid; padding: 5pt 0 5pt 22pt; position: relative; border-bottom: 1px solid var(--hairline); counter-increment: tema; }
.contents li::before { content: counter(tema); position: absolute; left: 0; top: 5pt; color: var(--brand); font-weight: 700; }
.contents span { color: var(--muted); font-size: 8.5pt; }

.disclaimer { margin-top: 22pt; padding-top: 10pt; border-top: 1px solid var(--hairline); color: var(--muted); font-size: 8.5pt; }
`

const html = `<!DOCTYPE html>
<html lang="es-MX">
<head><meta charset="utf-8"><title>Solvencia · Manual de uso</title><style>${css}</style></head>
<body>
${cover}
${start}
${topics}
${closing}
</body>
</html>`

function browser() {
  const candidates = [
    process.env.BROWSER,
    'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
    'C:/Program Files/Google/Chrome/Application/chrome.exe',
    '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    '/usr/bin/google-chrome',
    '/usr/bin/chromium',
  ]
  const found = candidates.find((path) => path !== undefined && existsSync(path))
  if (found === undefined) throw new Error('No Edge or Chrome found: set BROWSER to its path.')
  return found
}

const work = mkdtempSync(join(tmpdir(), 'solvencia-manual-'))
try {
  const page = join(work, 'manual.html')
  writeFileSync(page, html)
  if (process.env.MANUAL_HTML) writeFileSync(process.env.MANUAL_HTML, html) // to look at it in a browser
  mkdirSync(dirname(OUT), { recursive: true })
  rmSync(OUT, { force: true })
  const run = spawnSync(browser(), [
    '--headless', '--disable-gpu', '--no-first-run', `--user-data-dir=${join(work, 'profile')}`,
    '--no-pdf-header-footer', '--print-to-pdf-no-header', `--print-to-pdf=${OUT}`, pathToFileURL(page).href,
  ], { stdio: 'inherit', timeout: 120_000 })
  if (run.status !== 0 || !existsSync(OUT)) throw new Error(`The browser could not print the manual (exit ${run.status}).`)
  console.log(`Manual: ${OUT} (${Math.round(statSync(OUT).size / 1024)} KB)`)
} finally {
  rmSync(work, { recursive: true, force: true })
}
