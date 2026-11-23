<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue'
import AppHeader from './components/AppHeader.vue'
import AuraBackground from './components/AuraBackground.vue'
import CartDrawer from './components/CartDrawer.vue'
import EmptyState from './components/EmptyState.vue'
import HeroSection from './components/HeroSection.vue'
import ProductCard from './components/ProductCard.vue'
import ProductSheet from './components/ProductSheet.vue'
import SearchField from './components/SearchField.vue'
import SegmentedControl from './components/SegmentedControl.vue'
import { useCatalog } from './composables/useCatalog'
import { ALL, useCatalogFilters } from './composables/useCatalogFilters'
import { MAX_QTY, useCart } from './composables/useCart'
import { flyToCart } from './composables/useFlyToCart'
import { useScrollLock } from './composables/useScrollLock'
import { formatPrice, pluralize } from './utils/format'

const { products, categories, status, load } = useCatalog()
const { query, category, sort, visibleProducts, countByCategory, isFiltered, reset } =
  useCatalogFilters(products)
const cart = useCart(products)

const header = useTemplateRef('header')

const categoryLabels = computed(() =>
  Object.fromEntries(categories.value.map((c) => [c.id, c.label])),
)

const categoryOptions = computed(() => [
  { value: ALL, label: 'Усі', meta: countByCategory.value[ALL] ?? 0 },
  ...categories.value.map((c) => ({
    value: c.id,
    label: c.label,
    meta: countByCategory.value[c.id] ?? 0,
  })),
])

const sortOptions = [
  { value: 'default', label: 'Типово' },
  { value: 'price-asc', label: 'Дешевші' },
  { value: 'price-desc', label: 'Дорожчі' },
]

const isWide = ref(false)
let wideQuery
const syncWide = () => (isWide.value = wideQuery.matches)

onMounted(() => {
  wideQuery = window.matchMedia('(min-width: 1024px)')
  syncWide()
  wideQuery.addEventListener('change', syncWide)
  load()
})
onBeforeUnmount(() => wideQuery?.removeEventListener('change', syncWide))

function addToCart(id, fromRect) {
  cart.add(id)
  flyToCart(fromRect, header.value?.cartButton)
}

const decrement = (id) => cart.setQty(id, cart.qtyOf(id) - 1)
const increment = (id) => cart.setQty(id, cart.qtyOf(id) + 1)

const selectedId = ref(null)
const sheetOrigin = ref(null)
const selectedProduct = computed(
  () => products.value.find((p) => p.id === selectedId.value) ?? null,
)

function openProduct(id, rect) {
  sheetOrigin.value = rect
  selectedId.value = id
}

const cartOpen = ref(false)
const cartOrigin = ref(null)
const order = ref(null)
const promoError = ref('')

function openCart() {
  const rect = header.value?.cartButton?.getBoundingClientRect()
  cartOrigin.value = rect ? { x: rect.left + rect.width / 2, y: rect.top + rect.height / 2 } : null
  promoError.value = ''
  cartOpen.value = true
}

function closeCart() {
  cartOpen.value = false
  order.value = null
}

function applyPromo(code) {
  promoError.value = cart.applyPromo(code) === 'invalid' ? 'Код не знайдено' : ''
}

const promoHint = computed(() => {
  const promo = cart.promo.value
  if (!promo) return ''
  if (promo.kind === 'percent') return `Знижка ${promo.value} % на все замовлення`
  return cart.discount.value
    ? `Знижка ${formatPrice(promo.value)}`
    : `Знижка ${formatPrice(promo.value)} діє від ${formatPrice(promo.minSubtotal)}`
})

function checkout(customer) {
  const stamp = new Date().toISOString().slice(2, 10).replaceAll('-', '')
  const suffix = String(Math.floor(Math.random() * 9000) + 1000)
  order.value = {
    number: `EE-${stamp}-${suffix}`,
    phone: customer.phone,
    lines: cart.lines.value,
    total: cart.total.value,
  }
  cart.clear()
}

useScrollLock(computed(() => cartOpen.value || Boolean(selectedId.value)))

function freezeLeaving(el) {
  el.style.width = `${el.offsetWidth}px`
  el.style.height = `${el.offsetHeight}px`
  el.style.left = `${el.offsetLeft}px`
  el.style.top = `${el.offsetTop}px`
}
</script>

