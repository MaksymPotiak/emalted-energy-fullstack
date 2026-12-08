<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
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

const committedSteps = () => {
  const [lo, hi] = model.value ?? [props.bounds.min, props.bounds.max]
  return [toStep(lo), toStep(hi)]
}

const steps = ref(committedSteps())
const loStep = computed(() => steps.value[0])
const hiStep = computed(() => steps.value[1])
const range = computed(() => [fromStep(loStep.value), fromStep(hiStep.value)])

let commitTimer

function commit() {
  clearTimeout(commitTimer)
  const [lo, hi] = steps.value
  const next = lo <= 0 && hi >= STEPS ? null : [fromStep(lo), fromStep(hi)]
  if (JSON.stringify(next) !== JSON.stringify(model.value)) model.value = next
}

function scheduleCommit() {
  clearTimeout(commitTimer)
  commitTimer = setTimeout(commit, 160)
}

watch(model, () => {
  const [lo, hi] = committedSteps()
  const [curLo, curHi] = steps.value
  if (fromStep(curLo) !== fromStep(lo) || fromStep(curHi) !== fromStep(hi)) steps.value = [lo, hi]
})

onBeforeUnmount(() => clearTimeout(commitTimer))

function onLo(event) {
  const step = Math.min(Number(event.target.value), hiStep.value - 20)
  event.target.value = step
  steps.value = [step, hiStep.value]
  scheduleCommit()
}

function onHi(event) {
  const step = Math.max(Number(event.target.value), loStep.value + 20)
  event.target.value = step
  steps.value = [loStep.value, step]
  scheduleCommit()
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
  left: `calc(7px + ${loStep.value / STEPS} * (100% - 14px))`,
  right: `calc(7px + ${1 - hiStep.value / STEPS} * (100% - 14px))`,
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
        @change="commit"
      />
      <input
        type="range"
        min="0"
        :max="STEPS"
        :value="hiStep"
        aria-label="Максимальна ціна"
        :aria-valuetext="formatPrice(range[1])"
        @input="onHi"
        @change="commit"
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
}

.price__values span {
  flex: 1;
  height: 1px;
  background: var(--line);
}

.price__hist {
  display: flex;
  align-items: flex-end;
  gap: 2px;
  height: 48px;
  margin-top: 14px;
  padding: 0 7px;
  border-bottom: 1px solid var(--line);
}

.price__bar {
  flex: 1;
  background: var(--surface-3);
  transition:
    height 0.45s var(--ease-out),
    background-color 0.25s;
}

.price__bar--active {
  background: var(--signal);
}

.price__bar--active.price__bar--empty {
  background: rgb(0 255 185 / 0.25);
}

.price__track {
  position: relative;
  height: 28px;
}

.price__track::before,
.price__fill {
  content: '';
  position: absolute;
  top: 50%;
  height: 2px;
  translate: 0 -50%;
}

.price__track::before {
  left: 7px;
  right: 7px;
  background: var(--line-strong);
}

.price__fill {
  background: var(--signal);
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
  width: 14px;
  height: 22px;
  border: 0;
  border-radius: 0;
  background: var(--text);
  box-shadow: inset 0 0 0 4px var(--bg);
  cursor: ew-resize;
  pointer-events: auto;
  -webkit-appearance: none;
}

.price__track input::-moz-range-thumb {
  width: 14px;
  height: 22px;
  border: 0;
  border-radius: 0;
  background: var(--text);
  box-shadow: inset 0 0 0 4px var(--bg);
  cursor: ew-resize;
  pointer-events: auto;
}

.price__track input:active::-webkit-slider-thumb,
.price__track input:focus-visible::-webkit-slider-thumb {
  background: var(--signal);
}

.price__track input:focus-visible {
  outline: none;
}
</style>
