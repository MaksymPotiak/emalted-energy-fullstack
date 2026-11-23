<script setup>
import { assetUrl } from '@/utils/format'

defineProps({
  productCount: { type: Number, required: true },
  categoryCount: { type: Number, required: true },
})

const callouts = [
  { text: 'до 32 модулів', side: 'left', points: [[200, 72], [160, 30], [14, 30]] },
  { text: '2 × Ethernet', side: 'right', points: [[270, 118], [336, 40], [392, 40]] },
  { text: 'LED на канал', side: 'left', points: [[113, 150], [70, 262], [8, 262]] },
  { text: 'OPC UA · Modbus TCP', side: 'right', points: [[200, 226], [250, 282], [392, 282]] },
]

const pct = ([x, y]) => ({ x: (x / 400) * 100, y: (y / 300) * 100 })

const toPath = (points) => points.map(([x, y]) => `${x},${y}`).join(' ')
</script>

<template>
  <section id="top" class="hero">
    <p class="hero__meta label">
      <span>01</span>
      <span>Каталог обладнання</span>
      <span>Ціни з ПДВ</span>
    </p>

    <h1 class="hero__title">
      Компоненти для <em>автоматизації</em> та енергетики
    </h1>

    <figure class="hero__device" aria-hidden="true">
      <div class="hero__stage">
        <img :src="assetUrl('images/c540.svg')" alt="" width="400" height="300" />
        <svg class="hero__leaders" viewBox="0 0 400 300">
          <polyline
            v-for="(c, i) in callouts"
            :key="c.text"
            :points="toPath(c.points)"
            pathLength="1"
            :style="{ animationDelay: `${0.6 + i * 0.15}s` }"
          />
        </svg>
        <template v-for="(c, i) in callouts" :key="c.text">
          <span
            class="hero__pin"
            :style="{ left: `${pct(c.points[0]).x}%`, top: `${pct(c.points[0]).y}%`, animationDelay: `${0.5 + i * 0.15}s` }"
          />
          <span
            class="hero__callout label"
            :style="{
              [c.side]: `${c.side === 'left' ? pct(c.points[2]).x : 100 - pct(c.points[2]).x}%`,
              top: `${pct(c.points[2]).y}%`,
              animationDelay: `${0.9 + i * 0.15}s`,
            }"
          >
            <b class="num">0{{ i + 1 }}</b>{{ c.text }}
          </span>
        </template>
      </div>
      <figcaption class="hero__caption label">C-540 / контролер середнього класу</figcaption>
    </figure>

    <div class="hero__foot">
      <p class="hero__lead">
        Контролери, приводи, датчики й облік енергії для промислових об'єктів.
      </p>
      <dl class="hero__facts">
        <div>
          <dt class="label">Позицій</dt>
          <dd class="num">{{ productCount }}</dd>
        </div>
        <div>
          <dt class="label">Категорій</dt>
          <dd class="num">{{ categoryCount }}</dd>
        </div>
        <div>
          <dt class="label">Відвантаження</dt>
          <dd>1–2 дні</dd>
        </div>
      </dl>
      <a class="btn btn--primary hero__cta" href="#catalog">
        Перейти до каталогу
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <path d="M5 12h14M13 6l6 6-6 6" />
        </svg>
      </a>
    </div>
  </section>
</template>

<style scoped>
.hero {
  display: grid;
  grid-template-columns: repeat(12, minmax(0, 1fr));
  column-gap: 24px;
  max-width: 1440px;
  margin: 0 auto;
  padding: clamp(32px, 5vw, 64px) var(--page-pad) clamp(48px, 7vw, 96px);
}

.hero__meta {
  grid-column: 1 / -1;
  display: flex;
  gap: 32px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--line);
}

.hero__meta span:first-child {
  color: var(--signal);
}

.hero__meta span:last-child {
  margin-left: auto;
}

.hero__title {
  position: relative;
  z-index: 2;
  grid-column: 1 / 11;
  grid-row: 2;
  align-self: start;
  margin-top: clamp(28px, 4vw, 56px);
  font-size: clamp(34px, 5.4vw, 82px);
  line-height: 1.06;
  text-wrap: balance;
  animation: reveal 1s var(--ease-out) both;
}

.hero__title em {
  font-style: normal;
  color: var(--signal);
}

.hero__device {
  position: relative;
  z-index: 1;
  grid-column: 7 / -1;
  grid-row: 3;
  margin: 24px 0 0;
}

.hero__stage {
  position: relative;
  aspect-ratio: 4 / 3;
}

.hero__stage::before {
  content: '';
  position: absolute;
  inset: 10% 15%;
  background: radial-gradient(closest-side, rgb(0 193 182 / 0.2), transparent);
}

.hero__stage img {
  position: relative;
  width: 100%;
  animation: rise 1.2s 0.2s var(--ease-out) both;
}

.hero__leaders {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  overflow: visible;
  fill: none;
  stroke: rgb(255 255 255 / 0.35);
  stroke-width: 0.6;
}

.hero__leaders polyline {
  stroke-dasharray: 1;
  stroke-dashoffset: 1;
  animation: draw 0.9s var(--ease-in-out) forwards;
}

.hero__pin {
  position: absolute;
  width: 7px;
  height: 7px;
  translate: -50% -50%;
  background: var(--signal);
  box-shadow: 0 0 0 4px rgb(0 255 185 / 0.15);
  animation: pop 0.4s var(--ease-spring) both;
}

.hero__callout {
  position: absolute;
  translate: 0 -100%;
  padding-bottom: 6px;
  white-space: nowrap;
  color: var(--text-muted);
  animation: fade 0.6s var(--ease-out) both;
}

.hero__callout b {
  margin-right: 8px;
  font-weight: 400;
  color: var(--signal);
}

.hero__caption {
  margin-top: 8px;
  text-align: right;
}

.hero__foot {
  position: relative;
  z-index: 2;
  grid-column: 1 / 6;
  grid-row: 3;
  align-self: end;
  margin-top: 48px;
}

.hero__lead {
  max-width: 34ch;
  font-size: clamp(17px, 1.5vw, 20px);
  color: var(--text-muted);
}

.hero__facts {
  display: grid;
  grid-template-columns: repeat(3, auto);
  margin: 32px 0 0;
  border-top: 1px solid var(--line);
}

.hero__facts div {
  padding: 14px 20px 0 0;
}

.hero__facts div + div {
  padding-left: 20px;
  border-left: 1px solid var(--line);
}

.hero__facts dd {
  margin: 4px 0 0;
  font-family: var(--font-display);
  font-size: 22px;
}

.hero__cta {
  margin-top: 36px;
  min-width: 260px;
}

@keyframes reveal {
  from {
    opacity: 0;
    clip-path: inset(0 0 100% 0);
    transform: translateY(20px);
  }
  to {
    clip-path: inset(-20% 0 -20% 0);
  }
}

@keyframes rise {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
}

@keyframes draw {
  to {
    stroke-dashoffset: 0;
  }
}

@keyframes pop {
  from {
    scale: 0;
  }
}

@keyframes fade {
  from {
    opacity: 0;
    transform: translateY(6px);
  }
}

@media (max-width: 900px) {
  .hero__title,
  .hero__device,
  .hero__foot {
    grid-column: 1 / -1;
    grid-row: auto;
  }

  .hero__device {
    margin-top: 16px;
  }
}

@media (max-width: 640px) {
  .hero__leaders,
  .hero__pin,
  .hero__callout,
  .hero__meta span:last-child {
    display: none;
  }

  .hero__facts dd {
    font-size: 18px;
  }

  .hero__cta {
    width: 100%;
  }
}
</style>
