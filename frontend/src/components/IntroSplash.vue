<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  ready: { type: Boolean, required: true },
})

const emit = defineEmits(['leaving', 'done'])

const NAME = 'EMALTED'
const leaving = ref(false)
const minElapsed = ref(false)

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
let timer

function leave() {
  if (leaving.value) return
  leaving.value = true
  emit('leaving')
  setTimeout(() => emit('done'), reducedMotion ? 0 : 1000)
}

watch([minElapsed, () => props.ready], ([elapsed, ready]) => {
  if (elapsed && ready) leave()
})

function skip() {
  if (props.ready) leave()
}

onMounted(() => {
  window.scrollTo(0, 0)
  timer = setTimeout(() => (minElapsed.value = true), reducedMotion ? 300 : 2600)
  window.addEventListener('keydown', skip)
})

onBeforeUnmount(() => {
  clearTimeout(timer)
  window.removeEventListener('keydown', skip)
})
</script>

<template>
  <div class="intro" :class="{ 'intro--leaving': leaving }" role="presentation" @click="skip">
    <div class="intro__aura" aria-hidden="true">
      <span class="intro__glow intro__glow--a" />
      <span class="intro__glow intro__glow--b" />
      <span class="intro__glow intro__glow--c" />
    </div>

    <svg class="intro__rings" viewBox="0 0 600 600" aria-hidden="true">
      <circle class="intro__ring intro__ring--1" cx="300" cy="300" r="290" />
      <circle class="intro__ring intro__ring--2" cx="300" cy="300" r="235" />
      <circle class="intro__ring intro__ring--3" cx="300" cy="300" r="180" />
      <circle class="intro__arc" cx="300" cy="300" r="235" pathLength="100" />
    </svg>

    <div class="intro__content">
      <svg class="intro__mark" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3 3h12l6 6v12H3z" pathLength="1" />
        <path d="M8 8h6v8H8z" pathLength="1" />
      </svg>
      <p class="intro__name" aria-label="EMALTED ENERGY">
        <span class="intro__word" aria-hidden="true">
          <span
            v-for="(char, i) in NAME"
            :key="i"
            class="intro__char"
            :style="{ animationDelay: `${0.35 + i * 0.06}s` }"
          >{{ char }}</span>
        </span>
        <span class="intro__energy" aria-hidden="true">ENERGY</span>
      </p>
      <p class="intro__slogan">Енергія під контролем</p>
    </div>

    <span class="intro__progress" aria-hidden="true" />
  </div>
</template>

<style scoped>
.intro {
  position: fixed;
  inset: 0;
  z-index: 200;
  display: grid;
  place-items: center;
  overflow: hidden;
  background: var(--bg);
  clip-path: inset(0 0 0 0);
  cursor: default;
  transition: clip-path 1s var(--ease-in-out);
}

.intro--leaving {
  clip-path: inset(0 0 100% 0);
}

.intro__aura {
  position: absolute;
  inset: 0;
  filter: blur(60px) saturate(130%);
}

.intro__glow {
  position: absolute;
  left: 50%;
  top: 50%;
  border-radius: 50%;
  translate: -50% -50%;
}

