import { computed, ref } from 'vue'
import { formatPrice } from '@/utils/format'
import { parseQuery, removeFromQuery } from '@/utils/smartQuery'

export const ALL = 'all'

const sorters = {
  default: null,
  'price-asc': (a, b) => a.price - b.price,
  'price-desc': (a, b) => b.price - a.price,
}

const SORT_LABELS = {
  'price-asc': 'спочатку дешевші',
  'price-desc': 'спочатку дорожчі',
}

function priceLabel({ min, max }) {
  if (min != null && max != null) return `${formatPrice(min)} – ${formatPrice(max)}`
  return min != null ? `від ${formatPrice(min)}` : `до ${formatPrice(max)}`
}

export function useCatalogFilters(products, dictionaries = {}) {
  const query = ref('')
  const category = ref(ALL)
  const sort = ref('default')
  const tags = ref([])
  const price = ref(null)

  const parsed = computed(() => parseQuery(query.value))

  const searchIndex = computed(
    () =>
      new Map(
        products.value.map((p) => [
          p.id,
          [p.name, p.sku, p.description, ...(p.specs ?? []).flat()].join(' ').toLowerCase(),
        ]),
      ),
  )

  const activeTags = computed(() => [...new Set([...tags.value, ...parsed.value.tags])])

  const matchesQuery = (p) =>
    parsed.value.terms.every((term) => searchIndex.value.get(p.id).includes(term)) &&
    (!parsed.value.categories.length || parsed.value.categories.includes(p.category))

  const matchesCategory = (p) => category.value === ALL || p.category === category.value

  const matchesTags = (p, list = activeTags.value) => list.every((t) => p.tags?.includes(t))

  const matchesPrice = (p) => {
    const [lo, hi] = price.value ?? [-Infinity, Infinity]
    const min = Math.max(lo, parsed.value.priceMin ?? -Infinity)
    const max = Math.min(hi, parsed.value.priceMax ?? Infinity)
    return p.price >= min && p.price <= max
  }

  const matchingQuery = computed(() => products.value.filter(matchesQuery))

  const effectiveSort = computed(() => parsed.value.sort ?? sort.value)

  const visibleProducts = computed(() => {
    const filtered = matchingQuery.value.filter(
      (p) => matchesCategory(p) && matchesTags(p) && matchesPrice(p),
    )
    const compare = sorters[effectiveSort.value]
    return compare ? filtered.toSorted(compare) : filtered
  })

  const countByCategory = computed(() => {
    const pool = matchingQuery.value.filter((p) => matchesTags(p) && matchesPrice(p))
    const counts = { [ALL]: pool.length }
    for (const p of pool) counts[p.category] = (counts[p.category] ?? 0) + 1
    return counts
  })

  const tagIds = computed(() => [...new Set(products.value.flatMap((p) => p.tags ?? []))])

  const countByTag = computed(() => {
    const pool = matchingQuery.value.filter((p) => matchesCategory(p) && matchesPrice(p))
    return Object.fromEntries(
      tagIds.value.map((id) => [
        id,
        pool.filter((p) => matchesTags(p, [...new Set([...activeTags.value, id])])).length,
      ]),
    )
  })

  const priceBounds = computed(() => {
    const prices = products.value.map((p) => p.price)
    return prices.length ? { min: Math.min(...prices), max: Math.max(...prices) } : null
  })

  const priceSample = computed(() =>
    matchingQuery.value.filter((p) => matchesCategory(p) && matchesTags(p)).map((p) => p.price),
  )

  const labelOf = (list, id) => list?.value?.find((item) => item.id === id)?.label ?? id

  const tokens = computed(() => {
    const result = parsed.value.chips.map((chip, index) => ({
      key: `query-${index}`,
      fromQuery: true,
      chip,
      label:
        chip.type === 'price'
          ? priceLabel(chip)
          : chip.type === 'sort'
            ? SORT_LABELS[chip.value]
            : labelOf(chip.type === 'category' ? dictionaries.categories : dictionaries.tags, chip.value),
    }))
    if (category.value !== ALL)
      result.push({ key: 'category', label: labelOf(dictionaries.categories, category.value) })
    for (const id of tags.value) result.push({ key: `tag-${id}`, tag: id, label: labelOf(dictionaries.tags, id) })
    if (price.value) result.push({ key: 'price', label: priceLabel({ min: price.value[0], max: price.value[1] }) })
    return result
  })

  function removeToken(token) {
    if (token.fromQuery) query.value = removeFromQuery(parsed.value.text, token.chip.source)
    else if (token.key === 'category') category.value = ALL
    else if (token.key === 'price') price.value = null
    else if (token.tag) tags.value = tags.value.filter((id) => id !== token.tag)
  }

  const isFiltered = computed(
    () =>
      query.value.trim() !== '' ||
      category.value !== ALL ||
      tags.value.length > 0 ||
      price.value !== null,
  )

  function reset() {
    query.value = ''
    category.value = ALL
    tags.value = []
    price.value = null
  }

  return {
    query,
    category,
    sort,
    tags,
    price,
    parsed,
    effectiveSort,
    visibleProducts,
    countByCategory,
    countByTag,
    priceBounds,
    priceSample,
    tokens,
    removeToken,
    isFiltered,
    reset,
  }
}
