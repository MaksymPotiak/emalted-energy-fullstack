<?php

declare(strict_types=1);

namespace Emalted\Repository;

use PDO;

final class CatalogRepository
{
    private const SORTS = [
        'price_asc' => 'p.price ASC, p.position',
        'price_desc' => 'p.price DESC, p.position',
        'name' => 'p.name ASC',
    ];

    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @return list<array{id: string, label: string, count: int}>
     */
    public function categories(): array
    {
        return $this->db->query(
            'SELECT c.id, c.label, COUNT(p.id) AS count
               FROM categories c
               LEFT JOIN products p ON p.category_id = c.id
              GROUP BY c.id
              ORDER BY c.position',
        )->fetchAll();
    }

    /**
     * @return list<array{id: string, label: string}>
     */
    public function tags(): array
    {
        return $this->db->query('SELECT id, label FROM tags ORDER BY position')->fetchAll();
    }

    /**
     * @param array{category?: ?string, tag?: ?string, q?: ?string, min?: ?int, max?: ?int, sort?: ?string} $filter
     * @return list<array<string, mixed>>
     */
    public function products(array $filter = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filter['category'])) {
            $where[] = 'p.category_id = :category';
            $params['category'] = $filter['category'];
        }
        if (!empty($filter['tag'])) {
            $where[] = 'EXISTS (SELECT 1 FROM product_tags t WHERE t.product_id = p.id AND t.tag_id = :tag)';
            $params['tag'] = $filter['tag'];
        }
        if (isset($filter['min'])) {
            $where[] = 'p.price >= :min';
            $params['min'] = $filter['min'];
        }
        if (isset($filter['max'])) {
            $where[] = 'p.price <= :max';
            $params['max'] = $filter['max'];
        }
        if (!empty($filter['q'])) {
            // SQLite LIKE folds case only for ASCII, so Cyrillic goes through a PHP function.
            $where[] = "(ulower(p.name) LIKE :q ESCAPE '\\' OR ulower(p.sku) LIKE :q ESCAPE '\\'
                         OR ulower(p.description) LIKE :q ESCAPE '\\')";
            $params['q'] = '%' . addcslashes(mb_strtolower($filter['q']), '%_\\') . '%';
        }

        $order = self::SORTS[$filter['sort'] ?? ''] ?? 'p.position';
        $sql = 'SELECT p.id, p.sku, p.name, p.category_id AS category, p.price, p.image, p.description
                  FROM products p'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . " ORDER BY $order";

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $this->hydrate($statement->fetchAll());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function product(string $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, sku, name, category_id AS category, price, image, description
               FROM products WHERE id = :id',
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ? $this->hydrate([$row])[0] : null;
    }

    /**
     * @param list<string> $ids
     * @return array<string, array{id: string, name: string, price: int}>
     */
    public function pricesFor(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->db->prepare("SELECT id, name, price FROM products WHERE id IN ($marks)");
        $statement->execute(array_values($ids));

        return array_column($statement->fetchAll(), null, 'id');
    }

    /**
     * Attaches tags and specs with two extra queries instead of one per product.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function hydrate(array $rows): array
    {
        if (!$rows) {
            return [];
        }

        $ids = array_column($rows, 'id');
        $marks = implode(',', array_fill(0, count($ids), '?'));

        $tags = $this->db->prepare(
            "SELECT pt.product_id, pt.tag_id FROM product_tags pt
               JOIN tags t ON t.id = pt.tag_id
              WHERE pt.product_id IN ($marks) ORDER BY t.position",
        );
        $tags->execute($ids);
        $tagsByProduct = [];
        foreach ($tags->fetchAll() as $row) {
            $tagsByProduct[$row['product_id']][] = $row['tag_id'];
        }

        $specs = $this->db->prepare(
            "SELECT product_id, name, value FROM product_specs
              WHERE product_id IN ($marks) ORDER BY product_id, position",
        );
        $specs->execute($ids);
        $specsByProduct = [];
        foreach ($specs->fetchAll() as $row) {
            $specsByProduct[$row['product_id']][] = [$row['name'], $row['value']];
        }

        return array_map(static fn (array $row) => $row + [
            'tags' => $tagsByProduct[$row['id']] ?? [],
            'specs' => $specsByProduct[$row['id']] ?? [],
        ], $rows);
    }
}
