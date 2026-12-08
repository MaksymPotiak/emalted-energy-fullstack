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
}

.segmented--vertical {
  flex-direction: column;
  border-top: 1px solid var(--line);
}

.segmented__indicator {
  position: absolute;
  top: 0;
  left: 0;
  background: var(--signal-dim);
  transition:
    transform 0.45s var(--ease-out),
    width 0.45s var(--ease-out),
    height 0.45s var(--ease-out),
    opacity 0.3s;
  pointer-events: none;
}

.segmented__indicator::after {
  content: '';
  position: absolute;
  background: var(--signal);
}

.segmented--vertical .segmented__indicator::after {
  top: 0;
  bottom: 0;
  left: 0;
  width: 2px;
}

.segmented:not(.segmented--vertical) .segmented__indicator::after {
  left: 0;
  right: 0;
  bottom: 0;
  height: 2px;
}

.segmented__option {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-height: 40px;
  padding: 8px 14px;
  font-size: 14px;
  text-align: left;
  color: var(--text-muted);
  transition: color 0.2s;
}

.segmented--vertical .segmented__option {
  border-bottom: 1px solid var(--line);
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
  color: var(--signal);
}

.segmented--fill {
  display: grid;
  grid-auto-columns: 1fr;
  grid-auto-flow: column;
  box-shadow: inset 0 0 0 1px var(--line);
}

.segmented--fill .segmented__option {
  justify-content: center;
  padding: 8px 6px;
}

.segmented--fill .segmented__option + .segmented__option {
  border-left: 1px solid var(--line);
}

.segmented--scroll {
  flex-wrap: nowrap;
  margin: 0 calc(var(--page-pad) * -1);
  padding: 0 var(--page-pad);
  overflow-x: auto;
  scrollbar-width: none;
  border-bottom: 1px solid var(--line);
}

.segmented--scroll::-webkit-scrollbar {
  display: none;
}

.segmented--scroll .segmented__option {
  flex: none;
}
</style>
