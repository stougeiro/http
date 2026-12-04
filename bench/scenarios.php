<?php declare(strict_types=1);

use Bench\Support\PassThroughMiddleware;
use STDW\Bench\Scenario;
use STDW\Http\Middleware\MiddlewareManager;
use STDW\Http\Request;
use STDW\Http\Response;
use STDW\Http\Uri;

$restoreGlobals = static function (array $server, array $get, array $post): Closure {
    $previousServer = $_SERVER;
    $previousGet = $_GET;
    $previousPost = $_POST;

    $_SERVER = $server;
    $_GET = $get;
    $_POST = $post;

    return static function () use ($previousServer, $previousGet, $previousPost): void {
        $_SERVER = $previousServer;
        $_GET = $previousGet;
        $_POST = $previousPost;
    };
};

return [
    'request.simple_get' => Scenario::make(
        iterations: 10_000,
        setup: static fn (): Closure => $restoreGlobals(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/users/123?page=2&sort=name'],
            ['page' => '2', 'sort' => 'name'],
            [],
        ),
        run: static function (Closure $restore, int $i): void {
            $request = new Request();
            $request->getMethod();
            $request->getUri();
            $request->getParams();
        },
        teardown: static fn (Closure $restore): mixed => $restore(),
    ),
    'request.post' => Scenario::make(
        iterations: 5000,
        setup: static fn (): Closure => $restoreGlobals(
            [
                'REQUEST_METHOD' => 'POST',
                'REQUEST_URI' => '/api/data',
                'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
                'HTTP_X_CSRF_TOKEN' => 'abc123def456ghi789',
                'HTTP_COOKIE' => 'session=abc123xyz; theme=dark',
            ],
            [],
            ['name' => 'Ada', 'email' => 'ada@example.com', 'age' => '36'],
        ),
        run: static function (Closure $restore, int $i): void {
            $request = new Request();
            $request->getMethod();
            $request->getUri();
            $request->getHeaders();
            $request->getCookies();
            $request->getParams();
            $request->getBody();
        },
        teardown: static fn (Closure $restore): mixed => $restore(),
    ),
    'response.header_chain' => Scenario::make(
        iterations: 10_000,
        run: static function (mixed $state, int $i): void {
            $response = new Response(200);
            $response
                ->withHeader('Content-Type', 'text/html; charset=utf-8')
                ->withHeader('X-Request-Id', 'abc-123-def-456')
                ->withHeader('Cache-Control', 'no-cache, no-store')
                ->withHeader('X-Frame-Options', 'DENY');
            $response->getHeaders();
            $response->getHeader('Content-Type');
            $response->hasHeader('X-Request-Id');
        },
    ),
    'response.cookie_chain' => Scenario::make(
        iterations: 10_000,
        run: static function (mixed $state, int $i): void {
            $response = new Response(200);
            $response
                ->withCookie('session', 'abc123xyz', ['secure' => true, 'httponly' => true])
                ->withCookie('theme', 'dark')
                ->withCookie('lang', 'pt-BR', ['path' => '/app']);
            $response->getCookies();
            $response->getCookie('session');
        },
    ),
    'middleware.pipeline_10' => Scenario::make(
        iterations: 5000,
        setup: static function (): MiddlewareManager {
            $manager = new MiddlewareManager();

            for ($i = 0; $i < 10; $i++) {
                $manager->add(new PassThroughMiddleware());
            }

            return $manager;
        },
        run: static function (MiddlewareManager $manager, int $i): mixed {
            return $manager->handle(new Request(), new Response(200, [], 'ok'));
        },
    ),
    'uri.parse' => Scenario::make(
        iterations: 10_000,
        run: static function (mixed $state, int $i): void {
            $uri = Uri::fromUrl('https://user:pass@host.example.com:8443/docs/search?q=php&lang=en#section');
            $uri->getScheme();
            $uri->getHost();
            $uri->getPath();
            $uri->getQuery();
            $uri->getFragment();
            (string) $uri;
        },
    ),
];
