<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'

const root = ref(null)
let frame = 0

function onPointerMove(event) {
  cancelAnimationFrame(frame)
  frame = requestAnimationFrame(() => {
    root.value?.style.setProperty('--px', (event.clientX / window.innerWidth - 0.5).toFixed(3))
    root.value?.style.setProperty('--py', (event.clientY / window.innerHeight - 0.5).toFixed(3))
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
    <div class="aura__blob aura__blob--petrol" />
    <div class="aura__blob aura__blob--blue" />
    <div class="aura__blob aura__blob--violet" />
    <div class="aura__grain" />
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
  background: var(--bg);
}

.aura__blob {
  position: absolute;
  border-radius: 50%;
  translate: calc(var(--px) * var(--depth)) calc(var(--py) * var(--depth));
  transition: translate 1.6s var(--ease-out);
}

.aura__blob--petrol {
  --depth: -50px;
  top: -30vmax;
  right: -20vmax;
  width: 75vmax;
  height: 75vmax;
  background: radial-gradient(circle, rgb(0 193 182 / 0.32), transparent 62%);
  animation: drift-a 30s ease-in-out infinite alternate;
}

.aura__blob--blue {
  --depth: 70px;
  top: 30vh;
  left: -30vmax;
  width: 70vmax;
  height: 70vmax;
  background: radial-gradient(circle, rgb(0 80 255 / 0.22), transparent 62%);
  animation: drift-b 36s ease-in-out infinite alternate;
}

.aura__blob--violet {
  --depth: 30px;
  bottom: -40vmax;
  right: 0;
  width: 60vmax;
  height: 60vmax;
  background: radial-gradient(circle, rgb(110 40 220 / 0.22), transparent 62%);
  animation: drift-a 42s ease-in-out infinite alternate-reverse;
}

.aura__grain {
  position: absolute;
  inset: -50%;
  opacity: 0.06;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
}

@keyframes drift-a {
  to {
    transform: translate(-8vmax, 10vmax) scale(1.1);
  }
}

@keyframes drift-b {
  to {
    transform: translate(12vmax, -6vmax) scale(0.92);
  }
}
</style>
