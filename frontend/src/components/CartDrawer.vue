<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'
import CartItem from './CartItem.vue'
import CheckoutForm from './CheckoutForm.vue'
import EmptyState from './EmptyState.vue'
import { formatPrice, pluralize } from '@/utils/format'

const props = defineProps({
  open: { type: Boolean, required: true },
  origin: { type: Object, default: null },
  lines: { type: Array, required: true },
  count: { type: Number, required: true },
  subtotal: { type: Number, required: true },
  discount: { type: Number, required: true },
  total: { type: Number, required: true },
  promoCode: { type: String, default: '' },
  promoHint: { type: String, default: '' },
  promoError: { type: String, default: '' },
  promoPending: { type: Boolean, default: false },
  orderPending: { type: Boolean, default: false },
  orderError: { type: String, default: '' },
  order: { type: Object, default: null },
  maxQty: { type: Number, required: true },
})

const emit = defineEmits([
  'close',
  'increment',
  'decrement',
  'remove',
  'apply-promo',
  'remove-promo',
  'checkout',
])

const step = ref('cart')
const direction = ref('forward')
const promoInput = ref('')
const closeButton = ref(null)
let returnFocus = null

const view = computed(() => (props.order ? 'done' : step.value))

watch(
  () => props.open,
  (open) => {
    if (open) {
      returnFocus = document.activeElement
      step.value = 'cart'
    }
  },
)

watch(
  () => props.count,
  (count) => {
    if (!count && step.value === 'checkout') step.value = 'cart'
  },
)

function goTo(next) {
  direction.value = next === 'cart' ? 'back' : 'forward'
  step.value = next
}

function applyPromo() {
  if (promoInput.value.trim()) emit('apply-promo', promoInput.value)
}

watch(
  () => props.promoCode,
  (code) => {
    if (code) promoInput.value = ''
  },
)

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

function circleFor(panel) {
  const rect = panel.getBoundingClientRect()
  const x = (props.origin?.x ?? rect.right) - rect.left
  const y = (props.origin?.y ?? rect.top) - rect.top
  const radius = Math.hypot(Math.max(x, rect.width - x), Math.max(y, rect.height - y))
  return { start: `circle(0px at ${x}px ${y}px)`, end: `circle(${radius}px at ${x}px ${y}px)` }
}

function onEnter(el, done) {
  if (reducedMotion()) return done()
  const panel = el.querySelector('.drawer__panel')
  const { start, end } = circleFor(panel)
  el.querySelector('.drawer__backdrop').animate({ opacity: [0, 1] }, { duration: 400 })
  panel
    .animate({ clipPath: [start, end] }, { duration: 760, easing: 'cubic-bezier(.65, 0, .25, 1)' })
    .finished.then(done)
  panel.querySelectorAll('[data-stagger]').forEach((node, i) => {
    node.animate(
      [
        { opacity: 0, transform: 'translateX(28px)' },
        { opacity: 1, transform: 'none' },
      ],
      { duration: 520, delay: 260 + i * 60, easing: 'cubic-bezier(.16, 1, .3, 1)', fill: 'backwards' },
    )
  })
}

function onLeave(el, done) {
  if (reducedMotion()) return done()
  const panel = el.querySelector('.drawer__panel')
  const { start, end } = circleFor(panel)
  el.querySelector('.drawer__backdrop').animate({ opacity: [1, 0] }, { duration: 420, fill: 'forwards' })
  panel
    .animate({ clipPath: [end, start] }, { duration: 520, easing: 'cubic-bezier(.65, 0, .35, 1)', fill: 'forwards' })
    .finished.then(done)
}

const onAfterEnter = () => closeButton.value?.focus()
const onAfterLeave = () => returnFocus?.focus?.({ preventScroll: true })

function onKeydown(event) {
  if (props.open && event.key === 'Escape') emit('close')
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))

const titles = { cart: 'Кошик', checkout: 'Оформлення', done: 'Замовлення' }
</script>

