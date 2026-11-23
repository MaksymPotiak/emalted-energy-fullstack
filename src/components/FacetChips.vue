<script setup>
defineProps({
  options: { type: Array, required: true },
  label: { type: String, required: true },
})

const model = defineModel({ type: Array, required: true })

function toggle(value) {
  model.value = model.value.includes(value)
    ? model.value.filter((v) => v !== value)
    : [...model.value, value]
}
</script>

<template>
  <div class="facets" role="group" :aria-label="label">
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      class="facet"
      :class="{ 'facet--on': model.includes(option.value) }"
      :aria-pressed="model.includes(option.value)"
      :disabled="!option.count && !model.includes(option.value)"
      @click="toggle(option.value)"
    >
      <span class="facet__dot" aria-hidden="true" />
      {{ option.label }}
      <span class="facet__count mono">{{ option.count }}</span>
    </button>
  </div>
</template>

<style scoped>
.facets {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.facet {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 34px;
  padding: 0 12px 0 10px;
  border-radius: 999px;
  font-size: 13px;
  color: var(--text-muted);
  background: rgb(255 255 255 / 0.03);
  border: 1px solid var(--line);
  transition:
    color 0.2s,
    background-color 0.25s,
    border-color 0.25s,
    transform 0.35s var(--ease-spring),
    opacity 0.25s;
}

.facet:hover:not(:disabled) {
  color: var(--text);
  border-color: var(--line-strong);
}

.facet:active:not(:disabled) {
  transform: scale(0.94);
}

.facet:disabled {
  opacity: 0.35;
  cursor: default;
}

.facet__dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  border: 1px solid var(--text-dim);
  transition:
    background-color 0.25s,
    box-shadow 0.25s,
    border-color 0.25s;
}

.facet__count {
  font-size: 11px;
  color: var(--text-dim);
}

.facet--on {
  color: var(--text);
  background: rgb(44 229 200 / 0.1);
  border-color: rgb(44 229 200 / 0.5);
}

.facet--on .facet__dot {
  border-color: var(--teal);
  background: var(--teal);
  box-shadow: 0 0 10px var(--teal);
}

.facet--on .facet__count {
  color: var(--teal);
}
</style>
