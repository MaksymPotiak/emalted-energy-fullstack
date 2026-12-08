import { describe, expect, it } from 'vitest'
import { formatPhone, isValidPhone } from '../phone'

describe('phone', () => {
  it.each([
    ['0671234567', '+380 67 123 45 67'],
    ['+380671234567', '+380 67 123 45 67'],
    ['67 12', '+380 67 12'],
    ['', ''],
    ['+38', ''],
  ])('formats %s as %s', (input, expected) => {
    expect(formatPhone(input)).toBe(expected)
  })

  it('accepts only complete numbers', () => {
    expect(isValidPhone('+380 67 123 45 67')).toBe(true)
    expect(isValidPhone('+380 67 123')).toBe(false)
  })
})
