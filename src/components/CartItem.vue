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
  grid-template-columns: 84px minmax(0, 1fr) auto;
  gap: 14px;
  padding: 14px;
  border-radius: var(--radius-m);
  background: rgb(255 255 255 / 0.035);
  border: 1px solid var(--line);
}

.item__thumb {
  position: relative;
  aspect-ratio: 1;
  border-radius: 12px;
  background: linear-gradient(160deg, #121a45, #0a0f2b);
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
  font-weight: 600;
  line-height: 1.3;
}

.item__unit {
  margin-top: 4px;
  font-size: 12px;
  color: var(--text-dim);
}

.item__stepper {
  margin-top: 10px;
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
}

.item__remove:hover {
  color: var(--danger);
}

.item__sum {
  font-size: 15px;
  font-weight: 600;
  white-space: nowrap;
}

@media (max-width: 420px) {
  .item {
    grid-template-columns: 64px minmax(0, 1fr) auto;
    gap: 10px;
    padding: 12px;
  }
}
</style>
