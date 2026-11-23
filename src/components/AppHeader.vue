<script setup>
import { ref } from 'vue'
import AppIcon from './AppIcon.vue'
import { formatPrice } from '@/utils/format'

defineProps({
  count: { type: Number, required: true },
  total: { type: Number, required: true },
})

const emit = defineEmits(['open-cart'])

const cartButton = ref(null)
defineExpose({ cartButton })
</script>

<template>
  <header class="header">
    <div class="header__bar glass">
      <a class="brand" href="#top" aria-label="EMALTED ENERGY — на початок сторінки">
        <span class="brand__mark" aria-hidden="true" />
        <span class="brand__name">EMALTED<span class="brand__sub">ENERGY</span></span>
        <span class="brand__tag">Компоненти АСУТП</span>
      </a>

      <button
        ref="cartButton"
        class="cart-btn"
        type="button"
        :aria-label="`Кошик, позицій: ${count}`"
        @click="emit('open-cart')"
      >
        <span class="cart-btn__total num">{{ count ? formatPrice(total) : 'Кошик' }}</span>
        <span class="cart-btn__icon">
          <AppIcon name="cart" :size="20" />
          <Transition name="badge">
            <span v-if="count" :key="count" class="cart-btn__badge mono">{{ count }}</span>
          </Transition>
        </span>
      </button>
    </div>
  </header>
</template>

<style scoped>
.header {
  position: sticky;
  top: 0;
  z-index: 30;
  padding: 14px var(--page-pad) 0;
}

.header__bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  max-width: 1320px;
  height: 58px;
  margin: 0 auto;
  padding: 0 8px 0 18px;
  border-radius: 999px;
  background: rgb(9 12 34 / 0.82);
  box-shadow: var(--shadow-float);
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
  color: inherit;
  text-decoration: none;
}

.brand__mark {
  position: relative;
  width: 24px;
  height: 24px;
  flex: none;
  border-radius: 50%;
  background: var(--grad-aura);
  mask: radial-gradient(circle, #000 0 3.5px, transparent 4px 7px, #000 7.5px);
  animation: spin 14s linear infinite;
}

.brand__name {
  display: flex;
  gap: 0.45em;
  font-weight: 700;
  letter-spacing: 0.14em;
  font-size: 15px;
  white-space: nowrap;
}

.brand__sub {
  font-weight: 400;
  background: var(--grad-accent);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.brand__tag {
  padding-left: 12px;
  border-left: 1px solid var(--line-strong);
  font-size: 13px;
  color: var(--text-dim);
  white-space: nowrap;
}

.cart-btn {
  display: flex;
  align-items: center;
  gap: 12px;
  height: 44px;
  padding: 0 4px 0 18px;
  border-radius: 999px;
  background: rgb(255 255 255 / 0.05);
  border: 1px solid var(--line);
  transition:
    background-color 0.25s,
    transform 0.35s var(--ease-spring);
}

.cart-btn:hover {
  background: rgb(255 255 255 / 0.1);
}

.cart-btn:active {
  transform: scale(0.96);
}

.cart-btn__total {
  font-size: 14px;
  font-weight: 600;
}

.cart-btn__icon {
  position: relative;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  color: #041022;
  background: var(--grad-accent);
}

.cart-btn__badge {
  position: absolute;
  top: -6px;
  right: -6px;
  min-width: 20px;
  height: 20px;
  padding: 0 5px;
  display: grid;
  place-items: center;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
  color: var(--text);
  background: var(--ink-950);
  border: 1px solid var(--line-strong);
}

.badge-enter-active {
  transition:
    transform 0.5s var(--ease-spring),
    opacity 0.2s;
}

.badge-leave-active {
  position: absolute;
  transition:
    transform 0.25s,
    opacity 0.25s;
}

.badge-enter-from {
  transform: translateY(8px) scale(0.4);
  opacity: 0;
}

.badge-leave-to {
  transform: translateY(-8px) scale(0.6);
  opacity: 0;
}

@keyframes spin {
  to {
    transform: rotate(1turn);
  }
}

@media (max-width: 640px) {
  .brand__tag {
    display: none;
  }

  .cart-btn__total {
    font-size: 13px;
  }
}

@media (max-width: 420px) {
  .header__bar {
    padding-left: 14px;
  }

  .brand {
    gap: 10px;
  }

  .brand__name {
    font-size: 14px;
    letter-spacing: 0.08em;
  }

  .cart-btn {
    padding-left: 4px;
  }

  .cart-btn__total {
    display: none;
  }
}
</style>
