<script setup>
import AppIcon from './AppIcon.vue'

defineProps({
  tokens: { type: Array, required: true },
})

const emit = defineEmits(['remove', 'clear'])
</script>

<template>
  <div class="active" aria-label="Активні фільтри">
    <TransitionGroup tag="ul" name="token" class="active__list">
      <li v-for="token in tokens" :key="token.key" class="token" :class="{ 'token--smart': token.fromQuery }">
        <svg v-if="token.fromQuery" class="token__spark" viewBox="0 0 16 16" aria-hidden="true">
          <path d="M8 1.5l1.6 4.9 4.9 1.6-4.9 1.6L8 14.5l-1.6-4.9L1.5 8l4.9-1.6z" />
        </svg>
        <span>{{ token.label }}</span>
        <button type="button" class="token__remove" :aria-label="`Прибрати фільтр: ${token.label}`" @click="emit('remove', token)">
          <AppIcon name="close" :size="13" />
        </button>
      </li>
      <li v-if="tokens.length > 1" key="clear" class="active__clear">
        <button type="button" @click="emit('clear')">Скинути все</button>
      </li>
    </TransitionGroup>
  </div>
</template>

<style scoped>
.active__list {
  position: relative;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.token {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 32px;
  padding: 0 4px 0 12px;
  border-radius: 999px;
  font-size: 13px;
  background: rgb(255 255 255 / 0.06);
  border: 1px solid var(--line-strong);
}

.token--smart {
  border-color: transparent;
  background:
    linear-gradient(var(--ink-800), var(--ink-800)) padding-box,
    var(--grad-aura) border-box;
  padding-left: 9px;
}

.token__spark {
  width: 12px;
  height: 12px;
  fill: var(--teal);
  filter: drop-shadow(0 0 4px rgb(44 229 200 / 0.8));
}

.token__remove {
  display: grid;
  place-items: center;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  color: var(--text-dim);
  transition:
    color 0.2s,
    background-color 0.2s;
}

.token__remove:hover {
  color: var(--text);
  background: rgb(255 255 255 / 0.1);
}

.active__clear button {
  height: 32px;
  padding: 0 10px;
  border-radius: 999px;
  font-size: 13px;
  color: var(--cyan);
}

.active__clear button:hover {
  background: rgb(49 182 255 / 0.1);
}

.token-enter-active {
  transition:
    opacity 0.3s,
    transform 0.45s var(--ease-spring);
}

.token-leave-active {
  position: absolute;
  transition:
    opacity 0.2s,
    transform 0.25s;
}

.token-enter-from {
  opacity: 0;
  transform: translateY(6px) scale(0.8);
}

.token-leave-to {
  opacity: 0;
  transform: scale(0.8);
}

.token-move {
  transition: transform 0.4s var(--ease-out);
}
</style>
