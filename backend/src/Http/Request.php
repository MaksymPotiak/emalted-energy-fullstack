<?php

declare(strict_types=1);

namespace Emalted\Http;

final class Request
{
    /**
     * @param array<string, string> $query
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly string $body = '',
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            rawurldecode($path),
            array_filter($_GET, 'is_string'),
            (string) file_get_contents('php://input', length: 64 * 1024),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function json(): array
    {
        try {
            $data = json_decode($this->body, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new HttpException(400, 'bad_json', 'Тіло запиту має бути коректним JSON');
        }

        if (!is_array($data) || array_is_list($data)) {
            throw new HttpException(400, 'bad_json', 'Очікується JSON-об\'єкт');
        }

        return $data;
    }

    public function query(string $key): ?string
    {
        $value = trim($this->query[$key] ?? '');

        return $value === '' ? null : $value;
    }
}
