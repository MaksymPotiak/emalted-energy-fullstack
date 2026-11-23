import { computed, ref, watch } from 'vue'

export const STORAGE_KEY = 'emalted.cart'
export const MAX_QTY = 99

export const PROMO_CODES = {
  EMALTED10: { kind: 'percent', value: 10 },
  START500: { kind: 'fixed', value: 500, minSubtotal: 5000 },
}

function readStorage(storage) {
  try {
    const saved = JSON.parse(storage.getItem(STORAGE_KEY) ?? '[]')
    if (!Array.isArray(saved)) return []
    return saved.filter(
      (item) => typeof item?.id === 'string' && Number.isInteger(item.qty) && item.qty > 0,
    )
  } catch {
    return []
  }
}

export function useCart(products, storage = window.localStorage) {
  const items = ref(readStorage(storage))
  const promoCode = ref('')

  watch(items, (value) => storage.setItem(STORAGE_KEY, JSON.stringify(value)), { deep: true })

  const productById = computed(() => new Map(products.value.map((p) => [p.id, p])))

  const lines = computed(() =>
    items.value
      .filter((item) => productById.value.has(item.id))
      .map((item) => {
        const product = productById.value.get(item.id)
        return { ...product, qty: item.qty, sum: product.price * item.qty }
      }),
  )

  const count = computed(() => lines.value.reduce((n, line) => n + line.qty, 0))
  const subtotal = computed(() => lines.value.reduce((n, line) => n + line.sum, 0))

  const promo = computed(() => PROMO_CODES[promoCode.value] ?? null)

  const discount = computed(() => {
    if (!promo.value) return 0
    if (promo.value.kind === 'percent') return Math.round((subtotal.value * promo.value.value) / 100)
    return subtotal.value >= promo.value.minSubtotal ? promo.value.value : 0
  })

  const total = computed(() => subtotal.value - discount.value)

  const qtyOf = (id) => items.value.find((item) => item.id === id)?.qty ?? 0

  function add(id) {
    const item = items.value.find((i) => i.id === id)
    if (item) item.qty = Math.min(item.qty + 1, MAX_QTY)
    else items.value.push({ id, qty: 1 })
  }

  function setQty(id, qty) {
    const item = items.value.find((i) => i.id === id)
    if (!item) return
    if (qty < 1) remove(id)
    else item.qty = Math.min(qty, MAX_QTY)
  }

  function remove(id) {
    items.value = items.value.filter((item) => item.id !== id)
  }

  function clear() {
    items.value = []
    promoCode.value = ''
  }

  function applyPromo(raw) {
    const code = raw.trim().toUpperCase()
    if (!PROMO_CODES[code]) return 'invalid'
    promoCode.value = code
    return 'applied'
  }

  const removePromo = () => (promoCode.value = '')

  return {
    lines,
    count,
    subtotal,
    discount,
    total,
    promo,
    promoCode,
    qtyOf,
    add,
    setQty,
    remove,
    clear,
    applyPromo,
    removePromo,
  }
}
