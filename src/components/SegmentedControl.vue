<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  options: { type: Array, required: true },
  label: { type: String, required: true },
  layout: { type: String, default: 'wrap' },
})

const model = defineModel({ type: String, required: true })

const root = ref(null)
const indicator = ref({ opacity: 0 })

function measure() {
  const active = root.value?.querySelector('[aria-checked="true"]')
  if (!active) {
    indicator.value = { opacity: 0 }
    return
  }
  indicator.value = {
    opacity: 1,
    width: `${active.offsetWidth}px`,
    height: `${active.offsetHeight}px`,
    transform: `translate(${active.offsetLeft}px, ${active.offsetTop}px)`,
  }
}

watch([model, () => props.options], () => nextTick(measure), { deep: true })

let observer
onMounted(() => {
  measure()
  observer = new ResizeObserver(measure)
  observer.observe(root.value)
})
onBeforeUnmount(() => observer?.disconnect())

function onKeydown(event) {
  const step = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[event.key]
  if (!step) return
  event.preventDefault()
  const index = props.options.findIndex((o) => o.value === model.value)
  const next = props.options[(index + step + props.options.length) % props.options.length]
  model.value = next.value
  nextTick(() => root.value.querySelector('[aria-checked="true"]')?.focus())
}

watch(model, () =>
  nextTick(() =>
    root.value
      ?.querySelector('[aria-checked="true"]')
      ?.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' }),
  ),
)
</script>

<template>
  <div
    ref="root"
    class="segmented"
    :class="`segmented--${layout}`"
    role="radiogroup"
    :aria-label="label"
    @keydown="onKeydown"
  >
    <span class="segmented__indicator" :style="indicator" aria-hidden="true" />
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      role="radio"
      class="segmented__option"
      :aria-checked="option.value === model"
      :tabindex="option.value === model ? 0 : -1"
      @click="model = option.value"
    >
      <span>{{ option.label }}</span>
      <span v-if="option.meta !== undefined" class="segmented__meta mono">{{ option.meta }}</span>
    </button>
  </div>
</template>

<style scoped>
.segmented {
  position: relative;
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

.segmented--vertical {
  flex-direction: column;
}

.segmented--fill {
  display: grid;
  grid-auto-columns: 1fr;
  grid-auto-flow: column;
  padding: 4px;
  border-radius: 16px;
  background: rgb(255 255 255 / 0.03);
  border: 1px solid var(--line);
}

.segmented--fill .segmented__option {
  justify-content: center;
  padding: 8px 6px;
}

.segmented--scroll {
  flex-wrap: nowrap;
  margin: 0 -18px;
  padding: 0 18px;
  overflow-x: auto;
  scrollbar-width: none;
  scroll-padding-inline: 18px;
}

.segmented--scroll::-webkit-scrollbar {
  display: none;
}

.segmented--scroll .segmented__option {
  flex: none;
}

.segmented__indicator {
  position: absolute;
  top: 0;
  left: 0;
  border-radius: 12px;
  border: 1px solid transparent;
  background:
    linear-gradient(var(--ink-800), var(--ink-800)) padding-box,
    var(--grad-accent) border-box;
  box-shadow: 0 8px 30px -12px rgb(49 182 255 / 0.6);
  transition:
    transform 0.55s var(--ease-spring),
    width 0.55s var(--ease-spring),
    height 0.55s var(--ease-spring),
    opacity 0.3s;
  pointer-events: none;
}

.segmented__option {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-height: 40px;
  padding: 8px 14px;
  border-radius: 12px;
  font-size: 14px;
  font-weight: 500;
  text-align: left;
  color: var(--text-muted);
  transition: color 0.25s;
}

.segmented__option:hover,
.segmented__option[aria-checked='true'] {
  color: var(--text);
}

.segmented__meta {
  font-size: 12px;
  color: var(--text-dim);
}

.segmented__option[aria-checked='true'] .segmented__meta {
  color: var(--teal);
}
</style>
