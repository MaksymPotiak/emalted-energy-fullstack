<?php

declare(strict_types=1);

// API tests without external dependencies: each test gets a fresh in-memory database
// and calls App::handle() directly. Run: php tests/run.php

use Emalted\App;
use Emalted\Database;
use Emalted\Http\Request;

require dirname(__DIR__) . '/bootstrap.php';

/** @var array<string, \Closure> $tests */
$tests = [];
$test = static function (string $name, \Closure $body) use (&$tests): void {
    $tests[$name] = $body;
};

function app(): App
{
    $pdo = Database::connect(':memory:');
    Database::migrate($pdo, dirname(__DIR__) . '/database');

    return new App($pdo);
}

/**
 * @return array{int, mixed, array<string, string>}
 */
function call(App $app, string $method, string $path, mixed $body = null): array
{
    [$path, $query] = array_pad(explode('?', $path, 2), 2, '');
    parse_str($query, $params);
    $raw = is_string($body) ? $body : ($body === null ? '' : json_encode($body));
    $response = $app->handle(new Request($method, $path, $params, $raw));

    return [$response->status, json_decode($response->body() ?: 'null', true), $response->headers];
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new \AssertionError($message);
    }
}

function same(mixed $expected, mixed $actual, string $what = 'value'): void
{
    check($expected === $actual, sprintf(
        '%s: expected %s, got %s',
        $what,
        json_encode($expected, JSON_UNESCAPED_UNICODE),
        json_encode($actual, JSON_UNESCAPED_UNICODE),
    ));
}

function validOrder(array $override = []): array
{
    return array_replace_recursive([
        'customer' => [
            'name' => 'Іван Петренко',
            'phone' => '+380 67 123 45 67',
            'email' => 'ivan@example.com',
            'delivery' => 'post',
            'city' => 'Київ',
            'branch' => '12',
        ],
        'items' => [['id' => 'c210', 'qty' => 2], ['id' => 'pt100', 'qty' => 1]],
    ], $override);
}

$test('catalog returns categories, tags and products in seed order', function () {
    [$status, $data] = call(app(), 'GET', '/api/catalog');
    same(200, $status, 'status');
    same(7, count($data['categories']), 'categories');
    same(6, count($data['tags']), 'tags');
    same(14, count($data['products']), 'products');

    $first = $data['products'][0];
    same('c210', $first['id'], 'first id');
    same(18900, $first['price'], 'price is int');
    same(['modbus', 'ethernet', 'din'], $first['tags'], 'tags');
    same(['Входи / виходи', '14 DI / 10 DO'], $first['specs'][0], 'first spec');
});

$test('categories carry product counts', function () {
    [, $data] = call(app(), 'GET', '/api/categories');
    same(14, array_sum(array_column($data, 'count')), 'total count');
});

$test('products filter by category, tag, price and sort', function () {
    $app = app();
    [, $plc] = call($app, 'GET', '/api/products?category=plc');
    check($plc && array_unique(array_column($plc, 'category')) === ['plc'], 'only plc');

    [, $opc] = call($app, 'GET', '/api/products?tag=opcua');
    check($opc && !array_filter($opc, fn ($p) => !in_array('opcua', $p['tags'], true)), 'only opcua');

    [, $range] = call($app, 'GET', '/api/products?min=5000&max=20000&sort=price_desc');
    $prices = array_column($range, 'price');
    check($prices && min($prices) >= 5000 && max($prices) <= 20000, 'price range');
    $sorted = $prices;
    rsort($sorted);
    same($sorted, $prices, 'descending');
});

$test('search is case-insensitive for Cyrillic', function () {
    [, $data] = call(app(), 'GET', '/api/products?q=' . urlencode('КОНТРОЛЕР'));
    check(count($data) >= 2, 'found controllers');
    [, $none] = call(app(), 'GET', '/api/products?q=' . urlencode('100%'));
    same([], $none, 'LIKE wildcards are escaped');
});

$test('bad numeric param is 400', function () {
    [$status, $data] = call(app(), 'GET', '/api/products?max=abc');
    same(400, $status, 'status');
    same('bad_param', $data['error']['code'], 'code');
});

$test('single product and 404', function () {
    $app = app();
    [$status, $data] = call($app, 'GET', '/api/products/c540');
    same(200, $status, 'status');
    same('EE-C540', $data['sku'], 'sku');
    [$status, $data] = call($app, 'GET', '/api/products/nope');
    same(404, $status, 'missing status');
    same('not_found', $data['error']['code'], 'error code');
});

