<script setup>
defineProps({
  title: { type: String, required: true },
  text: { type: String, default: '' },
  tone: { type: String, default: 'neutral' },
})
</script>

<template>
  <div class="empty" :class="`empty--${tone}`" role="status">
    <div class="empty__glyph" aria-hidden="true">
      <span />
      <span />
      <span />
    </div>
    <p class="empty__title">{{ title }}</p>
    <p v-if="text" class="empty__text">{{ text }}</p>
    <div v-if="$slots.default" class="empty__actions">
      <slot />
    </div>
  </div>
</template>

<style scoped>
.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  padding: clamp(40px, 8vw, 72px) 24px;
}

.empty__glyph {
  position: relative;
  width: 76px;
  height: 76px;
  margin-bottom: 24px;
}

.empty__glyph span {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  border: 1px solid rgb(49 182 255 / 0.5);
  animation: pulse 3s var(--ease-out) infinite;
}

.empty__glyph span:nth-child(2) {
  animation-delay: 1s;
}

.empty__glyph span:nth-child(3) {
  inset: 26px;
  border: 0;
  background: var(--grad-accent);
  box-shadow: 0 0 24px rgb(49 182 255 / 0.6);
  animation: none;
}

.empty--error .empty__glyph span {
  border-color: rgb(255 92 122 / 0.5);
}

.empty--error .empty__glyph span:nth-child(3) {
  background: var(--danger);
  box-shadow: 0 0 24px rgb(255 92 122 / 0.6);
}

.empty__title {
  font-size: 20px;
  font-weight: 600;
  letter-spacing: -0.01em;
}

.empty__text {
  max-width: 36ch;
  margin-top: 8px;
  color: var(--text-muted);
}

.empty__actions {
  margin-top: 24px;
}

@keyframes pulse {
  from {
    transform: scale(0.4);
    opacity: 1;
  }
  to {
    transform: scale(1.2);
    opacity: 0;
  }
}
</style>
