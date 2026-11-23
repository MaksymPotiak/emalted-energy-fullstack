import { computed, ref } from 'vue'

export const ALL = 'all'

const sorters = {
  default: null,
  'price-asc': (a, b) => a.price - b.price,
  'price-desc': (a, b) => b.price - a.price,
}

export function useCatalogFilters(products) {
  const query = ref('')
  const category = ref(ALL)
  const sort = ref('default')

  const normalizedQuery = computed(() => query.value.trim().toLowerCase())

  const matchingQuery = computed(() =>
    normalizedQuery.value
      ? products.value.filter((p) => p.name.toLowerCase().includes(normalizedQuery.value))
      : products.value,
  )

  const countByCategory = computed(() => {
    const counts = { [ALL]: matchingQuery.value.length }
    for (const p of matchingQuery.value) counts[p.category] = (counts[p.category] ?? 0) + 1
    return counts
  })

  const visibleProducts = computed(() => {
    const filtered =
      category.value === ALL
        ? matchingQuery.value
        : matchingQuery.value.filter((p) => p.category === category.value)
    const compare = sorters[sort.value]
    return compare ? filtered.toSorted(compare) : filtered
  })

  const isFiltered = computed(() => normalizedQuery.value !== '' || category.value !== ALL)

  function reset() {
    query.value = ''
    category.value = ALL
  }

  return { query, category, sort, visibleProducts, countByCategory, isFiltered, reset }
}
