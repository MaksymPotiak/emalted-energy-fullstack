<script setup>
defineProps({
  title: { type: String, required: true },
  text: { type: String, default: '' },
  tone: { type: String, default: 'neutral' },
  mark: { type: String, default: '0' },
})
</script>

<template>
  <div class="empty" :class="`empty--${tone}`" role="status">
    <p class="empty__mark" aria-hidden="true">{{ mark }}</p>
    <p class="empty__title">{{ title }}</p>
    <p v-if="text" class="empty__text">{{ text }}</p>
    <div v-if="$slots.default" class="empty__actions">
      <slot />
    </div>
  </div>
</template>

<style scoped>
.empty {
  display: grid;
  justify-items: start;
  padding: clamp(32px, 6vw, 64px) 0;
}

.empty__mark {
  font-family: var(--font-display);
  font-size: clamp(56px, 9vw, 112px);
  line-height: 1;
  color: transparent;
  -webkit-text-stroke: 1px var(--line-strong);
}

.empty--error .empty__mark {
  -webkit-text-stroke-color: var(--danger);
}

.empty__title {
  margin-top: 20px;
  font-size: 20px;
  font-weight: 500;
}

.empty__text {
  max-width: 40ch;
  margin-top: 6px;
  color: var(--text-muted);
}

.empty__actions {
  margin-top: 24px;
}
</style>
