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
            <div>
              <p class="eyebrow" :style="{ visibility: view === 'done' ? 'hidden' : 'visible' }">
                {{ count }} {{ pluralize(count, ['позиція', 'позиції', 'позицій']) }}
              </p>
              <h2 id="drawer-title" class="drawer__title">{{ titles[view] }}</h2>
            </div>
            <button ref="closeButton" class="icon-btn" type="button" aria-label="Закрити кошик" @click="emit('close')">
              <AppIcon name="close" :size="18" />
            </button>
          </header>

          <div class="drawer__body">
            <Transition :name="`step-${direction}`" mode="out-in">
              <div v-if="view === 'cart'" key="cart" class="drawer__view">
                <EmptyState
                  v-if="!lines.length"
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
                      <button class="promo__apply" type="submit" :disabled="!promoInput.trim()">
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
                @back="goTo('cart')"
                @submit="emit('checkout', $event)"
              />

              <div v-else key="done" class="drawer__view done">
                <svg class="done__mark" viewBox="0 0 64 64" aria-hidden="true">
                  <circle cx="32" cy="32" r="29" />
                  <path d="M19 33l9 9 17-19" />
                </svg>
                <p class="eyebrow">Замовлення {{ order.number }}</p>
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
  background: rgb(3 5 18 / 0.55);
  backdrop-filter: blur(6px);
  -webkit-backdrop-filter: blur(6px);
}

.drawer__panel {
  position: absolute;
  top: 10px;
  right: 10px;
  bottom: 10px;
  display: flex;
  flex-direction: column;
  width: min(460px, calc(100% - 20px));
  border-radius: 28px;
  background:
    radial-gradient(120% 50% at 100% 0%, rgb(139 92 255 / 0.18), transparent 60%),
    radial-gradient(100% 40% at 0% 100%, rgb(44 229 200 / 0.1), transparent 60%),
    var(--ink-900);
  border: 1px solid var(--line-strong);
  box-shadow: 0 40px 120px -20px rgb(0 0 0 / 0.8);
  overflow: hidden;
}

.drawer__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  padding: 24px 24px 12px;
}

.drawer__title {
  margin-top: 6px;
  font-size: 24px;
  font-weight: 500;
  letter-spacing: -0.02em;
}

.drawer__body {
  position: relative;
  flex: 1;
  overflow-x: hidden;
  overflow-y: auto;
  padding: 12px 24px 24px;
}

.drawer__view {
  min-height: 100%;
}

.drawer__lines {
  position: relative;
  display: grid;
  gap: 10px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.drawer__summary {
  margin-top: 20px;
}

.promo {
  display: flex;
  align-items: center;
  gap: 10px;
  height: 48px;
  padding: 0 6px 0 14px;
  border-radius: 14px;
  background: rgb(255 255 255 / 0.04);
  border: 1px dashed var(--line-strong);
}

.promo--active {
  border-style: solid;
  border-color: rgb(44 229 200 / 0.5);
  background: rgb(44 229 200 / 0.08);
}

.promo--active span {
  flex: 1;
  font-weight: 600;
}

.promo__icon {
  flex: none;
  color: var(--text-dim);
}

.promo--active .promo__icon {
  color: var(--teal);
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
  height: 36px;
  padding: 0 14px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 600;
  background: rgb(255 255 255 / 0.07);
  transition: background-color 0.2s;
}

.promo__apply:hover {
  background: rgb(255 255 255 / 0.12);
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
  margin: 20px 0 0;
}

.totals div {
  display: flex;
  justify-content: space-between;
  padding: 6px 0;
  color: var(--text-muted);
}

.totals dd {
  margin: 0;
}

.totals__discount {
  color: var(--teal);
}

.totals__grand {
  margin-top: 8px;
  padding-top: 14px !important;
  border-top: 1px solid var(--line);
  color: var(--text) !important;
  font-size: 20px;
  font-weight: 600;
}

.drawer__cta {
  width: 100%;
  margin-top: 20px;
  height: 54px;
}

.done {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 40px 0;
}

.done__mark {
  width: 96px;
  height: 96px;
  margin-bottom: 24px;
  fill: none;
  stroke-width: 2.5;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.done__mark circle {
  stroke: rgb(44 229 200 / 0.35);
  stroke-dasharray: 183;
  stroke-dashoffset: 183;
  animation: draw 0.9s 0.2s var(--ease-out) forwards;
}

.done__mark path {
  stroke: var(--teal);
  stroke-dasharray: 40;
  stroke-dashoffset: 40;
  filter: drop-shadow(0 0 8px rgb(44 229 200 / 0.7));
  animation: draw 0.5s 0.8s var(--ease-out) forwards;
}

.done__title {
  margin-top: 10px;
  font-size: 28px;
  font-weight: 500;
  letter-spacing: -0.02em;
}

.done__text {
  max-width: 32ch;
  margin: 10px 0 28px;
  color: var(--text-muted);
}

.step-forward-enter-active,
.step-forward-leave-active,
.step-back-enter-active,
.step-back-leave-active {
  transition:
    transform 0.45s var(--ease-out),
    opacity 0.3s,
    filter 0.3s;
}

.step-forward-enter-from,
.step-back-leave-to {
  transform: translateX(60px) scale(0.98);
  opacity: 0;
  filter: blur(6px);
}

.step-forward-leave-to,
.step-back-enter-from {
  transform: translateX(-60px) scale(0.98);
  opacity: 0;
  filter: blur(6px);
}

.line-move {
  transition: transform 0.45s var(--ease-out);
}

.line-leave-active {
  position: absolute;
  width: 100%;
  transition:
    transform 0.4s var(--ease-out),
    opacity 0.3s;
}

.line-leave-to {
  transform: translateX(110%) rotate(3deg);
  opacity: 0;
}

@keyframes draw {
  to {
    stroke-dashoffset: 0;
  }
}

@media (max-width: 560px) {
  .drawer__panel {
    top: auto;
    left: 0;
    right: 0;
    bottom: 0;
    width: 100%;
    height: 92dvh;
    border-radius: 28px 28px 0 0;
  }

  .drawer__head {
    padding: 20px 16px 8px;
  }

  .drawer__body {
    padding: 8px 16px 16px;
  }
}
</style>
