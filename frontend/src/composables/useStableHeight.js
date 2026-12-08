import { onBeforeUnmount, watch } from 'vue'

// Holds the container height while its content changes so the page
// does not jump; releases it with a smooth scroll once things settle.
export function useStableHeight(target, source, settleMs = 500) {
  let timer

  function release() {
    const el = target.value
    if (!el) return
    const locked = el.offsetHeight
    el.style.minHeight = ''
    const shrink = locked - el.offsetHeight
    if (shrink <= 0) return

    el.style.minHeight = `${locked}px`
    const maxScroll = document.documentElement.scrollHeight - shrink - window.innerHeight
    if (window.scrollY <= maxScroll) {
      el.style.minHeight = ''
      return
    }
    window.scrollTo({ top: Math.max(0, maxScroll), behavior: 'smooth' })
    timer = setTimeout(() => (el.style.minHeight = ''), 450)
  }

  watch(
    source,
    () => {
      const el = target.value
      if (!el) return
      if (!el.style.minHeight) el.style.minHeight = `${el.offsetHeight}px`
      clearTimeout(timer)
      timer = setTimeout(release, settleMs)
    },
    { flush: 'pre' },
  )

  onBeforeUnmount(() => clearTimeout(timer))
}