$test('promo codes are looked up case-insensitively', function () {
    $app = app();
    [$status, $data] = call($app, 'GET', '/api/promo-codes/emalted10');
    same(200, $status, 'status');
    same(['code' => 'EMALTED10', 'kind' => 'percent', 'value' => 10, 'minSubtotal' => 0], $data, 'promo');
    [$status] = call($app, 'GET', '/api/promo-codes/FREE');
    same(404, $status, 'unknown promo');
});

$test('order is priced on the server and saved', function () {
    $app = app();
    [$status, $data] = call($app, 'POST', '/api/orders', validOrder([
        'promo' => 'emalted10',
        'items' => [['id' => 'c210', 'qty' => 2, 'price' => 1]],
    ]));
    same(201, $status, 'status');
    check((bool) preg_match('/^EE-\d{6}-0001$/', $data['number']), 'number format');
    // client price is ignored: 2 × 18 900 + 1 × PT100 price from the database
    [, $pt] = call($app, 'GET', '/api/products/pt100');
    $subtotal = 2 * 18900 + $pt['price'];
    same($subtotal, $data['subtotal'], 'subtotal');
    same((int) round($subtotal * 0.1), $data['discount'], 'discount');
    same($subtotal - $data['discount'], $data['total'], 'total');
    same('+380671234567', $data['phone'], 'normalized phone');

    [$status, $second] = call($app, 'POST', '/api/orders', validOrder());
    same(201, $status, 'second order');
    check(str_ends_with($second['number'], '-0002'), 'sequential number');
});

$test('fixed promo respects minimum subtotal', function () {
    [, $data] = call(app(), 'POST', '/api/orders', validOrder([
        'promo' => 'START500',
        'items' => [['id' => 'pt100', 'qty' => 1]],
    ]));
    check($data['subtotal'] < 5000, 'small order');
    same(0, $data['discount'], 'no discount below threshold');
});

$test('invalid order returns field errors', function () {
    [$status, $data] = call(app(), 'POST', '/api/orders', [
        'customer' => ['name' => 'I', 'phone' => '123', 'email' => 'x', 'delivery' => 'post'],
        'items' => [['id' => 'ghost', 'qty' => 1]],
        'promo' => 'FREE',
    ]);
    same(422, $status, 'status');
    same(
        ['branch', 'city', 'email', 'items', 'name', 'phone', 'promo'],
        (function ($f) { ksort($f); return array_keys($f); })($data['error']['fields']),
        'fields',
    );
});

$test('pickup does not need city and branch', function () {
    [$status] = call(app(), 'POST', '/api/orders', validOrder([
        'customer' => ['delivery' => 'pickup', 'city' => '', 'branch' => ''],
    ]));
    same(201, $status, 'status');
});

$test('quantity out of range and empty cart are rejected', function () {
    $app = app();
    [$status] = call($app, 'POST', '/api/orders', validOrder(['items' => [['id' => 'c210', 'qty' => 0]]]));
    same(422, $status, 'qty 0');
    [$status] = call($app, 'POST', '/api/orders', array_replace(validOrder(), ['items' => []]));
    same(422, $status, 'empty');
});

$test('malformed JSON is 400', function () {
    [$status, $data] = call(app(), 'POST', '/api/orders', '{oops');
    same(400, $status, 'status');
    same('bad_json', $data['error']['code'], 'code');
});

$test('unknown route is 404, wrong method is 405, preflight is 204', function () {
    $app = app();
    same(404, call($app, 'GET', '/api/nothing')[0], 'unknown');
    [$status, , $headers] = call($app, 'DELETE', '/api/orders');
    same(405, $status, 'method');
    same('POST', $headers['Allow'], 'allow header');
    [$status, , $headers] = call($app, 'OPTIONS', '/api/orders');
    same(204, $status, 'preflight');
    same('*', $headers['Access-Control-Allow-Origin'], 'cors');
});

$failed = 0;
foreach ($tests as $name => $body) {
    try {
        $body();
        fwrite(STDOUT, "  ok    $name\n");
    } catch (\Throwable $error) {
        $failed++;
        fwrite(STDOUT, "  FAIL  $name\n        {$error->getMessage()}\n");
    }
}

fwrite(STDOUT, sprintf("\n%d tests, %d failed\n", count($tests), $failed));
exit($failed ? 1 : 0);
