import { ref, shallowRef } from 'vue'
import { assetUrl } from '@/utils/format'

export function useCatalog() {
  const products = shallowRef([])
  const categories = shallowRef([])
  const tags = shallowRef([])
  const status = ref('idle')

  async function load() {
    status.value = 'loading'
    try {
      const response = await fetch(assetUrl('products.json'))
      if (!response.ok) throw new Error(`HTTP ${response.status}`)
      const data = await response.json()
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
