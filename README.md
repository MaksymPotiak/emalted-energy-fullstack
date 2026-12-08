# EMALTED ENERGY — каталог компонентів АСУТП (Front + Back)

Залікова робота. Каталог обладнання для автоматизації та енергетики: фронтенд на Vue 3 з лабораторної № 2 тепер отримує дані з власного бекенду на PHP. Каталог, промокоди й замовлення зберігаються в SQLite.

![Головна](docs/screenshots/hero.png)

## Склад

| Частина | Технології | Папка |
| --- | --- | --- |
| Бекенд | PHP 8.4 без фреймворку, PDO, SQLite | `backend/` |
| Фронтенд | Vue 3, Vite, Vitest | `frontend/` |
| Продакшн | Docker (Apache + PHP), Render | `Dockerfile`, `render.yaml` |

```
Браузер ── /api/* ──> PHP (backend/public/index.php) ──> SQLite (backend/data/catalog.sqlite)
        └─ решта ──> зібраний фронтенд (frontend/dist)
```

## Запуск локально

Потрібні PHP 8.2+ з розширеннями `pdo_sqlite` і `mbstring` та Node.js 22.18+ або 24.12+.

**1. Бекенд**

```bash
cd backend
php bin/migrate.php                                  # створює базу з schema.sql і seed.sql
php -S 127.0.0.1:8000 -t public public/index.php      # API на http://127.0.0.1:8000/api
```

**2. Фронтенд**, в іншому терміналі:

```bash
cd frontend
npm install
npm run dev                                           # http://localhost:5173
```

Vite пересилає запити `/api` на PHP-сервер (`frontend/vite.config.js`), тому CORS у розробці не потрібен.

**Або одним контейнером:**

```bash
docker compose up --build                             # http://localhost:8080
```

## API

Усі відповіді в JSON. Помилки мають однаковий формат: `{ "error": { "code", "message", "fields"? } }`.

| Метод | Шлях | Відповідь |
| --- | --- | --- |
| GET | `/api/health` | `{ "status": "ok" }` |
| GET | `/api/catalog` | категорії, характеристики й товари одним запитом; його використовує фронтенд |
| GET | `/api/categories` | категорії з кількістю товарів |
| GET | `/api/tags` | характеристики (Modbus, OPC UA, IP65+ …) |
| GET | `/api/products` | товари; фільтри `category`, `tag`, `q`, `min`, `max`, `sort` (`price_asc`, `price_desc`, `name`) |
| GET | `/api/products/{id}` | один товар або 404 |
| GET | `/api/promo-codes/{code}` | правило знижки або 404 |
| POST | `/api/orders` | створює замовлення, 201 з номером або 422 з помилками полів |

Приклади:

```bash
curl "http://127.0.0.1:8000/api/products?category=sensor&sort=price_asc"
curl "http://127.0.0.1:8000/api/products?q=контролер&max=20000"

curl -X POST http://127.0.0.1:8000/api/orders \
  -H "Content-Type: application/json" \
  -d '{"customer":{"name":"Іван","phone":"+380671234567","email":"ivan@example.com","delivery":"pickup"},
       "items":[{"id":"c210","qty":2}],"promo":"EMALTED10"}'
```

Клієнт надсилає в замовленні лише `id` товарів, кількість і промокод. Ціни, знижку й суму сервер рахує сам з бази, тому підмінити ціну з браузера не вийде.

## База даних

SQLite, один файл `backend/data/catalog.sqlite` (у git не потрапляє, створюється командою `php bin/migrate.php`).

| Таблиця | Що зберігає |
| --- | --- |
| `categories`, `tags` | довідники категорій і характеристик |
| `products` | товари: артикул, назва, ціна, зображення, опис |
| `product_tags` | зв'язок товар ↔ характеристика (багато до багатьох) |
| `product_specs` | технічні параметри товару в заданому порядку |
| `promo_codes` | `EMALTED10` — 10 %, `START500` — 500 ₴ від 5 000 ₴ |
| `orders`, `order_items` | оформлені замовлення та їхні позиції з ціною на момент покупки |

Схема — `backend/database/schema.sql`, дані — `backend/database/seed.sql`. `php bin/migrate.php --fresh` перестворює базу з нуля.

## Як влаштований бекенд

```
backend/
  public/index.php        єдина точка входу
  bootstrap.php           автозавантаження класів, шлях до бази
  bin/migrate.php         створення й наповнення бази
  database/               schema.sql, seed.sql
  src/
    App.php               маршрути й обробка помилок
    Database.php          підключення PDO, міграція
    Http/                 Request, Response, Router, HttpException
    Repository/           запити до бази: каталог, промокоди, замовлення
    Service/OrderService  перевірка замовлення й розрахунок суми
  tests/run.php           тести API
```

- Усі запити — підготовлені вирази PDO, без конкатенації даних у SQL.
- Пошук `q` не залежить від регістру і для кирилиці: у SQLite підключена функція `ulower` на основі `mb_strtolower`.
- Товари з характеристиками й параметрами завантажуються трьома запитами на весь список, а не окремим запитом на кожен товар.
- Замовлення записується в транзакції: або замовлення з усіма позиціями, або нічого.
- Коди відповідей: 200, 201, 204 (preflight), 400, 404, 405, 422, 500. Текст внутрішніх помилок клієнту не показується, він іде в лог.

## Що змінилося у фронтенді

- `src/api.js` — клієнт API з єдиною обробкою помилок мережі й сервера.
- `useCatalog.js` завантажує каталог з `/api/catalog` замість `products.json`. Стан завантаження й екран помилки з кнопкою повтору лишилися.
- Промокод перевіряється запитом до сервера, правила знижки приходять з бази.
- Оформлення замовлення надсилає `POST /api/orders` і показує номер, який присвоїв сервер. Поки запит виконується, кнопка заблокована, помилки сервера виводяться під формою.

Решта (розумний фільтр, кошик з localStorage, анімації, адаптивна верстка) описана в [README лабораторної № 2](https://github.com/MaksymPotiak/emalted-energy-catalog).

![Замовлення](docs/screenshots/order.png)

## Тести й перевірки

```bash
cd backend && php tests/run.php       # 14 тестів API на базі в пам'яті
cd frontend && npm test               # 30 unit-тестів
cd frontend && npm run lint
```

GitHub Actions на кожен push: лінт і тести бекенду, лінт, тести й збірка фронтенду, потім збірка Docker-образу і перевірка живого контейнера запитами `curl`.

## Деплой

`render.yaml` описує сервіс на Render (безкоштовний тариф): Render збирає `Dockerfile` і публікує сайт разом з API за однією адресою. Безкоштовний сервіс засинає після 15 хвилин без запитів, перше відкриття після паузи триває до хвилини. Файл бази живе в контейнері, тому замовлення скидаються при кожному перезапуску, а каталог відновлюється з `seed.sql`.

## Скриншоти

| Каталог | Кошик | Телефон |
| --- | --- | --- |
| ![Каталог](docs/screenshots/catalog.png) | ![Кошик](docs/screenshots/cart.png) | ![Телефон](docs/screenshots/mobile.png) |

Назви, характеристики й ціни обладнання умовні.
