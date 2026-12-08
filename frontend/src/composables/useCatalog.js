import { ref, shallowRef } from 'vue'
import { api } from '@/api'

export function useCatalog() {
  const products = shallowRef([])
  const categories = shallowRef([])
  const tags = shallowRef([])
  const status = ref('idle')

  async function load() {
    status.value = 'loading'
    try {
      const data = await api.catalog()
      products.value = data.products
      categories.value = data.categories
      tags.value = data.tags
      status.value = 'ready'
    } catch (error) {
      console.error('Catalog load failed:', error)
      status.value = 'error'
    }
  }

  return { products, categories, tags, status, load }
}
