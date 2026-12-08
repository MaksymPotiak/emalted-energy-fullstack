const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

export function flyToCart(fromRect, target) {
  if (!target || reducedMotion()) return Promise.resolve()

  const to = target.getBoundingClientRect()
  const startX = fromRect.left + fromRect.width / 2
  const startY = fromRect.top + fromRect.height / 2
  const dx = to.left + to.width / 2 - startX
  const dy = to.top + to.height / 2 - startY

  const dot = document.createElement('div')
  dot.className = 'fly-dot'
  dot.style.left = `${startX}px`
  dot.style.top = `${startY}px`
  document.body.append(dot)

  const lift = Math.min(-80, dy - 60)
  const animation = dot.animate(
    [
      { transform: 'translate(-50%, -50%) scale(1)', opacity: 1 },
      { transform: `translate(calc(-50% + ${dx * 0.45}px), calc(-50% + ${lift}px)) scale(1.25)`, opacity: 1, offset: 0.45 },
      { transform: `translate(calc(-50% + ${dx}px), calc(-50% + ${dy}px)) scale(0.35)`, opacity: 0.2 },
    ],
    { duration: 720, easing: 'cubic-bezier(.5, 0, .2, 1)' },
  )

  return animation.finished.finally(() => dot.remove())
}
