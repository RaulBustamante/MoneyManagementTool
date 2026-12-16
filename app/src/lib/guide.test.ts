import { describe, expect, it } from 'vitest'
import ledgerModel from '../../../api/app/Models/Ledger.php?raw'
import serverConfig from '../../../api/config/solvencia.php?raw'
import { FIRST_WEEK, PLACES, TOPICS, nextTopic, topicBySlug, type GuideBlock } from './guide'
import { LEVELS } from './levels'
import { CONDITIONS } from './wealth'

const blocks = TOPICS.flatMap((topic) => topic.blocks)
const ofKind = <K extends GuideBlock['kind']>(kind: K) => blocks.filter((block): block is Extract<GuideBlock, { kind: K }> => block.kind === kind)

describe('the guide (GUI-01)', () => {
  it('has one page per topic, each with an address of its own', () => {
    const slugs = TOPICS.map((topic) => topic.slug)
    expect(new Set(slugs).size).toBe(slugs.length)
    slugs.forEach((slug) => expect(slug).toMatch(/^[a-z]+$/))
    expect(topicBySlug('cierre')?.title).toBe('El cierre del jueves')
    expect(nextTopic('foto')?.slug).toBe('libre')
    expect(nextTopic(TOPICS[TOPICS.length - 1].slug)).toBeUndefined()
  })

  it('adds up every example to the peso, as a statement would', () => {
    for (const example of ofKind('example')) {
      expect(example.lines.reduce((sum, line) => sum + line.cents, 0), example.title).toBe(example.total.cents)
    }
  })

  it('splits every whole into exactly 100 %', () => {
    ofKind('split').forEach((split) => expect(split.parts.reduce((sum, part) => sum + part.percent, 0), split.title).toBe(100))
    for (const splits of ofKind('splits')) {
      splits.rows.forEach((row) => {
        expect(row.percents).toHaveLength(splits.legend.length)
        expect(row.percents.reduce((sum, percent) => sum + percent, 0), row.label).toBe(100)
      })
    }
  })

  it('suggests for each level the same shares the server applies', () => {
    const levels = [...serverConfig.matchAll(/(\d) => \['debt_extra' => (\d+), 'reserve_transfer' => (\d+), 'weekly_cap' => (\d+), 'charity' => (\d+), 'keep_free' => (\d+)\]/g)]
    expect(levels).toHaveLength(4)
    const [table] = ofKind('splits')
    expect(table.rows.map((row) => row.percents)).toEqual(levels.map((match) => match.slice(2).map((bp) => Number(bp) / 100)))

    const level3 = ofKind('split').find((split) => split.title.includes('nivel 3'))
    expect(level3?.parts.map((part) => part.percent)).toEqual(table.rows[2].percents)
  })

  it('splits a business pay with the rules a new business starts with', () => {
    const start = (field: string) => Number(new RegExp(`'${field}' => (\\d+)`).exec(ledgerModel)?.[1]) / 100
    const business = ofKind('split').find((split) => split.title === 'Reglas sugeridas del negocio')
    expect(business?.parts.map((part) => part.percent)).toEqual([start('owner_draw_bp'), start('profit_bp'), 100 - start('owner_draw_bp') - start('profit_bp')])
    expect(ofKind('example').find((example) => example.title.includes('$11,600'))?.lines[2].detail).toContain(`${start('income_tax_bp')} %`)
    expect(serverConfig).toContain("'expensive_cat' => 30,")
  })

  it('names the levels and their exits as the app measures them', () => {
    const [ladder] = ofKind('ladder')
    expect(ladder.items.map(({ name, exit }) => ({ name, exit }))).toEqual(LEVELS)
  })

  it('asks the same four conditions of a positive debt as the app', () => {
    const conditions = ofKind('steps').find((steps) => steps.title.includes('deuda positiva'))
    expect(conditions?.items.map((item) => item.text)).toEqual(CONDITIONS.map((condition) => condition.text))
  })

  it('draws each healthy range inside its scale', () => {
    for (const range of ofKind('ranges').flatMap((block) => block.items)) {
      expect(range.from, range.label).toBeGreaterThanOrEqual(0)
      expect(range.to, range.label).toBeGreaterThan(range.from)
      expect(range.to, range.label).toBeLessThanOrEqual(range.max)
    }
  })

  it('writes without long dashes, as the rest of the app', () => {
    expect(JSON.stringify([TOPICS, FIRST_WEEK, PLACES])).not.toMatch(/—|--/)
  })
})
