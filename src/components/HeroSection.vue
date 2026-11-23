<script setup>
import { assetUrl } from '@/utils/format'

defineProps({
  productCount: { type: Number, required: true },
  categoryCount: { type: Number, required: true },
})

const chips = [
  { text: 'OPC UA', x: '2%', y: '16%', delay: '0s' },
  { text: 'Modbus TCP', x: '62%', y: '4%', delay: '-2s' },
  { text: '4–20 мА', x: '70%', y: '76%', delay: '-4s' },
  { text: 'SIL 2', x: '0%', y: '72%', delay: '-1s' },
]
</script>

<template>
  <section id="top" class="hero">
    <div class="hero__copy">
      <p class="eyebrow">Каталог обладнання</p>
      <h1 class="hero__title">
        Компоненти для <span class="hero__accent">автоматизації</span> та енергетики
      </h1>
      <p class="hero__lead">
        Контролери, приводи, датчики й облік енергії для промислових об'єктів. Ціни з ПДВ.
      </p>
      <dl class="hero__stats">
        <div>
          <dt class="eyebrow">Позицій</dt>
          <dd class="mono">{{ productCount }}</dd>
        </div>
        <div>
          <dt class="eyebrow">Категорій</dt>
          <dd class="mono">{{ categoryCount }}</dd>
        </div>
        <div>
          <dt class="eyebrow">Відвантаження</dt>
          <dd class="mono">1–2 дні</dd>
        </div>
      </dl>
      <a class="btn btn--primary hero__cta" href="#catalog">Перейти до каталогу</a>
    </div>

    <div class="hero__visual" aria-hidden="true">
      <div class="hero__stage glass">
        <img :src="assetUrl('images/c540.svg')" alt="" width="400" height="300" />
        <div class="hero__readout mono">
          <span>LINE 01</span>
          <strong>RUN</strong>
        </div>
      </div>
      <span
        v-for="chip in chips"
        :key="chip.text"
        class="hero__chip glass mono"
        :style="{ left: chip.x, top: chip.y, animationDelay: chip.delay }"
      >
        <i />{{ chip.text }}
      </span>
    </div>
  </section>
</template>

<style scoped>
.hero {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
  align-items: center;
  gap: clamp(32px, 5vw, 80px);
  max-width: 1320px;
  margin: 0 auto;
  padding: clamp(48px, 9vw, 120px) var(--page-pad) clamp(40px, 6vw, 80px);
}

.hero__copy {
  animation: rise 0.9s var(--ease-out) both;
}

.hero__title {
  margin-top: 18px;
  font-size: clamp(30px, 4.6vw, 58px);
  line-height: 1.12;
  font-weight: 500;
  letter-spacing: -0.02em;
  text-wrap: balance;
}

.hero__accent {
  display: inline-block;
  padding: 0.18em 0.08em 0.12em;
  margin: -0.18em -0.08em -0.12em;
  background: var(--grad-aura);
  background-size: 200% 100%;
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  animation: shimmer 8s ease-in-out infinite alternate;
}

.hero__lead {
  max-width: 46ch;
  margin-top: 22px;
  font-size: clamp(16px, 1.6vw, 19px);
  color: var(--text-muted);
}

.hero__stats {
  display: flex;
  flex-wrap: wrap;
  gap: 12px 40px;
  margin: 36px 0 0;
}

.hero__stats dd {
  margin: 6px 0 0;
  font-size: 22px;
  font-weight: 600;
}

.hero__cta {
  margin-top: 40px;
  text-decoration: none;
}

.hero__visual {
  position: relative;
  aspect-ratio: 1 / 0.9;
  animation: rise 1.1s 0.15s var(--ease-out) both;
}

.hero__stage {
  position: absolute;
  inset: 10% 8%;
  display: grid;
  place-items: center;
  border-radius: var(--radius-xl);
  box-shadow: var(--shadow-float);
  overflow: hidden;
}

.hero__stage::before {
  content: '';
  position: absolute;
  inset: -40%;
  background: conic-gradient(
    from 0deg,
    transparent,
    rgb(44 229 200 / 0.3),
    transparent 30%,
    rgb(139 92 255 / 0.35),
    transparent 60%
  );
  animation: rotate 16s linear infinite;
}

.hero__stage::after {
  content: '';
  position: absolute;
  inset: 1px;
  border-radius: inherit;
  background: radial-gradient(circle at 50% 40%, #151d48, #090d26 70%);
}

.hero__stage img {
  position: relative;
  z-index: 1;
  width: 86%;
  animation: float 7s ease-in-out infinite;
}

.hero__readout {
  position: absolute;
  z-index: 1;
  bottom: 20px;
  left: 22px;
  display: flex;
  gap: 10px;
  font-size: 11px;
  letter-spacing: 0.12em;
  color: var(--text-dim);
}

.hero__readout strong {
  color: var(--teal);
}

.hero__chip {
  position: absolute;
  z-index: 2;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
  box-shadow: var(--shadow-float);
  animation: bob 6s ease-in-out infinite;
}

.hero__chip i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--teal);
  box-shadow: 0 0 10px var(--teal);
}

@keyframes rise {
  from {
    opacity: 0;
    transform: translateY(24px);
    filter: blur(8px);
  }
}

@keyframes float {
  50% {
    transform: translateY(-12px) rotate(-1deg);
  }
}

@keyframes bob {
  50% {
    transform: translateY(-10px);
  }
}

@keyframes rotate {
  to {
    transform: rotate(1turn);
  }
}

@keyframes shimmer {
  to {
    background-position: 100% 0;
  }
}

@media (max-width: 900px) {
  .hero {
    grid-template-columns: 1fr;
  }

  .hero__visual {
    width: 100%;
    max-width: 520px;
    justify-self: center;
  }
}
</style>
