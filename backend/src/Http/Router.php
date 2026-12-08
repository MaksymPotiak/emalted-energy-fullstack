<?php

declare(strict_types=1);

namespace Emalted\Http;

final class Router
{
    /** @var array<int, array{string, string, \Closure}> */
    private array $routes = [];

    public function get(string $pattern, \Closure $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, \Closure $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];

        foreach ($this->routes as [$method, $regex, $handler]) {
            if (!preg_match($regex, $request->path, $matches)) {
                continue;
            }
            if ($method !== $request->method) {
                $allowed[] = $method;
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            return $handler($request, ...$params);
        }

        if ($allowed) {
            $response = Response::error(405, 'method_not_allowed', 'Метод не підтримується');
            $response->headers['Allow'] = implode(', ', array_unique($allowed));

            return $response;
        }

        throw new HttpException(404, 'not_found', 'Ресурс не знайдено');
    }

    private function add(string $method, string $pattern, \Closure $handler): void
    {
        $regex = preg_replace('#\{(\w+)\}#', '(?<$1>[^/]+)', rtrim($pattern, '/'));
        $this->routes[] = [$method, "#^{$regex}/?$#", $handler];
    }
}
