const CATEGORY_STEMS = {
  plc: ['контролер', 'плк', 'plc', 'модул'],
  hmi: ['панел', 'hmi', 'оператор', 'сенсорн'],
  drive: ['привод', 'перетворювач', 'частотн', 'чп', 'vfd', 'інвертор'],
  sensor: ['датчик', 'сенсор', 'термо'],
  power: ['живлен', 'бп', 'автомат', 'вимикач', 'захист'],
  energy: ['лічильник', 'облік', 'аналізатор'],
  network: ['комутатор', 'світч', 'свіч', 'switch', 'мереж'],
}

const TAG_STEMS = {
  modbus: ['modbus', 'модбас'],
  opcua: ['opc'],
  ethernet: ['ethernet', 'eth', 'езернет'],
  din: ['din', 'дин', 'рейк'],
  ip: ['ip6', 'вологозахищ', 'пилевологозахищ'],
  safety: ['безпек', 'sil', 'sto'],
}

const SORT_STEMS = {
  'price-asc': ['дешев', 'недорог', 'бюджет'],
  'price-desc': ['дорог', 'дорожч', 'преміум'],
}

const STOP_WORDS = new Set(['для', 'з', 'із', 'і', 'та', 'й', 'на', 'в', 'у', 'по', 'грн', '₴', 'шт'])

const flatten = (map) =>
  Object.entries(map)
    .flatMap(([id, stems]) => stems.map((stem) => [stem, id]))
    .sort((a, b) => b[0].length - a[0].length)

const CATEGORY_INDEX = flatten(CATEGORY_STEMS)
const TAG_INDEX = flatten(TAG_STEMS)
const SORT_INDEX = flatten(SORT_STEMS)

const lookup = (index, token) => index.find(([stem]) => token.startsWith(stem))?.[1] ?? null

const NUM = String.raw`(\d+(?:[.,]\d+)?)\s*(к|k|тис(?:\.|яч[аі]?)?)?(?![\p{L}\d])\s*(?:грн\.?|₴|uah)?`
const RANGE = new RegExp(String.raw`(?<![\p{L}\d-])(?:від\s*)?${NUM}\s*(?:-|–|—|до)\s*${NUM}`, 'u')
const MAX = new RegExp(String.raw`(?:до|<=?|≤|max|макс\.?|дешевше|не\s+дорожче)\s*${NUM}`, 'u')
const MIN = new RegExp(String.raw`(?:від|>=?|≥|min|мін\.?|дорожче)\s*${NUM}`, 'u')

const toPrice = (value, unit) => Math.round(parseFloat(value.replace(',', '.')) * (unit ? 1000 : 1))

export function normalizeQuery(raw) {
  let text = raw.toLowerCase().replace(/opc\s*ua/g, 'opc')
  let previous
  do {
    previous = text
    text = text.replace(/(\d)[\s '’](?=\d{3}(?!\d))/g, '$1')
  } while (text !== previous)
  return text.replace(/\s+/g, ' ').trim()
}

export function parseQuery(raw) {
  const result = {
    text: normalizeQuery(raw),
    terms: [],
    categories: [],
    tags: [],
    priceMin: null,
    priceMax: null,
    sort: null,
    chips: [],
  }
  let rest = result.text

  const take = (regex, handle) => {
    const match = rest.match(regex)
    if (!match) return
    handle(match)
    rest = rest.replace(match[0], ' ')
  }

  take(RANGE, (m) => {
    const unit = m[2] ?? m[4]
    result.priceMin = toPrice(m[1], unit)
    result.priceMax = toPrice(m[3], m[4])
    result.chips.push({ type: 'price', min: result.priceMin, max: result.priceMax, source: m[0].trim() })
  })
  if (result.priceMax === null)
    take(MAX, (m) => {
      result.priceMax = toPrice(m[1], m[2])
      result.chips.push({ type: 'price', max: result.priceMax, source: m[0].trim() })
    })
  if (result.priceMin === null)
    take(MIN, (m) => {
      result.priceMin = toPrice(m[1], m[2])
      result.chips.push({ type: 'price', min: result.priceMin, source: m[0].trim() })
    })

  for (const raw of rest.split(/[\s,;]+/)) {
    const token = raw.replace(/^[^\p{L}\d]+|[^\p{L}\d]+$/gu, '')
    if (!token || STOP_WORDS.has(token)) continue

    if (/^\d+$/.test(token) && Number(token) >= 500 && result.priceMax === null) {
      result.priceMax = Number(token)
      result.chips.push({ type: 'price', max: result.priceMax, source: raw })
      continue
    }

    const sort = lookup(SORT_INDEX, token)
    if (sort && !result.sort) {
      result.sort = sort
      result.chips.push({ type: 'sort', value: sort, source: raw })
      continue
    }

    const category = lookup(CATEGORY_INDEX, token)
    if (category) {
      if (!result.categories.includes(category)) result.categories.push(category)
      result.chips.push({ type: 'category', value: category, source: raw })
      continue
    }

    const tag = lookup(TAG_INDEX, token)
    if (tag) {
      if (!result.tags.includes(tag)) result.tags.push(tag)
      result.chips.push({ type: 'tag', value: tag, source: raw })
      continue
    }

    result.terms.push(token)
  }

  return result
}

export function removeFromQuery(text, source) {
  return text.replace(source, ' ').replace(/\s+/g, ' ').trim()
}
