<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'

const root = ref(null)
let frame = 0

function onPointerMove(event) {
  cancelAnimationFrame(frame)
  frame = requestAnimationFrame(() => {
    const x = event.clientX / window.innerWidth - 0.5
    const y = event.clientY / window.innerHeight - 0.5
    root.value?.style.setProperty('--px', x.toFixed(3))
    root.value?.style.setProperty('--py', y.toFixed(3))
  })
}

onMounted(() => window.addEventListener('pointermove', onPointerMove, { passive: true }))
onBeforeUnmount(() => {
  window.removeEventListener('pointermove', onPointerMove)
  cancelAnimationFrame(frame)
})
</script>

<template>
  <div ref="root" class="aura" aria-hidden="true">
    <div class="aura__blob aura__blob--teal" />
    <div class="aura__blob aura__blob--violet" />
    <div class="aura__blob aura__blob--magenta" />
    <div class="aura__grid" />
  </div>
</template>

<style scoped>
.aura {
  --px: 0;
  --py: 0;
  position: fixed;
  inset: 0;
  z-index: -1;
  overflow: hidden;
  pointer-events: none;
  background:
    radial-gradient(120% 80% at 50% -10%, #0e1747 0%, transparent 60%),
    var(--ink-950);
}

.aura__blob {
  position: absolute;
  width: 60vmax;
  height: 60vmax;
  border-radius: 50%;
  opacity: 0.55;
  mix-blend-mode: screen;
  translate: calc(var(--px) * var(--depth)) calc(var(--py) * var(--depth));
  transition: translate 1.2s var(--ease-out);
}

.aura__blob--teal {
  --depth: -60px;
  top: -25vmax;
  left: -15vmax;
  background: radial-gradient(circle, rgb(44 229 200 / 0.45), transparent 62%);
  animation: drift-a 26s ease-in-out infinite alternate;
}

.aura__blob--violet {
  --depth: 80px;
  top: -10vmax;
  right: -25vmax;
  background: radial-gradient(circle, rgb(139 92 255 / 0.5), transparent 60%);
  animation: drift-b 32s ease-in-out infinite alternate;
}

.aura__blob--magenta {
  --depth: 40px;
  bottom: -35vmax;
  left: 20vmax;
  opacity: 0.35;
  background: radial-gradient(circle, rgb(224 92 255 / 0.45), transparent 60%);
  animation: drift-a 38s ease-in-out infinite alternate-reverse;
}

.aura__grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(var(--line) 1px, transparent 1px),
    linear-gradient(90deg, var(--line) 1px, transparent 1px);
  background-size: 64px 64px;
  mask-image: radial-gradient(ellipse 80% 55% at 50% 0%, #000 20%, transparent 75%);
  opacity: 0.55;
}

@keyframes drift-a {
  to {
    transform: translate(12vmax, 8vmax) scale(1.15);
  }
}

@keyframes drift-b {
  to {
    transform: translate(-10vmax, 14vmax) scale(0.9);
  }
}
</style>