<template>
  <AuraBackground />

  <AppHeader ref="header" :count="cart.count.value" :total="cart.total.value" @open-cart="openCart" />

  <main>
    <HeroSection :product-count="products.length" :category-count="categories.length" />

    <section id="catalog" class="catalog" aria-labelledby="catalog-title">
      <aside class="catalog__rail">
        <div class="rail glass">
          <h2 id="catalog-title" class="rail__title">Каталог</h2>
          <SearchField v-model="query" />

          <div class="rail__group">
            <p class="eyebrow">Категорія</p>
            <SegmentedControl
              v-model="category"
              :options="categoryOptions"
              :layout="isWide ? 'vertical' : 'scroll'"
              label="Категорія"
            />
          </div>

          <div class="rail__group">
            <p class="eyebrow">Сортування</p>
            <SegmentedControl v-model="sort" :options="sortOptions" layout="fill" label="Сортування за ціною" />
          </div>
        </div>
      </aside>

      <div class="catalog__main">
        <div class="catalog__bar">
          <p class="catalog__count" aria-live="polite">
            <span class="mono">{{ visibleProducts.length }}</span>
            {{ pluralize(visibleProducts.length, ['позиція', 'позиції', 'позицій']) }}
          </p>
          <Transition name="fade">
            <button v-if="isFiltered" class="catalog__reset" type="button" @click="reset">
              Скинути фільтри
            </button>
          </Transition>
        </div>

        <div v-if="status === 'loading' || status === 'idle'" class="grid" aria-busy="true">
          <div v-for="n in 8" :key="n" class="skeleton" />
        </div>

        <EmptyState
          v-else-if="status === 'error'"
          tone="error"
          title="Каталог не завантажився"
          text="Перевірте з'єднання та спробуйте ще раз."
        >
          <button class="btn btn--ghost" type="button" @click="load">Спробувати ще раз</button>
        </EmptyState>

        <EmptyState
          v-else-if="!visibleProducts.length"
          title="Нічого не знайдено"
          :text="query.trim() ? `За запитом «${query.trim()}» немає позицій у цій категорії.` : 'У цій категорії немає позицій.'"
        >
          <button class="btn btn--ghost" type="button" @click="reset">Скинути фільтри</button>
        </EmptyState>

        <TransitionGroup v-else tag="div" name="grid" class="grid" @before-leave="freezeLeaving">
          <ProductCard
            v-for="(product, index) in visibleProducts"
            :key="product.id"
            :style="{ '--i': index }"
            :product="product"
            :category-label="categoryLabels[product.category]"
            :qty="cart.qtyOf(product.id)"
            @add="addToCart"
            @open="openProduct"
          />
        </TransitionGroup>
      </div>
    </section>
  </main>

  <footer class="footer">
    <p>EMALTED ENERGY — навчальний проєкт, КП № 2. Vue 3, Vite.</p>
    <p class="mono">Демо-промокоди: EMALTED10, START500</p>
  </footer>

  <ProductSheet
    :product="selectedProduct"
    :origin="sheetOrigin"
    :category-label="selectedProduct ? categoryLabels[selectedProduct.category] : ''"
    :qty="selectedProduct ? cart.qtyOf(selectedProduct.id) : 0"
    :max-qty="MAX_QTY"
    @close="selectedId = null"
    @add="addToCart"
    @decrement="decrement"
  />

  <CartDrawer
    :open="cartOpen"
    :origin="cartOrigin"
    :lines="cart.lines.value"
    :count="cart.count.value"
    :subtotal="cart.subtotal.value"
    :discount="cart.discount.value"
    :total="cart.total.value"
    :promo-code="cart.promoCode.value"
    :promo-hint="promoHint"
    :promo-error="promoError"
    :order="order"
    :max-qty="MAX_QTY"
    @close="closeCart"
    @increment="increment"
    @decrement="decrement"
    @remove="cart.remove"
    @apply-promo="applyPromo"
    @remove-promo="cart.removePromo"
    @checkout="checkout"
  />
</template>

<style scoped>
.catalog {
  display: grid;
  grid-template-columns: 300px minmax(0, 1fr);
  align-items: start;
  gap: 28px;
  max-width: 1320px;
  margin: 0 auto;
  padding: 24px var(--page-pad) 96px;
  scroll-margin-top: 80px;
}

.catalog__rail {
  position: sticky;
  top: calc(var(--header-h) + 20px);
}

.rail {
  grid-template-columns: minmax(0, 1fr);
  display: grid;
  gap: 24px;
  padding: 22px;
  border-radius: var(--radius-l);
  box-shadow: var(--shadow-float);
}

.rail__title {
  font-size: 26px;
  font-weight: 650;
  letter-spacing: -0.02em;
}

.rail__group {
  display: grid;
  gap: 10px;
}

.catalog__bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  min-height: 40px;
  margin-bottom: 16px;
}

.catalog__count {
  color: var(--text-muted);
}

.catalog__count .mono {
  color: var(--text);
  font-weight: 600;
}

.catalog__reset {
  padding: 8px 14px;
  border-radius: 999px;
  font-size: 14px;
  color: var(--cyan);
}

.catalog__reset:hover {
  background: rgb(49 182 255 / 0.1);
}

.grid {
  position: relative;
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 18px;
}

.grid-enter-active {
  transition:
    opacity 0.5s var(--ease-out),
    transform 0.6s var(--ease-out),
    filter 0.5s;
  transition-delay: calc(min(var(--i), 8) * 40ms);
}

.grid-enter-from {
  opacity: 0;
  transform: translateY(24px) scale(0.96);
  filter: blur(8px);
}

.grid-leave-active {
  position: absolute;
  transition:
    opacity 0.25s,
    transform 0.3s var(--ease-out);
}

.grid-leave-to {
  opacity: 0;
  transform: scale(0.92);
}

.grid-move {
  transition: transform 0.6s var(--ease-out);
}

.skeleton {
  aspect-ratio: 3 / 4;
  border-radius: var(--radius-l);
  background:
    linear-gradient(100deg, transparent 30%, rgb(255 255 255 / 0.06) 50%, transparent 70%) 0 0 / 200% 100%,
    rgb(255 255 255 / 0.03);
  border: 1px solid var(--line);
  animation: shimmer 1.4s linear infinite;
}

.footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 8px 24px;
  max-width: 1320px;
  margin: 0 auto;
  padding: 28px var(--page-pad) 40px;
  border-top: 1px solid var(--line);
  font-size: 13px;
  color: var(--text-dim);
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.25s;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

@keyframes shimmer {
  to {
    background-position: -200% 0, 0 0;
  }
}

@media (max-width: 1023px) {
  .catalog {
    grid-template-columns: 1fr;
  }

  .catalog__rail {
    position: static;
  }
}

@media (max-width: 560px) {
  .grid {
    grid-template-columns: 1fr;
  }

  .rail {
    padding: 18px;
  }
}
</style>
