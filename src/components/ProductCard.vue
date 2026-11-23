<script setup>
import { computed, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import { assetUrl, formatPrice } from '@/utils/format'
import { highlightParts } from '@/utils/highlight'

const props = defineProps({
  product: { type: Object, required: true },
  categoryLabel: { type: String, required: true },
  qty: { type: Number, default: 0 },
  highlight: { type: Array, default: () => [] },
})

const titleParts = computed(() => highlightParts(props.product.name, props.highlight))

const emit = defineEmits(['add', 'open'])

const card = ref(null)
const media = ref(null)

function onPointerMove(event) {
  const rect = card.value.getBoundingClientRect()
  card.value.style.setProperty('--mx', `${event.clientX - rect.left}px`)
  card.value.style.setProperty('--my', `${event.clientY - rect.top}px`)
}

const open = () => emit('open', props.product.id, card.value.getBoundingClientRect())
const add = () => emit('add', props.product.id, media.value.getBoundingClientRect())
</script>

<template>
  <article ref="card" class="card" @pointermove="onPointerMove">
    <button class="card__open" type="button" :aria-label="`${product.name}: докладніше`" @click="open">
      <span ref="media" class="card__media">
        <img :src="assetUrl(product.image)" :alt="product.name" width="400" height="300" loading="lazy" />
      </span>
    </button>

    <div class="card__body">
      <p class="card__meta">
        <span class="eyebrow">{{ categoryLabel }}</span>
        <span class="card__sku mono">{{ product.sku }}</span>
      </p>
      <h3 class="card__title">
        <template v-for="(part, i) in titleParts" :key="i">
          <mark v-if="part.hit">{{ part.text }}</mark>
          <template v-else>{{ part.text }}</template>
        </template>
      </h3>
      <ul class="card__specs">
        <li v-for="[, value] in product.specs.slice(0, 2)" :key="value" class="mono">{{ value }}</li>
      </ul>
    </div>

    <footer class="card__footer">
      <span class="card__price num">{{ formatPrice(product.price) }}</span>
      <button
        class="card__add"
        :class="{ 'card__add--in': qty }"
        type="button"
        :aria-label="`Додати ${product.name} у кошик`"
        @click="add"
      >
        <AppIcon name="plus" :size="18" />
        <Transition name="qty" mode="out-in">
          <span :key="qty" class="card__add-label">{{ qty ? `У кошику · ${qty}` : 'У кошик' }}</span>
        </Transition>
      </button>
    </footer>
  </article>
</template>

<style scoped>
.card {
  --mx: 50%;
  --my: 0%;
  position: relative;
  display: flex;
  flex-direction: column;
  min-width: 0;
  border-radius: var(--radius-l);
  background: linear-gradient(180deg, rgb(255 255 255 / 0.045), rgb(255 255 255 / 0.015));
  border: 1px solid var(--line);
  isolation: isolate;
  transition:
    transform 0.5s var(--ease-out),
    border-color 0.3s;
}

.card::before {
  content: '';
  position: absolute;
  inset: -1px;
  z-index: -1;
  border-radius: inherit;
  padding: 1px;
  background: radial-gradient(260px circle at var(--mx) var(--my), rgb(49 182 255 / 0.7), transparent 70%);
  mask:
    linear-gradient(#000 0 0) content-box,
    linear-gradient(#000 0 0);
  mask-composite: exclude;
  opacity: 0;
  transition: opacity 0.35s;
}

.card::after {
  content: '';
  position: absolute;
  inset: 0;
  z-index: -1;
  border-radius: inherit;
  background: radial-gradient(420px circle at var(--mx) var(--my), rgb(139 92 255 / 0.12), transparent 60%);
  opacity: 0;
  transition: opacity 0.35s;
}

.card:hover {
  transform: translateY(-4px);
}

.card:hover::before,
.card:hover::after {
  opacity: 1;
}

.card__open {
  display: block;
  padding: 10px 10px 0;
  border-radius: var(--radius-l) var(--radius-l) 0 0;
}

.card__media {
  display: grid;
  place-items: center;
  aspect-ratio: 4 / 3;
  border-radius: 18px;
  background:
    radial-gradient(circle at 50% 35%, rgb(49 182 255 / 0.16), transparent 65%),
    linear-gradient(160deg, #121a45, #0a0f2b);
  overflow: hidden;
}

.card__media img {
  width: 108%;
  max-width: none;
  transition: transform 0.7s var(--ease-out);
}

.card:hover .card__media img {
  transform: scale(1.06) translateY(-4px);
}

.card__body {
  flex: 1;
  padding: 16px 18px 0;
}

.card__meta {
  display: flex;
  justify-content: space-between;
  gap: 8px;
}

.card__sku {
  font-size: 11px;
  color: var(--text-dim);
}

.card__title {
  margin-top: 8px;
  font-size: 17px;
  font-weight: 600;
  line-height: 1.3;
  letter-spacing: -0.01em;
}

.card__title mark {
  color: inherit;
  border-radius: 4px;
  background: linear-gradient(90deg, rgb(44 229 200 / 0.28), rgb(49 182 255 / 0.28));
  box-shadow: 0 0 0 2px rgb(44 229 200 / 0.12);
}

.card__specs {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin: 12px 0 0;
  padding: 0;
  list-style: none;
}

.card__specs li {
  padding: 4px 8px;
  border-radius: 7px;
  font-size: 11px;
  color: var(--text-muted);
  background: rgb(255 255 255 / 0.05);
}

.card__footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 18px;
}

.card__price {
  font-size: 18px;
  font-weight: 600;
  white-space: nowrap;
}

.card__add {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 40px;
  padding: 0 14px 0 12px;
  border-radius: 999px;
  font-size: 14px;
  font-weight: 600;
  white-space: nowrap;
  color: #041022;
  background: var(--grad-accent);
  background-size: 160% 100%;
  transition:
    background-position 0.5s var(--ease-out),
    transform 0.35s var(--ease-spring);
}

.card__add:hover {
  background-position: 100% 0;
}

.card__add:active {
  transform: scale(0.92);
}

.card__add--in {
  color: var(--text);
  background: rgb(44 229 200 / 0.12);
  box-shadow: inset 0 0 0 1px rgb(44 229 200 / 0.45);
}

.qty-enter-active,
.qty-leave-active {
  transition:
    opacity 0.2s,
    transform 0.3s var(--ease-out);
}

.qty-enter-from {
  opacity: 0;
  transform: translateY(6px);
}

.qty-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}
</style>
