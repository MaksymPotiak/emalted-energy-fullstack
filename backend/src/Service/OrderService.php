<?php

declare(strict_types=1);

namespace Emalted\Service;

use Emalted\Http\HttpException;
use Emalted\Repository\CatalogRepository;
use Emalted\Repository\OrderRepository;
use Emalted\Repository\PromoRepository;

/**
 * Validates an order and recalculates every amount from the database:
 * the client sends only product ids, quantities and a promo code.
 */
final class OrderService
{
    public const MAX_QTY = 99;
    public const MAX_LINES = 50;

    public function __construct(
        private readonly CatalogRepository $catalog,
        private readonly PromoRepository $promos,
        private readonly OrderRepository $orders,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function place(array $input): array
    {
        $errors = [];
        $customer = $this->customer(is_array($input['customer'] ?? null) ? $input['customer'] : [], $errors);
        $quantities = $this->quantities($input['items'] ?? null, $errors);

        $products = $this->catalog->pricesFor(array_keys($quantities));
        if (array_diff_key($quantities, $products)) {
            $errors['items'] = 'Частини товарів немає в каталозі';
        }

        $promo = null;
        $code = is_string($input['promo'] ?? null) ? trim($input['promo']) : '';
        if ($code !== '' && !($promo = $this->promos->find($code))) {
            $errors['promo'] = 'Промокод недійсний';
        }

        if ($errors) {
            throw new HttpException(422, 'validation_failed', 'Перевірте дані замовлення', $errors);
        }

        $lines = [];
        $subtotal = 0;
        foreach ($quantities as $id => $qty) {
            $product = $products[$id];
            $lines[] = ['id' => $id, 'name' => $product['name'], 'price' => $product['price'], 'qty' => $qty];
            $subtotal += $product['price'] * $qty;
        }
        $discount = $promo ? PromoRepository::discount($promo, $subtotal) : 0;
        $total = $subtotal - $discount;

        $number = $this->orders->create($customer + [
            'promo' => $promo['code'] ?? null,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
        ], $lines);

        return [
            'number' => $number,
            'phone' => $customer['phone'],
            'items' => array_map(static fn (array $l) => $l + ['sum' => $l['price'] * $l['qty']], $lines),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @param array<string, string> $errors
     * @return array<string, ?string>
     */
    private function customer(array $raw, array &$errors): array
    {
        $text = static fn (string $key, int $max) => mb_substr(
            trim(is_string($raw[$key] ?? null) ? $raw[$key] : ''),
            0,
            $max,
        );

        $name = $text('name', 120);
        $digits = preg_replace('/\D/', '', $text('phone', 32));
        $email = $text('email', 160);
        $delivery = $text('delivery', 16);
        $city = $text('city', 80);
        $branch = $text('branch', 8);

        if (mb_strlen($name) < 2) {
            $errors['name'] = "Вкажіть ім'я";
        }
        if (!preg_match('/^380\d{9}$/', $digits)) {
            $errors['phone'] = 'Формат: +380 XX XXX XX XX';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Некоректна адреса';
        }
        if (!in_array($delivery, ['post', 'pickup'], true)) {
            $errors['delivery'] = 'Оберіть спосіб отримання';
        }
        if ($delivery === 'post') {
            if ($city === '') {
                $errors['city'] = 'Вкажіть місто';
            }
            if (!preg_match('/^\d{1,5}$/', $branch)) {
                $errors['branch'] = 'Номер відділення';
            }
        }

        $isPost = $delivery === 'post';

        return [
            'name' => $name,
            'phone' => '+' . $digits,
            'email' => $email,
            'company' => $text('company', 120) ?: null,
            'delivery' => $delivery,
            'city' => $isPost ? $city : null,
            'branch' => $isPost ? $branch : null,
            'comment' => $text('comment', 300) ?: null,
        ];
    }

    /**
     * @param array<string, string> $errors
     * @return array<string, int> product id => quantity
     */
    private function quantities(mixed $items, array &$errors): array
    {
        if (!is_array($items) || !array_is_list($items) || !$items || count($items) > self::MAX_LINES) {
            $errors['items'] = 'Кошик порожній';

            return [];
        }

        $result = [];
        foreach ($items as $item) {
            $id = is_array($item) ? ($item['id'] ?? null) : null;
            $qty = is_array($item) ? ($item['qty'] ?? null) : null;
            if (!is_string($id) || !is_int($qty) || $qty < 1 || $qty > self::MAX_QTY) {
                $errors['items'] = 'Некоректна позиція в кошику';

                return [];
            }
            $result[$id] = min(($result[$id] ?? 0) + $qty, self::MAX_QTY);
        }

        return $result;
    }
}
