<?php

declare(strict_types=1);

namespace Emalted\Repository;

use PDO;

final class OrderRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * Saves the order with its lines in one transaction and returns the order number.
     *
     * @param array<string, mixed> $order
     * @param list<array{id: string, name: string, price: int, qty: int}> $lines
     */
    public function create(array $order, array $lines): string
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO orders (customer_name, phone, email, company, delivery, city, branch, comment,
                                     promo_code, subtotal, discount, total)
                 VALUES (:name, :phone, :email, :company, :delivery, :city, :branch, :comment,
                         :promo, :subtotal, :discount, :total)',
            )->execute($order);

            $id = (int) $this->db->lastInsertId();
            $number = sprintf('EE-%s-%04d', gmdate('ymd'), $id);
            $this->db->prepare('UPDATE orders SET number = :number WHERE id = :id')
                ->execute(['number' => $number, 'id' => $id]);

            $insert = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, name, price, qty)
                 VALUES (:order, :product, :name, :price, :qty)',
            );
            foreach ($lines as $line) {
                $insert->execute([
                    'order' => $id,
                    'product' => $line['id'],
                    'name' => $line['name'],
                    'price' => $line['price'],
                    'qty' => $line['qty'],
                ]);
            }

            $this->db->commit();

            return $number;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
