<?php

declare(strict_types=1);

namespace Emalted\Repository;

use PDO;

final class PromoRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @return array{code: string, kind: string, value: int, minSubtotal: int}|null
     */
    public function find(string $code): ?array
    {
        $statement = $this->db->prepare(
            'SELECT code, kind, value, min_subtotal AS minSubtotal
               FROM promo_codes WHERE code = :code AND active = 1',
        );
        $statement->execute(['code' => strtoupper(trim($code))]);

        return $statement->fetch() ?: null;
    }

    /**
     * @param array{kind: string, value: int, minSubtotal: int} $promo
     */
    public static function discount(array $promo, int $subtotal): int
    {
        if ($subtotal < $promo['minSubtotal']) {
            return 0;
        }

        return match ($promo['kind']) {
            'percent' => (int) round($subtotal * $promo['value'] / 100),
            'fixed' => min($promo['value'], $subtotal),
        };
    }
}
