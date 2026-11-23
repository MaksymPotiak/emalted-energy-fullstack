# EMALTED ENERGY — каталог компонентів АСУТП

Комп'ютерний практикум № 2. Каталог обладнання для автоматизації та енергетики з кошиком на Vue 3: контролери, панелі оператора, частотні приводи, датчики, захист, облік енергії, промислові мережі.

![Головна](docs/screenshots/hero.png)

## Запуск

```bash
npm install
npm run dev
```

Інші команди:

```bash
npm run build   # production-збірка в dist/
npm run preview # перегляд збірки
npm test        # unit-тести (Vitest)
npm run lint
```

Потрібен Node.js 22.18+ або 24.12+.

## Стек

Vue 3 (Composition API, `<script setup>`), Vite, Vitest. Без UI-бібліотек і без Pinia: стан кошика і фільтрів живе в composables.

## Як виконані вимоги

| Вимога | Реалізація |
| --- | --- |
| Каталог ≥ 8 позицій, дані через fetch | 14 позицій у `public/products.json`, завантаження в `useCatalog.js` зі станами завантаження й помилки |
| Фільтр і пошук через computed | `useCatalogFilters.js`: `visibleProducts`, лічильники по категоріях, сортування за ціною |
| Кошик: додати, +/−, видалити | `useCart.js`, `CartDrawer.vue`, `CartItem.vue`; лічильник і сума в шапці — computed |
| Власні компоненти, props і emit | `ProductCard`, `CartItem`, `QtyStepper`, `SegmentedControl`, `CheckoutForm` та ін.; компоненти не змінюють стан напряму, лише емітять події |
| localStorage + watch | `watch(items, …, { deep: true })` у `useCart.js`; зберігаються лише `id` і кількість, ціни завжди з каталогу |
| Порожній кошик, «нічого не знайдено» | `EmptyState.vue` у трьох сценаріях: порожній кошик, немає результатів, помилка завантаження |
| Адаптивна верстка | mobile-first, `auto-fill` сітка, без горизонтальної прокрутки на 360 px |

Додатково: сортування за ціною, промокоди (`EMALTED10` — 10 %, `START500` — 500 ₴ від 5 000 ₴), оформлення замовлення з валідацією і маскою телефону, картка товару, що розгортається з картки в каталозі, анімація додавання в кошик, клавіатурна навігація, `prefers-reduced-motion`.

## Структура

```
public/
  products.json          дані каталогу
  images/                ілюстрації обладнання (SVG)
src/
  App.vue                композиція сторінки, зв'язок стану й компонентів
  composables/           useCatalog, useCatalogFilters, useCart, анімація польоту в кошик
  components/            UI-компоненти
  utils/                 форматування цін, телефон
  styles/main.css        токени дизайну й базові стилі
```

## Скриншоти

| Каталог | Кошик | Телефон |
| --- | --- | --- |
| ![Каталог](docs/screenshots/catalog.png) | ![Кошик](docs/screenshots/cart.png) | ![Телефон](docs/screenshots/mobile.png) |

Назви, характеристики й ціни обладнання умовні.
