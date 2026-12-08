// Client for the PHP backend. The base is relative, so the same build works
// behind the Vite proxy in development and on any path in production.
const BASE = (import.meta.env.VITE_API_URL ?? 'api').replace(/\/$/, '')

export class ApiError extends Error {
  constructor(status, { code = 'network', message = 'Немає зв’язку з сервером', fields = {} } = {}) {
    super(message)
    this.status = status
    this.code = code
    this.fields = fields
  }
}

async function request(path, { method = 'GET', body } = {}) {
  let response
  try {
    response = await fetch(`${BASE}${path}`, {
      method,
      headers: body ? { 'Content-Type': 'application/json' } : undefined,
      body: body ? JSON.stringify(body) : undefined,
    })
  } catch {
    throw new ApiError(0)
  }

  const data = await response.json().catch(() => null)
  if (!response.ok) throw new ApiError(response.status, data?.error)
  return data
}

export const api = {
  catalog: () => request('/catalog'),
  promo: (code) => request(`/promo-codes/${encodeURIComponent(code.trim())}`),
  createOrder: (order) => request('/orders', { method: 'POST', body: order }),
}