.intro__glow--a {
  width: 70vmax;
  height: 70vmax;
  background: conic-gradient(from 0deg, #00c1b6, #0050ff, #6e28dc, #00ffb9, #00c1b6);
  opacity: 0.45;
  mask: radial-gradient(closest-side, #000 30%, transparent 100%);
  animation: spin 9s linear infinite;
}

.intro__glow--b {
  width: 40vmax;
  height: 40vmax;
  margin: -12vmax 0 0 18vmax;
  background: radial-gradient(closest-side, rgb(0 255 185 / 0.5), transparent);
  animation: orbit 7s ease-in-out infinite alternate;
}

.intro__glow--c {
  width: 46vmax;
  height: 46vmax;
  margin: 14vmax 0 0 -20vmax;
  background: radial-gradient(closest-side, rgb(110 40 220 / 0.55), transparent);
  animation: orbit 8s ease-in-out infinite alternate-reverse;
}

.intro__rings {
  position: absolute;
  width: min(92vmin, 760px);
  fill: none;
  animation: breathe 6s ease-in-out infinite;
}

.intro__ring {
  stroke: rgb(255 255 255 / 0.14);
  stroke-width: 1;
  transform-origin: 300px 300px;
}

.intro__ring--1 {
  stroke-dasharray: 2 10;
  animation: spin 40s linear infinite;
}

.intro__ring--2 {
  stroke-dasharray: 1480;
  stroke-dashoffset: 1480;
  animation: draw 1.6s 0.1s var(--ease-in-out) forwards;
}

.intro__ring--3 {
  stroke-dasharray: 60 14;
  animation: spin 28s linear infinite reverse;
}

.intro__arc {
  stroke: var(--signal);
  stroke-width: 2;
  stroke-linecap: square;
  stroke-dasharray: 12 88;
  transform-origin: 300px 300px;
  filter: drop-shadow(0 0 6px rgb(0 255 185 / 0.8));
  animation: spin 3.2s var(--ease-in-out) infinite;
}

.intro__content {
  position: relative;
  display: grid;
  justify-items: center;
  text-align: center;
  transition:
    transform 1s var(--ease-in-out),
    opacity 0.6s;
}

.intro--leaving .intro__content {
  transform: translateY(-12vh);
  opacity: 0;
}

.intro__mark {
  width: 48px;
  height: 48px;
  fill: none;
  stroke: var(--signal);
  stroke-width: 1.5;
}

.intro__mark path {
  stroke-dasharray: 1;
  stroke-dashoffset: 1;
  animation: draw 1s var(--ease-in-out) forwards;
}

.intro__mark path + path {
  animation-delay: 0.3s;
}

.intro__name {
  display: grid;
  justify-items: center;
  margin-top: 28px;
  font-family: var(--font-display);
  line-height: 1;
}

.intro__word {
  display: flex;
  overflow: hidden;
  padding: 0.06em 0.12em 0.04em;
  margin: -0.06em -0.12em -0.04em;
  font-size: clamp(44px, 11vw, 148px);
  font-weight: 600;
  letter-spacing: 0.02em;
}

.intro__char {
  display: inline-block;
  animation: char-in 0.9s var(--ease-out) both;
}

.intro__energy {
  margin-top: 14px;
  font-size: clamp(14px, 2.2vw, 26px);
  font-weight: 300;
  letter-spacing: 0.9em;
  margin-right: -0.9em;
  color: var(--text-muted);
  animation: track-in 1.4s 0.8s var(--ease-out) both;
}

.intro__slogan {
  margin-top: clamp(28px, 5vh, 48px);
  font-size: clamp(16px, 1.8vw, 20px);
  color: var(--signal);
  animation: fade-up 0.8s 1.4s var(--ease-out) both;
}

.intro__progress {
  position: absolute;
  left: 0;
  bottom: 0;
  width: 100%;
  height: 2px;
  background: var(--signal);
  transform-origin: left;
  animation: progress 2.6s var(--ease-in-out) both;
}

@keyframes spin {
  to {
    rotate: 1turn;
  }
}

@keyframes orbit {
  to {
    transform: translate(-14vmax, 10vmax) scale(1.2);
  }
}

@keyframes breathe {
  50% {
    scale: 1.04;
  }
}

@keyframes draw {
  to {
    stroke-dashoffset: 0;
  }
}

@keyframes char-in {
  from {
    transform: translateY(105%);
  }
}

@keyframes track-in {
  from {
    opacity: 0;
    letter-spacing: 0.2em;
    margin-right: -0.2em;
  }
}

@keyframes fade-up {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
}

@keyframes progress {
  from {
    transform: scaleX(0);
  }
}
</style>
