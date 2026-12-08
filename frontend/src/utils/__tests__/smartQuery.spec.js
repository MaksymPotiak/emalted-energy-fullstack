import { describe, expect, it } from 'vitest'
import { highlightParts } from '../highlight'
import { parseQuery, removeFromQuery } from '../smartQuery'

describe('parseQuery', () => {
  it('detects category synonyms and leaves the rest as terms', () => {
    const q = parseQuery('Датчик тиску')
    expect(q.categories).toEqual(['sensor'])
    expect(q.terms).toEqual(['тиску'])
  })

  it.each([
    ['до 5000', null, 5000],
    ['до 5 000 грн', null, 5000],
    ['<5к', null, 5000],
    ['від 10 тис', 10000, null],
    ['10-40к', 10000, 40000],
    ['від 2000 до 20000', 2000, 20000],
    ['привод 15000', null, 15000],
  ])('parses price in "%s"', (input, min, max) => {
    const q = parseQuery(input)
    expect(q.priceMin).toBe(min)
    expect(q.priceMax).toBe(max)
  })

  it('does not read model numbers or units as prices', () => {
    expect(parseQuery('c-210').priceMax).toBeNull()
    expect(parseQuery('7.5 квт').priceMax).toBeNull()
    expect(parseQuery('24').terms).toEqual(['24'])
  })

  it('collects tags, multiple categories and sort intent', () => {
    const q = parseQuery('частотник або контролер opc ua дешеві')
    expect(q.categories).toEqual(['drive', 'plc'])
    expect(q.tags).toEqual(['opcua'])
    expect(q.sort).toBe('price-asc')
    expect(q.terms).toEqual(['або'])
  })

  it('removes a recognised chip from the query text', () => {
    const q = parseQuery('датчик до 5000')
    const price = q.chips.find((c) => c.type === 'price')
    expect(removeFromQuery(q.text, price.source)).toBe('датчик')
  })
})

describe('highlightParts', () => {
  it('marks every case-insensitive match', () => {
    expect(highlightParts('Датчик тиску P-40', ['тиск', 'p-4'])).toEqual([
      { text: 'Датчик ', hit: false },
      { text: 'тиск', hit: true },
      { text: 'у ', hit: false },
      { text: 'P-4', hit: true },
      { text: '0', hit: false },
    ])
  })
})
