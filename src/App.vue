<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue'
import AppHeader from './components/AppHeader.vue'
import AuraBackground from './components/AuraBackground.vue'
import CartDrawer from './components/CartDrawer.vue'
import ActiveFilters from './components/ActiveFilters.vue'
import EmptyState from './components/EmptyState.vue'
import FacetChips from './components/FacetChips.vue'
import HeroSection from './components/HeroSection.vue'
import PriceRange from './components/PriceRange.vue'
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

const { products, categories, tags: tagList, status, load } = useCatalog()
const filters = useCatalogFilters(products, { categories, tags: tagList })
const { query, category, sort, tags, price, parsed, effectiveSort, visibleProducts } = filters
const { countByCategory, countByTag, priceBounds, priceSample, tokens, reset } = filters

const sortModel = computed({
  get: () => effectiveSort.value,
  set: (value) => {
    const fromQuery = tokens.value.find((t) => t.chip?.type === 'sort')
    if (fromQuery) filters.removeToken(fromQuery)
    sort.value = value
  },
})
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

const tagOptions = computed(() =>
  tagList.value.map((t) => ({ value: t.id, label: t.label, count: countByTag.value[t.id] ?? 0 })),
)

const suggestions = ['датчик до 5000', 'modbus дешеві', 'привод безпека', 'панель ip65']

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
          <div class="rail__search">
            <SearchField v-model="query" />
            <Transition name="fade">
              <div v-if="!query" class="hints">
                <span class="eyebrow">Спробуйте</span>
                <button
                  v-for="example in suggestions"
                  :key="example"
                  type="button"
                  class="hints__item mono"
                  @click="query = example"
                >
                  {{ example }}
                </button>
              </div>
            </Transition>
          </div>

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
            <p class="eyebrow">Можливості</p>
            <FacetChips v-model="tags" :options="tagOptions" label="Можливості обладнання" />
          </div>

          <div v-if="priceBounds" class="rail__group">
            <p class="eyebrow">Ціна</p>
            <PriceRange v-model="price" :bounds="priceBounds" :sample="priceSample" />
          </div>

          <div class="rail__group">
            <p class="eyebrow">Сортування</p>
            <SegmentedControl
              v-model="sortModel"
              :options="sortOptions"
              layout="fill"
              label="Сортування за ціною"
            />
          </div>
        </div>
      </aside>

      <div class="catalog__main">
        <div class="catalog__bar">
          <p class="catalog__count" aria-live="polite">
            <span class="num">{{ visibleProducts.length }}</span>
            {{ pluralize(visibleProducts.length, ['позиція', 'позиції', 'позицій']) }}
          </p>
          <ActiveFilters :tokens="tokens" @remove="filters.removeToken" @clear="reset" />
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
          text="Змініть запит або приберіть частину фільтрів."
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
            :highlight="parsed.terms"
            @add="addToCart"
            @open="openProduct"
          />
        </TransitionGroup>
      </div>
    </section>
  </main>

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
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 24px;
  max-height: calc(100dvh - var(--header-h) - 40px);
  overflow-y: auto;
  overscroll-behavior: contain;
  scrollbar-width: thin;
  scrollbar-color: var(--line-strong) transparent;
  padding: 22px;
  border-radius: var(--radius-l);
  box-shadow: var(--shadow-float);
}

.rail__title {
  font-size: 22px;
  font-weight: 500;
  letter-spacing: -0.02em;
}

.rail__group {
  display: grid;
  gap: 10px;
}

.rail__search {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 10px;
}

.hints {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
}

.hints .eyebrow {
  margin-right: 4px;
}

.hints__item {
  padding: 5px 9px;
  border-radius: 8px;
  font-size: 11.5px;
  color: var(--text-muted);
  background: rgb(255 255 255 / 0.04);
  border: 1px dashed var(--line-strong);
  transition:
    color 0.2s,
    border-color 0.2s,
    background-color 0.2s;
}

.hints__item:hover {
  color: var(--text);
  border-color: rgb(49 182 255 / 0.6);
  background: rgb(49 182 255 / 0.08);
}

.catalog__bar {
  display: flex;
  align-items: center;
  gap: 12px 20px;
  flex-wrap: wrap;
  min-height: 40px;
  margin-bottom: 16px;
}

.catalog__count {
  flex: none;
  color: var(--text-muted);
}

.catalog__count .num {
  color: var(--text);
  font-weight: 600;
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

  .rail {
    max-height: none;
    overflow: visible;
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
