<script setup>
import { computed, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import { assetUrl, formatPrice } from '@/utils/format'
import { highlightParts } from '@/utils/highlight'

const props = defineProps({
  product: { type: Object, required: true },
  categoryLabel: { type: String, required: true },
  index: { type: Number, required: true },
  qty: { type: Number, default: 0 },
  highlight: { type: Array, default: () => [] },
})

const emit = defineEmits(['add', 'open'])

const card = ref(null)
const media = ref(null)

const titleParts = computed(() => highlightParts(props.product.name, props.highlight))
const position = computed(() => String(props.index + 1).padStart(2, '0'))

const open = () => emit('open', props.product.id, card.value.getBoundingClientRect())
const add = () => emit('add', props.product.id, media.value.getBoundingClientRect())
</script>

<template>
  <article ref="card" class="card">
    <header class="card__head label">
      <span class="num">{{ position }}</span>
      <span>{{ product.sku }}</span>
    </header>

    <button class="card__open" type="button" :aria-label="`${product.name}: докладніше`" @click="open">
      <span ref="media" class="card__media">
        <img :src="assetUrl(product.image)" :alt="product.name" width="400" height="300" loading="lazy" />
      </span>
    </button>

    <div class="card__body">
      <p class="card__category">{{ categoryLabel }}</p>
      <h3 class="card__title">
        <template v-for="(part, i) in titleParts" :key="i">
          <mark v-if="part.hit">{{ part.text }}</mark>
          <template v-else>{{ part.text }}</template>
        </template>
      </h3>
      <dl class="card__specs">
        <div v-for="[name, value] in product.specs.slice(0, 2)" :key="name">
          <dt>{{ name }}</dt>
          <dd class="mono">{{ value }}</dd>
        </div>
      </dl>
    </div>

    <footer class="card__foot">
      <span class="card__price num">{{ formatPrice(product.price) }}</span>
      <button
        class="card__add"
        :class="{ 'card__add--in': qty }"
        type="button"
        :aria-label="`Додати ${product.name} у кошик`"
        @click="add"
      >
        <Transition name="swap" mode="out-in">
          <span v-if="qty" :key="qty" class="num">{{ qty }}</span>
          <AppIcon v-else name="plus" :size="20" />
        </Transition>
      </button>
    </footer>
  </article>
</template>

<style scoped>
.card {
  position: relative;
  display: flex;
  flex-direction: column;
  min-width: 0;
  border-right: 1px solid var(--line);
  border-bottom: 1px solid var(--line);
  background: rgb(0 0 40 / 0.35);
  transition: background-color 0.35s;
}

.card::before {
  content: '';
  position: absolute;
  top: -1px;
  left: 0;
  right: 0;
  height: 2px;
  background: var(--signal);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.5s var(--ease-out);
}

.card:hover {
  background: var(--surface);
}

.card:hover::before {
  transform: scaleX(1);
}

.card__head {
  display: flex;
  justify-content: space-between;
  padding: 14px 18px 0;
}

.card__head .num {
  color: var(--text-muted);
}

.card__open {
  display: block;
  padding: 6px 18px 0;
}

.card__media {
  display: grid;
  place-items: center;
  aspect-ratio: 4 / 3;
  overflow: hidden;
}

.card__media img {
  width: 108%;
  max-width: none;
  transition: transform 0.7s var(--ease-out);
}

.card:hover .card__media img {
  transform: translateY(-6px);
}

.card__body {
  flex: 1;
  padding: 4px 18px 0;
}

.card__category {
  font-size: 13px;
  color: var(--text-dim);
}

.card__title {
  margin-top: 4px;
  font-size: 18px;
  font-weight: 500;
  line-height: 1.3;
}

.card__title mark {
  color: var(--bg);
  background: var(--signal);
}

.card__specs {
  margin: 16px 0 0;
  border-top: 1px solid var(--line);
}

.card__specs div {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 8px 0;
  border-bottom: 1px dashed var(--line);
  font-size: 13px;
}

.card__specs dt {
  color: var(--text-dim);
}

.card__specs dd {
  margin: 0;
  text-align: right;
  font-size: 12px;
  color: var(--text-muted);
}

.card__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 16px 0 0 18px;
}

.card__price {
  font-family: var(--font-display);
  font-size: 19px;
  white-space: nowrap;
}

.card__add {
  display: grid;
  place-items: center;
  width: 56px;
  height: 56px;
  margin: 0 -1px -1px 0;
  color: var(--bg);
  background: var(--signal);
  font-family: var(--font-display);
  font-size: 17px;
  clip-path: polygon(var(--cut) 0, 100% 0, 100% 100%, 0 100%, 0 var(--cut));
  transition: background-color 0.25s;
}

.card__add:hover {
  background: #7dffd9;
}

.card__add:active {
  background: var(--petrol);
}

.card__add--in {
  color: var(--signal);
  background: var(--signal-dim);
  box-shadow: inset 0 0 0 1px var(--signal);
}

.card__add--in:hover {
  background: rgb(0 255 185 / 0.2);
}

.swap-enter-active,
.swap-leave-active {
  transition:
    transform 0.25s var(--ease-out),
    opacity 0.2s;
}

.swap-enter-from {
  opacity: 0;
  transform: translateY(10px);
}

.swap-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}
</style>
