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
  height: 36px;
  border-radius: 999px;
  background: rgb(255 255 255 / 0.05);
  border: 1px solid var(--line);
}

.stepper__btn {
  display: grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  color: var(--text-muted);
  transition:
    color 0.2s,
    background-color 0.2s,
    transform 0.3s var(--ease-spring);
}

.stepper__btn:hover:not(:disabled) {
  color: var(--text);
  background: rgb(255 255 255 / 0.08);
}

.stepper__btn:active:not(:disabled) {
  transform: scale(0.85);
}

.stepper__btn:disabled {
  opacity: 0.3;
  cursor: default;
}

.stepper__value {
  min-width: 26px;
  text-align: center;
  font-size: 14px;
  font-weight: 600;
}

.roll-enter-active,
.roll-leave-active {
  transition:
    transform 0.22s var(--ease-out),
    opacity 0.18s;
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
