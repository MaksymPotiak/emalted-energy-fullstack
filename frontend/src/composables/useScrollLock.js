import { onBeforeUnmount, watch } from 'vue'

export function useScrollLock(locked) {
  const apply = (value) => {
    const gap = window.innerWidth - document.documentElement.clientWidth
    document.documentElement.style.overflow = value ? 'hidden' : ''
    document.documentElement.style.paddingRight = value && gap > 0 ? `${gap}px` : ''
  }
  watch(locked, apply, { immediate: true })
  onBeforeUnmount(() => apply(false))
}
