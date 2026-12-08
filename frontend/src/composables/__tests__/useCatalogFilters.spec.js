import { describe, expect, it } from 'vitest'
import { ref } from 'vue'
import { useCatalogFilters } from '../useCatalogFilters'

const products = ref([
  { id: '1', name: 'Контролер C-210', category: 'plc', price: 18900 },
  { id: '2', name: 'Контролер C-540', category: 'plc', price: 46500 },
  { id: '3', name: 'Датчик тиску P-40', category: 'sensor', price: 3950 },
])

const ids = (list) => list.map((p) => p.id)

describe('useCatalogFilters', () => {
  it('filters by category', () => {
    const f = useCatalogFilters(products)
    f.category.value = 'sensor'
    expect(ids(f.visibleProducts.value)).toEqual(['3'])
  })

  it('searches by name ignoring case and surrounding spaces', () => {
    const f = useCatalogFilters(products)
    f.query.value = '  КОНТРОЛЕР c-5 '
    expect(ids(f.visibleProducts.value)).toEqual(['2'])
  })

  it('counts matches per category for the current query', () => {
    const f = useCatalogFilters(products)
    f.query.value = 'контролер'
    expect(f.countByCategory.value).toEqual({ all: 2, plc: 2 })
  })

  it('sorts by price without mutating the source', () => {
    const f = useCatalogFilters(products)
    f.sort.value = 'price-asc'
    expect(ids(f.visibleProducts.value)).toEqual(['3', '1', '2'])
    f.sort.value = 'price-desc'
    expect(ids(f.visibleProducts.value)).toEqual(['2', '1', '3'])
    expect(ids(products.value)).toEqual(['1', '2', '3'])
  })

  it('combines smart query, tags and price range', () => {
    const items = ref([
      { id: 'a', name: 'Контролер A', category: 'plc', price: 9000, tags: ['modbus'], specs: [] },
      { id: 'b', name: 'Контролер B', category: 'plc', price: 30000, tags: ['modbus', 'opcua'], specs: [] },
      { id: 'c', name: 'Датчик C', category: 'sensor', price: 3000, tags: [], specs: [] },
    ])
    const f = useCatalogFilters(items)

    f.query.value = 'контролер modbus до 20000'
    expect(ids(f.visibleProducts.value)).toEqual(['a'])

    f.query.value = ''
    f.tags.value = ['opcua']
    expect(ids(f.visibleProducts.value)).toEqual(['b'])
    expect(f.countByTag.value).toEqual({ modbus: 1, opcua: 1 })

    f.tags.value = []
    f.price.value = [1000, 10000]
    expect(ids(f.visibleProducts.value)).toEqual(['a', 'c'])
  })

  it('removes a single active token', () => {
    const f = useCatalogFilters(products)
    f.query.value = 'датчик до 5000'
    const price = f.tokens.value.find((t) => t.chip?.type === 'price')
    f.removeToken(price)
    expect(f.query.value).toBe('датчик')
  })

  it('resets query and category', () => {
    const f = useCatalogFilters(products)
    f.query.value = 'x'
    f.category.value = 'plc'
    expect(f.isFiltered.value).toBe(true)
    f.reset()
    expect(f.isFiltered.value).toBe(false)
    expect(f.visibleProducts.value).toHaveLength(3)
  })
})
