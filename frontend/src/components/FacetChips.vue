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
  display: grid;
  grid-template-columns: 1fr 1fr;
  border-top: 1px solid var(--line);
  border-left: 1px solid var(--line);
}

.facet {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
  height: 40px;
  padding: 0 12px;
  font-size: 13px;
  text-align: left;
  color: var(--text-muted);
  border-right: 1px solid var(--line);
  border-bottom: 1px solid var(--line);
  transition:
    color 0.2s,
    background-color 0.2s,
    opacity 0.2s;
}

.facet:hover:not(:disabled) {
  color: var(--text);
  background: var(--surface);
}

.facet:disabled {
  opacity: 0.35;
  cursor: default;
}

.facet__dot {
  position: relative;
  flex: none;
  width: 12px;
  height: 12px;
  box-shadow: inset 0 0 0 1px var(--text-dim);
  transition:
    background-color 0.2s,
    box-shadow 0.2s;
}

.facet__count {
  margin-left: auto;
  font-size: 11px;
  color: var(--text-dim);
}

.facet--on {
  color: var(--text);
  background: var(--signal-dim);
}

.facet--on .facet__dot {
  background: var(--signal);
  box-shadow: none;
}

.facet--on .facet__dot::after {
  content: '';
  position: absolute;
  left: 4px;
  top: 1px;
  width: 4px;
  height: 7px;
  border: solid var(--bg);
  border-width: 0 1.5px 1.5px 0;
  rotate: 45deg;
}

.facet--on .facet__count {
  color: var(--signal);
}
</style>
