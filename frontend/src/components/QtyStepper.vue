<script setup>
import AppIcon from './AppIcon.vue'

defineProps({
  value: { type: Number, required: true },
  max: { type: Number, required: true },
  label: { type: String, required: true },
})

const emit = defineEmits(['increment', 'decrement'])
</script>

<template>
  <div class="stepper" role="group" :aria-label="`Кількість: ${label}`">
    <button
      class="stepper__btn"
      type="button"
      aria-label="Зменшити кількість"
      :disabled="value <= 1"
      @click="emit('decrement')"
    >
      <AppIcon name="minus" :size="16" />
    </button>
    <Transition name="roll" mode="out-in">
      <output :key="value" class="stepper__value mono" aria-live="polite">{{ value }}</output>
    </Transition>
    <button
      class="stepper__btn"
      type="button"
      aria-label="Збільшити кількість"
      :disabled="value >= max"
      @click="emit('increment')"
    >
      <AppIcon name="plus" :size="16" />
    </button>
  </div>
</template>

<style scoped>
.stepper {
  display: inline-flex;
  align-items: center;
  height: 34px;
  box-shadow: inset 0 0 0 1px var(--line-strong);
}

.stepper__btn {
  display: grid;
  place-items: center;
  width: 34px;
  height: 34px;
  color: var(--text-muted);
  transition:
    color 0.2s,
    background-color 0.2s;
}

.stepper__btn:hover:not(:disabled) {
  color: var(--bg);
  background: var(--signal);
}

.stepper__btn:disabled {
  opacity: 0.3;
  cursor: default;
}

.stepper__value {
  min-width: 34px;
  height: 34px;
  display: grid;
  place-items: center;
  font-size: 14px;
  border-inline: 1px solid var(--line-strong);
}

.roll-enter-active,
.roll-leave-active {
  transition:
    transform 0.2s var(--ease-out),
    opacity 0.15s;
}

.roll-enter-from {
  transform: translateY(-8px);
  opacity: 0;
}

.roll-leave-to {
  transform: translateY(8px);
  opacity: 0;
}
</style>
