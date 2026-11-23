<script setup>
import { computed } from 'vue'
import { formatPrice } from '@/utils/format'

const props = defineProps({
  bounds: { type: Object, required: true },
  sample: { type: Array, required: true },
})

const model = defineModel({ type: Array, default: null })

const STEPS = 1000
const BINS = 16

const logMin = computed(() => Math.log(props.bounds.min))
const logSpan = computed(() => Math.log(props.bounds.max) - logMin.value || 1)

const toStep = (value) => Math.round(((Math.log(value) - logMin.value) / logSpan.value) * STEPS)

function niceRound(value) {
  const magnitude = 10 ** Math.max(0, Math.floor(Math.log10(value)) - 1)
  return Math.round(value / magnitude) * magnitude
}

function fromStep(step) {
  if (step <= 0) return props.bounds.min
  if (step >= STEPS) return props.bounds.max
  return niceRound(Math.exp(logMin.value + (step / STEPS) * logSpan.value))
}

const range = computed(() => model.value ?? [props.bounds.min, props.bounds.max])
const loStep = computed(() => toStep(range.value[0]))
const hiStep = computed(() => toStep(range.value[1]))

function update(lo, hi) {
  const full = lo <= props.bounds.min && hi >= props.bounds.max
  model.value = full ? null : [lo, hi]
}

function onLo(event) {
  const step = Math.min(Number(event.target.value), hiStep.value - 20)
  event.target.value = step
  update(fromStep(step), range.value[1])
}

function onHi(event) {
  const step = Math.max(Number(event.target.value), loStep.value + 20)
  event.target.value = step
  update(range.value[0], fromStep(step))
}

const bins = computed(() => {
  const counts = Array(BINS).fill(0)
  for (const price of props.sample) {
    const index = Math.min(BINS - 1, Math.floor((toStep(price) / STEPS) * BINS))
    counts[index]++
  }
  const peak = Math.max(1, ...counts)
  return counts.map((count, i) => {
    const start = (i / BINS) * STEPS
    const end = ((i + 1) / BINS) * STEPS
    return {
      height: count ? 18 + (count / peak) * 82 : 6,
      active: end > loStep.value && start < hiStep.value,
      filled: count > 0,
    }
  })
})

const fillStyle = computed(() => ({
  left: `calc(9px + ${loStep.value / STEPS} * (100% - 18px))`,
  right: `calc(9px + ${1 - hiStep.value / STEPS} * (100% - 18px))`,
}))
</script>

<template>
  <div class="price">
    <div class="price__values num">
      <output>{{ formatPrice(range[0]) }}</output>
      <span aria-hidden="true" />
      <output>{{ formatPrice(range[1]) }}</output>
    </div>

    <div class="price__hist" aria-hidden="true">
      <span
        v-for="(bin, i) in bins"
        :key="i"
        class="price__bar"
        :class="{ 'price__bar--active': bin.active, 'price__bar--empty': !bin.filled }"
        :style="{ height: `${bin.height}%` }"
      />
    </div>

    <div class="price__track">
      <span class="price__fill" :style="fillStyle" />
      <input
        type="range"
        min="0"
        :max="STEPS"
        :value="loStep"
        aria-label="Мінімальна ціна"
        :aria-valuetext="formatPrice(range[0])"
        @input="onLo"
      />
      <input
        type="range"
        min="0"
        :max="STEPS"
        :value="hiStep"
        aria-label="Максимальна ціна"
        :aria-valuetext="formatPrice(range[1])"
        @input="onHi"
      />
    </div>
  </div>
</template>

<style scoped>
.price__values {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  font-size: 14px;
  font-weight: 500;
}

.price__values span {
  flex: 1;
  height: 1px;
  background: linear-gradient(90deg, transparent, var(--line-strong), transparent);
}

.price__hist {
  display: flex;
  align-items: flex-end;
  gap: 3px;
  height: 44px;
  margin-top: 14px;
  padding: 0 9px;
}

.price__bar {
  flex: 1;
  border-radius: 3px 3px 1px 1px;
  background: rgb(255 255 255 / 0.1);
  transition:
    height 0.5s var(--ease-spring),
    background-color 0.3s;
}

.price__bar--active {
  background: linear-gradient(180deg, var(--cyan), rgb(139 92 255 / 0.6));
}

.price__bar--active.price__bar--empty {
  background: rgb(49 182 255 / 0.25);
}

.price__track {
  position: relative;
  height: 24px;
  margin-top: 2px;
}

.price__track::before,
.price__fill {
  content: '';
  position: absolute;
  top: 50%;
  height: 3px;
  border-radius: 3px;
  translate: 0 -50%;
}

.price__track::before {
  left: 9px;
  right: 9px;
  background: rgb(255 255 255 / 0.1);
}

.price__fill {
  background: var(--grad-accent);
  box-shadow: 0 0 12px rgb(49 182 255 / 0.5);
}

.price__track input {
  position: absolute;
  inset: 0;
  width: 100%;
  margin: 0;
  background: none;
  pointer-events: none;
  appearance: none;
  -webkit-appearance: none;
}

.price__track input::-webkit-slider-runnable-track {
  background: none;
}

.price__track input::-webkit-slider-thumb {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: var(--text);
  border: 0;
  box-shadow:
    0 0 0 4px rgb(49 182 255 / 0.25),
    0 4px 12px rgb(0 0 0 / 0.5);
  cursor: grab;
  pointer-events: auto;
  -webkit-appearance: none;
  transition: box-shadow 0.25s, transform 0.3s var(--ease-spring);
}

.price__track input::-moz-range-thumb {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: var(--text);
  border: 0;
  box-shadow:
    0 0 0 4px rgb(49 182 255 / 0.25),
    0 4px 12px rgb(0 0 0 / 0.5);
  cursor: grab;
  pointer-events: auto;
}

.price__track input:active::-webkit-slider-thumb {
  cursor: grabbing;
  transform: scale(1.15);
  box-shadow:
    0 0 0 7px rgb(49 182 255 / 0.3),
    0 4px 12px rgb(0 0 0 / 0.5);
}

.price__track input:focus-visible {
  outline: none;
}

.price__track input:focus-visible::-webkit-slider-thumb {
  box-shadow: 0 0 0 4px var(--cyan);
}
</style>
