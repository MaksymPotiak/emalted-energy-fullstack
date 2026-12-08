PRAGMA foreign_keys = ON;

CREATE TABLE categories (
    id       TEXT    PRIMARY KEY,
    label    TEXT    NOT NULL,
    position INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE tags (
    id       TEXT    PRIMARY KEY,
    label    TEXT    NOT NULL,
    position INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE products (
    id          TEXT    PRIMARY KEY,
    sku         TEXT    NOT NULL UNIQUE,
    name        TEXT    NOT NULL,
    category_id TEXT    NOT NULL REFERENCES categories (id),
    price       INTEGER NOT NULL CHECK (price > 0),
    image       TEXT    NOT NULL,
    description TEXT    NOT NULL,
    position    INTEGER NOT NULL DEFAULT 0
);

CREATE INDEX products_category ON products (category_id);
CREATE INDEX products_price ON products (price);

CREATE TABLE product_tags (
    product_id TEXT NOT NULL REFERENCES products (id) ON DELETE CASCADE,
    tag_id     TEXT NOT NULL REFERENCES tags (id),
    PRIMARY KEY (product_id, tag_id)
);

CREATE TABLE product_specs (
    product_id TEXT    NOT NULL REFERENCES products (id) ON DELETE CASCADE,
    position   INTEGER NOT NULL,
    name       TEXT    NOT NULL,
    value      TEXT    NOT NULL,
    PRIMARY KEY (product_id, position)
);

CREATE TABLE promo_codes (
    code         TEXT    PRIMARY KEY,
    kind         TEXT    NOT NULL CHECK (kind IN ('percent', 'fixed')),
    value        INTEGER NOT NULL CHECK (value > 0),
    min_subtotal INTEGER NOT NULL DEFAULT 0,
    active       INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE orders (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    number        TEXT    UNIQUE,
    customer_name TEXT    NOT NULL,
    phone         TEXT    NOT NULL,
    email         TEXT    NOT NULL,
    company       TEXT,
    delivery      TEXT    NOT NULL CHECK (delivery IN ('post', 'pickup')),
    city          TEXT,
    branch        TEXT,
    comment       TEXT,
    promo_code    TEXT    REFERENCES promo_codes (code),
    subtotal      INTEGER NOT NULL,
    discount      INTEGER NOT NULL DEFAULT 0,
    total         INTEGER NOT NULL,
    created_at    TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

CREATE TABLE order_items (
    order_id   INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
    product_id TEXT    NOT NULL REFERENCES products (id),
    name       TEXT    NOT NULL,
    price      INTEGER NOT NULL,
    qty        INTEGER NOT NULL CHECK (qty BETWEEN 1 AND 99),
    PRIMARY KEY (order_id, product_id)
);
