import { beforeEach, describe, expect, it } from 'vitest'
import { nextTick, ref } from 'vue'
import { MAX_QTY, STORAGE_KEY, useCart } from '../useCart'

const products = ref([
  { id: 'a', name: 'A', price: 1000 },
  { id: 'b', name: 'B', price: 2500 },
])

function memoryStorage() {
  const data = new Map()
  return {
    getItem: (key) => data.get(key) ?? null,
    setItem: (key, value) => data.set(key, String(value)),
  }
}

describe('useCart', () => {
  let storage
  beforeEach(() => {
    storage = memoryStorage()
  })

  it('adds items and increments quantity of existing ones', () => {
    const cart = useCart(products, storage)
    cart.add('a')
    cart.add('a')
    cart.add('b')

    expect(cart.count.value).toBe(3)
    expect(cart.subtotal.value).toBe(4500)
    expect(cart.qtyOf('a')).toBe(2)
  })

  it('caps quantity and removes the line when it drops below one', () => {
    const cart = useCart(products, storage)
    cart.add('a')
    cart.setQty('a', 500)
    expect(cart.qtyOf('a')).toBe(MAX_QTY)

    cart.setQty('a', 0)
    expect(cart.lines.value).toHaveLength(0)
  })

  it('persists to localStorage and restores on the next init', async () => {
    const cart = useCart(products, storage)
    cart.add('b')
    cart.setQty('b', 3)
    await nextTick()

    expect(JSON.parse(storage.getItem(STORAGE_KEY))).toEqual([{ id: 'b', qty: 3 }])
    expect(useCart(products, storage).count.value).toBe(3)
  })

  it('ignores corrupted storage', () => {
    storage.setItem(STORAGE_KEY, '{not json')
    expect(useCart(products, storage).count.value).toBe(0)

    storage.setItem(STORAGE_KEY, JSON.stringify([{ id: 'a', qty: -2 }, { id: 'b', qty: 1 }]))
    expect(useCart(products, storage).count.value).toBe(1)
  })

  it('applies percent and threshold promo rules', () => {
    const cart = useCart(products, storage)
    cart.add('b')

    cart.applyPromo({ code: 'EMALTED10', kind: 'percent', value: 10, minSubtotal: 0 })
    expect(cart.promoCode.value).toBe('EMALTED10')
    expect(cart.discount.value).toBe(250)
    expect(cart.total.value).toBe(2250)

    cart.applyPromo({ code: 'START500', kind: 'fixed', value: 500, minSubtotal: 5000 })
    expect(cart.discount.value).toBe(0)
    cart.add('b')
    expect(cart.discount.value).toBe(500)

    cart.removePromo()
    expect(cart.discount.value).toBe(0)
  })
})
