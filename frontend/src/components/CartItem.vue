<script setup>
import AppIcon from './AppIcon.vue'
import QtyStepper from './QtyStepper.vue'
import { assetUrl, formatPrice } from '@/utils/format'

defineProps({
  line: { type: Object, required: true },
  maxQty: { type: Number, required: true },
})

const emit = defineEmits(['increment', 'decrement', 'remove'])
</script>

<template>
  <li class="item">
    <div class="item__thumb">
      <img :src="assetUrl(line.image)" :alt="line.name" width="400" height="300" />
    </div>
    <div class="item__info">
      <p class="item__name">{{ line.name }}</p>
      <p class="item__unit mono">{{ formatPrice(line.price) }} / шт.</p>
      <QtyStepper
        class="item__stepper"
        :value="line.qty"
        :max="maxQty"
        :label="line.name"
        @increment="emit('increment', line.id)"
        @decrement="emit('decrement', line.id)"
      />
    </div>
    <div class="item__side">
      <button
        class="icon-btn item__remove"
        type="button"
        :aria-label="`Видалити ${line.name} з кошика`"
        @click="emit('remove', line.id)"
      >
        <AppIcon name="trash" :size="17" />
      </button>
      <span class="item__sum num">{{ formatPrice(line.sum) }}</span>
    </div>
  </li>
</template>

<style scoped>
.item {
  display: grid;
  grid-template-columns: 88px minmax(0, 1fr) auto;
  gap: 16px;
  padding: 18px 0;
  border-bottom: 1px solid var(--line);
  background: var(--bg);
}

.item__thumb {
  position: relative;
  aspect-ratio: 1;
  background: var(--surface);
  overflow: hidden;
}

.item__thumb img {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 150%;
  max-width: none;
  height: auto;
  translate: -50% -50%;
}

.item__name {
  font-size: 15px;
  font-weight: 500;
  line-height: 1.3;
}

.item__unit {
  margin-top: 4px;
  font-size: 12px;
  color: var(--text-dim);
}

.item__stepper {
  margin-top: 12px;
}

.item__side {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  justify-content: space-between;
}

.item__remove {
  width: 34px;
  height: 34px;
  box-shadow: none;
}

.item__remove:hover {
  color: var(--danger);
  background: none;
}

.item__sum {
  font-family: var(--font-display);
  font-size: 15px;
  white-space: nowrap;
}

@media (max-width: 420px) {
  .item {
    grid-template-columns: 64px minmax(0, 1fr) auto;
    gap: 12px;
  }
}
</style>