<template>
  <Teleport to="body">
    <Transition
      :css="false"
      @enter="onEnter"
      @after-enter="onAfterEnter"
      @leave="onLeave"
      @after-leave="onAfterLeave"
    >
      <div v-if="open" class="drawer">
        <div class="drawer__backdrop" @click="emit('close')" />
        <aside class="drawer__panel" role="dialog" aria-modal="true" aria-labelledby="drawer-title">
          <header class="drawer__head" data-stagger>
            <h2 id="drawer-title" class="drawer__title">
              {{ titles[view] }}
              <span v-if="view !== 'done'" class="label num">
                {{ count }} {{ pluralize(count, ['позиція', 'позиції', 'позицій']) }}
              </span>
            </h2>
            <button ref="closeButton" class="icon-btn" type="button" aria-label="Закрити кошик" @click="emit('close')">
              <AppIcon name="close" :size="18" />
            </button>
          </header>

          <div class="drawer__body">
            <Transition :name="`step-${direction}`" mode="out-in">
              <div v-if="view === 'cart'" key="cart" class="drawer__view">
                <EmptyState
                  v-if="!lines.length"
                  mark="0 шт."
                  title="Кошик порожній"
                  text="Додайте обладнання з каталогу."
                  data-stagger
                >
                  <button class="btn btn--ghost" type="button" @click="emit('close')">До каталогу</button>
                </EmptyState>

                <template v-else>
                  <TransitionGroup tag="ul" name="line" class="drawer__lines">
                    <CartItem
                      v-for="line in lines"
                      :key="line.id"
                      :line="line"
                      :max-qty="maxQty"
                      data-stagger
                      @increment="emit('increment', $event)"
                      @decrement="emit('decrement', $event)"
                      @remove="emit('remove', $event)"
                    />
                  </TransitionGroup>

                  <div class="drawer__summary" data-stagger>
                    <form v-if="!promoCode" class="promo" @submit.prevent="applyPromo">
                      <AppIcon name="tag" :size="18" class="promo__icon" />
                      <input
                        v-model="promoInput"
                        class="promo__input mono"
                        placeholder="Промокод"
                        aria-label="Промокод"
                        autocomplete="off"
                        spellcheck="false"
                      />
                      <button class="promo__apply" type="submit" :disabled="!promoInput.trim() || promoPending">
                        Застосувати
                      </button>
                    </form>
                    <div v-else class="promo promo--active">
                      <AppIcon name="check" :size="18" class="promo__icon" />
                      <span class="mono">{{ promoCode }}</span>
                      <button class="promo__apply" type="button" @click="emit('remove-promo')">Скасувати</button>
                    </div>
                    <p v-if="promoError || promoHint" class="promo__msg" :class="{ 'promo__msg--error': promoError }">
                      {{ promoError || promoHint }}
                    </p>

                    <dl class="totals">
                      <div>
                        <dt>Сума</dt>
                        <dd class="num">{{ formatPrice(subtotal) }}</dd>
                      </div>
                      <div v-if="discount">
                        <dt>Знижка</dt>
                        <dd class="num totals__discount">−{{ formatPrice(discount) }}</dd>
                      </div>
                      <div class="totals__grand">
                        <dt>Разом</dt>
                        <dd class="num">{{ formatPrice(total) }}</dd>
                      </div>
                    </dl>

                    <button class="btn btn--primary drawer__cta" type="button" @click="goTo('checkout')">
                      Оформити замовлення
                      <AppIcon name="arrowRight" :size="18" />
                    </button>
                  </div>
                </template>
              </div>

              <CheckoutForm
                v-else-if="view === 'checkout'"
                key="checkout"
                class="drawer__view"
                :total="total"
                :pending="orderPending"
                :error="orderError"
                @back="goTo('cart')"
                @submit="emit('checkout', $event)"
              />

              <div v-else key="done" class="drawer__view done">
                <svg class="done__mark" viewBox="0 0 64 64" aria-hidden="true">
                  <rect x="3" y="3" width="58" height="58" />
                  <path d="M19 33l9 9 17-19" />
                </svg>
                <p class="label">Замовлення {{ order.number }}</p>
                <p class="done__title display">Прийнято</p>
                <p class="done__text">
                  Менеджер зв'яжеться з вами за номером {{ order.phone }} для підтвердження.
                </p>
                <button class="btn btn--ghost" type="button" @click="emit('close')">Повернутися до каталогу</button>
              </div>
            </Transition>
          </div>
        </aside>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.drawer {
  position: fixed;
  inset: 0;
  z-index: 50;
}

.drawer__backdrop {
  position: absolute;
  inset: 0;
  background: rgb(0 0 20 / 0.6);
}

.drawer__panel {
  position: absolute;
  top: 0;
  right: 0;
  bottom: 0;
  display: flex;
  flex-direction: column;
  width: min(480px, 100%);
  background: var(--bg);
  border-left: 1px solid var(--line-strong);
  /* clip, not hidden: a hidden box is still scrollable by focus and the glow would shift it */
  overflow: clip;
}

.drawer__panel::before {
  content: '';
  position: absolute;
  top: -20%;
  right: -40%;
  width: 90%;
  aspect-ratio: 1;
  background: radial-gradient(closest-side, rgb(0 193 182 / 0.16), transparent);
  pointer-events: none;
}

