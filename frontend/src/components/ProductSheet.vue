<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'
import QtyStepper from './QtyStepper.vue'
import { assetUrl, formatPrice } from '@/utils/format'

const props = defineProps({
  product: { type: Object, default: null },
  origin: { type: Object, default: null },
  categoryLabel: { type: String, default: '' },
  qty: { type: Number, default: 0 },
  maxQty: { type: Number, required: true },
})

const emit = defineEmits(['close', 'add', 'decrement'])

const current = ref(null)
const closeButton = ref(null)
const media = ref(null)
let returnFocus = null

watch(
  () => props.product,
  (product) => {
    if (!product) return
    current.value = product
    returnFocus = document.activeElement
  },
)

const isOpen = computed(() => Boolean(props.product))
const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

function morphFrom(panel, origin) {
  const target = panel.getBoundingClientRect()
  const dx = origin.left + origin.width / 2 - (target.left + target.width / 2)
  const dy = origin.top + origin.height / 2 - (target.top + target.height / 2)
  const sx = origin.width / target.width
  const sy = origin.height / target.height
  return `translate(${dx}px, ${dy}px) scale(${sx}, ${sy})`
}

function onEnter(el, done) {
  const panel = el.querySelector('.sheet__panel')
  const content = el.querySelector('.sheet__content')
  if (reducedMotion()) return done()

  el.querySelector('.sheet__backdrop').animate({ opacity: [0, 1] }, { duration: 350, fill: 'both' })
  const from = props.origin
    ? morphFrom(panel, props.origin)
    : 'translateY(40px) scale(0.96)'
  panel.animate(
    [
      { transform: from, opacity: props.origin ? 1 : 0 },
      { transform: 'none', opacity: 1 },
    ],
    { duration: 620, easing: 'cubic-bezier(.16, 1, .3, 1)' },
  ).finished.then(done)
  content.animate(
    [
      { opacity: 0, transform: 'translateY(16px)', filter: 'blur(6px)' },
      { opacity: 1, transform: 'none', filter: 'blur(0)' },
    ],
    { duration: 480, delay: 220, easing: 'cubic-bezier(.16, 1, .3, 1)', fill: 'backwards' },
  )
}

function onAfterEnter() {
  closeButton.value?.focus()
}

function onLeave(el, done) {
  if (reducedMotion()) return done()
  el.querySelector('.sheet__backdrop').animate({ opacity: [1, 0] }, { duration: 300, fill: 'forwards' })
  el.querySelector('.sheet__panel')
    .animate(
      [
        { transform: 'none', opacity: 1, filter: 'blur(0)' },
        { transform: 'translateY(24px) scale(0.94)', opacity: 0, filter: 'blur(8px)' },
      ],
      { duration: 320, easing: 'cubic-bezier(.4, 0, 1, 1)', fill: 'forwards' },
    )
    .finished.then(done)
}

function onAfterLeave() {
  returnFocus?.focus?.({ preventScroll: true })
}

function onKeydown(event) {
  if (isOpen.value && event.key === 'Escape') emit('close')
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))

const add = () => emit('add', current.value.id, media.value.getBoundingClientRect())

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
      <div v-if="isOpen && current" class="sheet">
        <div class="sheet__backdrop" @click="emit('close')" />
        <section
          class="sheet__panel"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="`sheet-title-${current.id}`"
        >
          <div class="sheet__content">
            <div ref="media" class="sheet__media">
              <img :src="assetUrl(current.image)" :alt="current.name" width="400" height="300" />
            </div>

            <div class="sheet__info">
              <div class="sheet__top">
                <p class="label">{{ categoryLabel }} · {{ current.sku }}</p>
                <button
                  ref="closeButton"
                  class="icon-btn"
                  type="button"
                  aria-label="Закрити"
                  @click="emit('close')"
                >
                  <AppIcon name="close" :size="18" />
                </button>
              </div>

              <h2 :id="`sheet-title-${current.id}`" class="sheet__title">{{ current.name }}</h2>
              <p class="sheet__desc">{{ current.description }}</p>

              <dl class="sheet__specs">
                <div v-for="[name, value] in current.specs" :key="name">
                  <dt>{{ name }}</dt>
                  <dd class="mono">{{ value }}</dd>
                </div>
              </dl>

              <div class="sheet__buy">
                <span class="sheet__price num">{{ formatPrice(current.price) }}</span>
                <Transition name="swap" mode="out-in">
                  <QtyStepper
                    v-if="qty"
                    :value="qty"
                    :max="maxQty"
                    :label="current.name"
                    @increment="add"
                    @decrement="emit('decrement', current.id)"
                  />
                  <button v-else class="btn btn--primary" type="button" @click="add">
                    <AppIcon name="cart" :size="18" />
                    Додати в кошик
                  </button>
                </Transition>
              </div>
            </div>
          </div>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.sheet {
  position: fixed;
  inset: 0;
  z-index: 60;
  display: grid;
  place-items: center;
  padding: 32px;
}

.sheet__backdrop {
  position: absolute;
  inset: 0;
  background: rgb(0 0 20 / 0.72);
}

.sheet__panel {
  position: relative;
  width: min(1040px, 100%);
  max-height: calc(100dvh - 64px);
  overflow: auto;
  background: var(--bg);
  box-shadow: inset 0 0 0 1px var(--line-strong);
  clip-path: polygon(0 0, calc(100% - 24px) 0, 100% 24px, 100% 100%, 0 100%);
  transform-origin: center;
  will-change: transform;
}

.sheet__content {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
}

.sheet__media {
  display: grid;
  place-items: center;
  min-height: 100%;
  background:
    radial-gradient(closest-side, rgb(0 193 182 / 0.18), transparent),
    var(--surface);
  border-right: 1px solid var(--line);
}

.sheet__media img {
  width: 100%;
}

.sheet__info {
  display: flex;
  flex-direction: column;
  padding: 28px 32px 32px;
}

.sheet__top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.sheet__title {
  margin-top: 20px;
  font-size: clamp(22px, 2.6vw, 30px);
  line-height: 1.2;
}

.sheet__desc {
  margin-top: 12px;
  color: var(--text-muted);
}

.sheet__specs {
  margin: 28px 0 0;
  border-top: 1px solid var(--line);
}

.sheet__specs div {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  padding: 11px 0;
  border-bottom: 1px dashed var(--line);
  font-size: 14px;
}

.sheet__specs dt {
  color: var(--text-dim);
}

.sheet__specs dd {
  margin: 0;
}

.sheet__buy {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
  margin-top: auto;
  padding-top: 32px;
}

.sheet__price {
  font-family: var(--font-display);
  font-size: 28px;
}

.swap-enter-active,
.swap-leave-active {
  transition:
    opacity 0.2s,
    transform 0.3s var(--ease-out);
}

.swap-enter-from,
.swap-leave-to {
  opacity: 0;
  transform: translateY(8px);
}

@media (max-width: 760px) {
  .sheet {
    align-items: end;
    padding: 0;
  }

  .sheet__panel {
    max-height: 92dvh;
    clip-path: none;
  }

  .sheet__content {
    grid-template-columns: 1fr;
  }

  .sheet__media {
    aspect-ratio: 4 / 3;
    border-right: 0;
    border-bottom: 1px solid var(--line);
  }

  .sheet__info {
    padding: 20px 16px 16px;
  }
}
</style>
