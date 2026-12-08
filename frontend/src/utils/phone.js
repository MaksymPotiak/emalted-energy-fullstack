const PREFIX = /^(380|38|0)/

export function phoneDigits(raw) {
  return raw.replace(/\D/g, '').replace(PREFIX, '').slice(0, 9)
}

export function formatPhone(raw) {
  const digits = raw.replace(/\D/g, '')
  if (!digits || digits === '38') return ''
  const body = phoneDigits(raw)
  const groups = [body.slice(0, 2), body.slice(2, 5), body.slice(5, 7), body.slice(7, 9)]
  return ['+380', ...groups.filter(Boolean)].join(' ')
}

export const isValidPhone = (raw) => phoneDigits(raw).length === 9