.drawer__head {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  height: var(--header-h);
  padding: 0 0 0 28px;
  border-bottom: 1px solid var(--line);
}

.drawer__head .icon-btn {
  width: var(--header-h);
  height: var(--header-h);
  box-shadow: none;
  border-left: 1px solid var(--line);
}

.drawer__title {
  display: flex;
  align-items: baseline;
  gap: 12px;
  font-size: 20px;
}

.drawer__body {
  position: relative;
  flex: 1;
  overflow-x: hidden;
  overflow-y: auto;
  padding: 8px 28px 28px;
}

.drawer__view {
  min-height: 100%;
}

.drawer__lines {
  position: relative;
  margin: 0;
  padding: 0;
  list-style: none;
}

.drawer__summary {
  margin-top: 24px;
}

.promo {
  display: flex;
  align-items: center;
  gap: 10px;
  height: 48px;
  padding: 0 0 0 14px;
  box-shadow: inset 0 0 0 1px var(--line-strong);
}

.promo--active {
  box-shadow: inset 0 0 0 1px var(--signal);
  background: var(--signal-dim);
}

.promo--active span {
  flex: 1;
}

.promo__icon {
  flex: none;
  color: var(--text-dim);
}

.promo--active .promo__icon {
  color: var(--signal);
}

.promo__input {
  flex: 1;
  min-width: 0;
  background: none;
  border: 0;
  outline: none;
  text-transform: uppercase;
  font-size: 14px;
}

.promo__input::placeholder {
  text-transform: none;
  color: var(--text-dim);
  font-family: var(--font-sans);
}

.promo__apply {
  align-self: stretch;
  padding: 0 16px;
  font-size: 13px;
  border-left: 1px solid var(--line-strong);
  transition:
    background-color 0.2s,
    color 0.2s;
}

.promo__apply:hover {
  color: var(--bg);
  background: var(--signal);
}

.promo__apply:disabled {
  opacity: 0.4;
  cursor: default;
}

.promo__msg {
  margin-top: 8px;
  font-size: 13px;
  color: var(--text-muted);
}

.promo__msg--error {
  color: var(--danger);
}

.totals {
  margin: 24px 0 0;
}

.totals div {
  display: flex;
  justify-content: space-between;
  padding: 8px 0;
  color: var(--text-muted);
  border-bottom: 1px dashed var(--line);
}

.totals dd {
  margin: 0;
}

.totals__discount {
  color: var(--signal);
}

.totals__grand {
  margin-top: 12px;
  padding-top: 0 !important;
  border-bottom: 0 !important;
  color: var(--text) !important;
  align-items: baseline;
}

.totals__grand dd {
  font-family: var(--font-display);
  font-size: 28px;
}

.drawer__cta {
  width: 100%;
  margin-top: 20px;
  height: 56px;
}

.done {
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 40px 0;
}

.done__mark {
  width: 72px;
  height: 72px;
  margin-bottom: 28px;
  fill: none;
  stroke-width: 2;
}

.done__mark rect {
  stroke: var(--line-strong);
  stroke-dasharray: 232;
  stroke-dashoffset: 232;
  animation: draw 0.8s 0.2s var(--ease-in-out) forwards;
}

.done__mark path {
  stroke: var(--signal);
  stroke-dasharray: 40;
  stroke-dashoffset: 40;
  animation: draw 0.4s 0.8s var(--ease-out) forwards;
}

.done__title {
  margin-top: 8px;
  font-size: 32px;
}

.done__text {
  max-width: 34ch;
  margin: 12px 0 32px;
  color: var(--text-muted);
}

.step-forward-enter-active,
.step-forward-leave-active,
.step-back-enter-active,
.step-back-leave-active {
  transition:
    transform 0.45s var(--ease-out),
    opacity 0.3s;
}

.step-forward-enter-from,
.step-back-leave-to {
  transform: translateX(48px);
  opacity: 0;
}

.step-forward-leave-to,
.step-back-enter-from {
  transform: translateX(-48px);
  opacity: 0;
}

.line-move {
  transition: transform 0.45s var(--ease-out);
}

.line-leave-active {
  position: absolute;
  width: 100%;
  transition:
    clip-path 0.4s var(--ease-in-out),
    opacity 0.4s;
}

.line-leave-to {
  clip-path: inset(0 0 0 100%);
  opacity: 0.4;
}

@keyframes draw {
  to {
    stroke-dashoffset: 0;
  }
}

@media (max-width: 560px) {
  .drawer__panel {
    width: 100%;
    border-left: 0;
  }

  .drawer__head {
    padding-left: 16px;
  }

  .drawer__body {
    padding: 8px 16px 16px;
  }
}
</style>
