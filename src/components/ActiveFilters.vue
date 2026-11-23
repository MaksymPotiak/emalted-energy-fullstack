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
        <span v-if="token.fromQuery" class="token__auto" title="Розпізнано із запиту">авто</span>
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
  gap: 8px;
  height: 30px;
  padding: 0 2px 0 10px;
  font-size: 13px;
  background: var(--surface-2);
  box-shadow: inset 0 0 0 1px var(--line-strong);
}

.token--smart {
  padding-left: 0;
  box-shadow: inset 0 0 0 1px rgb(0 255 185 / 0.45);
}

.token__auto {
  align-self: stretch;
  display: grid;
  place-items: center;
  padding: 0 7px;
  font-family: var(--font-mono);
  font-size: 10px;
  color: var(--bg);
  background: var(--signal);
}

.token__remove {
  display: grid;
  place-items: center;
  width: 26px;
  height: 26px;
  color: var(--text-dim);
  transition:
    color 0.2s,
    background-color 0.2s;
}

.token__remove:hover {
  color: var(--text);
  background: var(--surface-3);
}

.active__clear button {
  height: 30px;
  padding: 0 8px;
  font-size: 13px;
  color: var(--signal);
  text-decoration: underline;
  text-underline-offset: 4px;
  text-decoration-color: rgb(0 255 185 / 0.4);
}

.token-enter-active {
  transition:
    opacity 0.3s,
    clip-path 0.4s var(--ease-out);
}

.token-leave-active {
  position: absolute;
  transition: opacity 0.2s;
}

.token-enter-from {
  opacity: 0;
  clip-path: inset(0 100% 0 0);
}

.token-leave-to {
  opacity: 0;
}

.token-move {
  transition: transform 0.4s var(--ease-out);
}
</style>
