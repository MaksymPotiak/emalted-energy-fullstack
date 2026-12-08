<?php

declare(strict_types=1);

namespace Emalted;

use Emalted\Http\HttpException;
use Emalted\Http\Request;
use Emalted\Http\Response;
use Emalted\Http\Router;
use Emalted\Repository\CatalogRepository;
use Emalted\Repository\OrderRepository;
use Emalted\Repository\PromoRepository;
use Emalted\Service\OrderService;
use PDO;

final class App
{
    private readonly Router $router;

    public function __construct(PDO $db, private readonly string $corsOrigin = '*')
    {
        $catalog = new CatalogRepository($db);
        $promos = new PromoRepository($db);
        $orders = new OrderService($catalog, $promos, new OrderRepository($db));

        $this->router = $router = new Router();

        $router->get('/api/health', static fn () => Response::json(['status' => 'ok']));

        $router->get('/api/catalog', static fn () => Response::json([
            'categories' => $catalog->categories(),
            'tags' => $catalog->tags(),
            'products' => $catalog->products(),
        ]));

        $router->get('/api/categories', static fn () => Response::json($catalog->categories()));

        $router->get('/api/tags', static fn () => Response::json($catalog->tags()));

        $router->get('/api/products', static fn (Request $request) => Response::json(
            $catalog->products([
                'category' => $request->query('category'),
                'tag' => $request->query('tag'),
                'q' => $request->query('q'),
                'min' => self::intParam($request, 'min'),
                'max' => self::intParam($request, 'max'),
                'sort' => $request->query('sort'),
            ]),
        ));

        $router->get('/api/products/{id}', static function (Request $request, string $id) use ($catalog) {
            return Response::json(
                $catalog->product($id) ?? throw new HttpException(404, 'not_found', 'Товар не знайдено'),
            );
        });

        $router->get('/api/promo-codes/{code}', static function (Request $request, string $code) use ($promos) {
            return Response::json(
                $promos->find($code) ?? throw new HttpException(404, 'not_found', 'Промокод недійсний'),
            );
        });

        $router->post('/api/orders', static fn (Request $request) => Response::json(
            $orders->place($request->json()),
            201,
        ));
    }

    public function handle(Request $request): Response
    {
        if ($request->method === 'OPTIONS') {
            $response = Response::empty();
        } else {
            try {
                $response = $this->router->dispatch($request);
            } catch (HttpException $error) {
                $response = $error->toResponse();
            } catch (\Throwable $error) {
                error_log((string) $error);
                $response = Response::error(500, 'server_error', 'Внутрішня помилка сервера');
            }
        }

        $response->headers += [
            'Access-Control-Allow-Origin' => $this->corsOrigin,
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type',
        ];
        if ($request->method === 'GET' && $response->status === 200) {
            $response->headers['Cache-Control'] = 'no-cache';
        }

        return $response;
    }

    private static function intParam(Request $request, string $key): ?int
    {
        $value = $request->query($key);
        if ($value === null) {
            return null;
        }
        if (!ctype_digit($value)) {
            throw new HttpException(400, 'bad_param', "Параметр $key має бути цілим числом");
        }

        return (int) $value;
    }
}
