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
  height: 48px;
  padding: 0 8px 0 14px;
  border-radius: 14px;
  background: rgb(255 255 255 / 0.04);
  border: 1px solid var(--line);
  transition:
    border-color 0.25s,
    box-shadow 0.35s var(--ease-out),
    background-color 0.25s;
}

.search:focus-within {
  border-color: rgb(49 182 255 / 0.6);
  background: rgb(255 255 255 / 0.06);
  box-shadow: 0 0 0 4px rgb(49 182 255 / 0.12);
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
  width: 32px;
  height: 32px;
  border-radius: 9px;
  color: var(--text-muted);
}

.search__clear:hover {
  background: rgb(255 255 255 / 0.08);
}

.search__kbd {
  display: grid;
  place-items: center;
  width: 26px;
  height: 26px;
  margin-right: 4px;
  border-radius: 7px;
  font-size: 12px;
  color: var(--text-dim);
  border: 1px solid var(--line-strong);
}
</style>
