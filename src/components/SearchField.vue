<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import AppIcon from './AppIcon.vue'

const model = defineModel({ type: String, required: true })
const input = ref(null)

function onGlobalKey(event) {
  if (event.key !== '/' || event.target.closest('input, textarea, [contenteditable]')) return
  event.preventDefault()
  input.value.focus()
}

onMounted(() => window.addEventListener('keydown', onGlobalKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onGlobalKey))
</script>

<template>
  <label class="search">
    <AppIcon name="search" class="search__icon" />
    <span class="visually-hidden">Пошук за назвою</span>
    <input
      ref="input"
      v-model="model"
      class="search__input"
      type="search"
      placeholder="Пошук за назвою"
      autocomplete="off"
      spellcheck="false"
      @keydown.esc="model = ''"
    />
    <button
      v-if="model"
      class="search__clear"
      type="button"
      aria-label="Очистити пошук"
      @click="model = ''"
    >
      <AppIcon name="close" :size="16" />
    </button>
    <kbd v-else class="search__kbd mono" aria-hidden="true">/</kbd>
  </label>
</template>

<style scoped>
.search {
  display: flex;
  align-items: center;
  height: 52px;
  padding: 0 6px 0 14px;
  background: var(--surface);
  box-shadow: inset 0 0 0 1px var(--line-strong);
  transition: box-shadow 0.2s;
}

.search:focus-within {
  box-shadow:
    inset 0 0 0 1px var(--signal),
    inset 0 -2px 0 var(--signal);
}

.search__icon {
  flex: none;
  color: var(--text-dim);
}

.search__input {
  flex: 1;
  min-width: 0;
  height: 100%;
  padding: 0 10px;
  background: none;
  border: 0;
  outline: none;
  font-size: 15px;
}

.search__input::placeholder {
  color: var(--text-dim);
}

.search__input::-webkit-search-cancel-button {
  display: none;
}

.search__clear {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  color: var(--text-muted);
}

.search__clear:hover {
  color: var(--text);
  background: var(--surface-2);
}

.search__kbd {
  display: grid;
  place-items: center;
  width: 24px;
  height: 24px;
  margin-right: 6px;
  font-size: 12px;
  color: var(--text-dim);
  box-shadow: inset 0 0 0 1px var(--line-strong);
}
</style>
