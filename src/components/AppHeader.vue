<script setup>
import { ref } from 'vue'
import AppIcon from './AppIcon.vue'
import { formatPrice } from '@/utils/format'

defineProps({
  count: { type: Number, required: true },
  total: { type: Number, required: true },
  productCount: { type: Number, default: 0 },
})

const emit = defineEmits(['open-cart'])

const cartButton = ref(null)
defineExpose({ cartButton })
</script>

<template>
  <header class="header">
    <div class="header__inner">
      <a class="brand" href="#top" aria-label="EMALTED ENERGY — на початок сторінки">
        <svg class="brand__mark" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M3 3h12l6 6v12H3z" />
          <path d="M8 8h6v8H8z" />
        </svg>
        <span class="brand__name">EMALTED<span>ENERGY</span></span>
      </a>

      <nav class="header__nav label" aria-label="Розділи">
        <a href="#catalog">Каталог <span class="num">{{ productCount }}</span></a>
      </nav>

      <button
        ref="cartButton"
        class="cart"
        type="button"
        :aria-label="`Кошик, позицій: ${count}`"
        @click="emit('open-cart')"
      >
        <span class="cart__label">
          <span class="label">Кошик</span>
          <span class="cart__total num">{{ formatPrice(total) }}</span>
        </span>
        <span class="cart__count num" :class="{ 'cart__count--on': count }">
          <Transition name="tick" mode="out-in">
            <span :key="count">{{ count }}</span>
          </Transition>
        </span>
        <AppIcon name="cart" :size="20" class="cart__icon" />
      </button>
    </div>
  </header>
</template>

<style scoped>
.header {
  position: sticky;
  top: 0;
  z-index: 30;
  background: rgb(0 0 40 / 0.78);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border-bottom: 1px solid var(--line);
}

.header__inner {
  display: flex;
  align-items: center;
  gap: 32px;
  max-width: 1440px;
  height: var(--header-h);
  margin: 0 auto;
  padding: 0 var(--page-pad);
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
  color: inherit;
  text-decoration: none;
}

.brand__mark {
  width: 22px;
  height: 22px;
  fill: none;
  stroke: var(--signal);
  stroke-width: 2;
}

.brand__name {
  display: flex;
  gap: 0.5em;
  font-family: var(--font-display);
  font-size: 14px;
  font-weight: 600;
  letter-spacing: 0.06em;
  white-space: nowrap;
}

.brand__name span {
  font-weight: 300;
  color: var(--text-muted);
}

.header__nav {
  flex: 1;
  padding-left: 32px;
  border-left: 1px solid var(--line);
  height: 24px;
  display: flex;
  align-items: center;
}

.header__nav a {
  color: var(--text-muted);
  text-decoration: none;
  transition: color 0.2s;
}

.header__nav a:hover {
  color: var(--text);
}

.header__nav .num {
  margin-left: 6px;
  color: var(--signal);
}

.cart {
  display: flex;
  align-items: stretch;
  height: var(--header-h);
  margin-right: calc(var(--page-pad) * -1);
  border-left: 1px solid var(--line);
  transition: background-color 0.25s;
}

.cart:hover {
  background: var(--surface);
}

.cart__label {
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: flex-end;
  padding: 0 18px;
  line-height: 1.25;
}

.cart__total {
  font-size: 15px;
  font-weight: 500;
}

.cart__count {
  display: grid;
  place-items: center;
  min-width: 56px;
  font-family: var(--font-mono);
  font-size: 17px;
  font-weight: 500;
  color: var(--text-dim);
  border-left: 1px solid var(--line);
  overflow: hidden;
  transition:
    background-color 0.3s,
    color 0.3s;
}

.cart__count--on {
  color: var(--bg);
  background: var(--signal);
}

.cart__icon {
  display: none;
}

.tick-enter-active,
.tick-leave-active {
  transition:
    transform 0.3s var(--ease-out),
    opacity 0.2s;
}

.tick-enter-from {
  transform: translateY(100%);
  opacity: 0;
}

.tick-leave-to {
  transform: translateY(-100%);
  opacity: 0;
}

@media (max-width: 720px) {
  .header__nav {
    display: none;
  }

  .header__inner {
    justify-content: space-between;
  }
}

@media (max-width: 420px) {
  .brand__name {
    font-size: 12px;
  }

  .cart__label {
    padding: 0 12px;
  }

  .cart__label .label {
    display: none;
  }

  .cart__total {
    font-size: 13px;
  }

  .cart__count {
    min-width: 48px;
  }
}
</style>
