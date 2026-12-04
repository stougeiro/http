<?php declare(strict_types=1);

use STDW\Contract\Http\MiddlewareInterface;
use STDW\Contract\Http\RequestInterface;
use STDW\Contract\Http\ResponseInterface;
use STDW\Http\Middleware\MiddlewareManager;
use STDW\Http\Request;
use STDW\Http\Response;
use STDW\Http\Uri;

function opsPerSecond(Closure $work, int $iterations = 5000): float
{
    $work();

    $start = hrtime(true);

    for ($i = 0; $i < $iterations; $i++) {
        $work($i);
    }

    $elapsed = (hrtime(true) - $start) / 1e9;

    return $iterations / max($elapsed, 1e-9);
}

beforeEach(function () {
    $this->backupServer = $_SERVER;
    $this->backupGet = $_GET;
    $this->backupPost = $_POST;
});

afterEach(function () {
    $_SERVER = $this->backupServer;
    $_GET = $this->backupGet;
    $_POST = $this->backupPost;
});

it('keeps simple GET parsing above 5k ops/s', function () {
    $_SERVER = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/users/123?page=2&sort=name'];
    $_GET = ['page' => '2', 'sort' => 'name'];
    $_POST = [];

    $ops = opsPerSecond(function (): void {
        $request = new Request();
        $request->getMethod();
        $request->getUri();
        $request->getParams();
    });

    expect($ops)->toBeGreaterThan(5000);
});

it('keeps POST parsing above 5k ops/s', function () {
    $_SERVER = [
        'REQUEST_METHOD' => 'POST',
        'REQUEST_URI' => '/api/data',
        'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
        'HTTP_X_CSRF_TOKEN' => 'abc123def456ghi789',
        'HTTP_ACCEPT' => 'application/json, text/html',
        'HTTP_COOKIE' => 'session=abc123xyz; theme=dark',
    ];
    $_GET = [];
    $_POST = ['name' => 'João da Silva', 'email' => 'joao@example.com', 'age' => '30'];

    $ops = opsPerSecond(function (): void {
        $request = new Request();
        $request->getMethod();
        $request->getUri();
        $request->getHeaders();
        $request->getCookies();
        $request->getParams();
        $request->getBody();
    });

    expect($ops)->toBeGreaterThan(5000);
});

it('keeps response header chaining above 5k ops/s', function () {
    $ops = opsPerSecond(function (): void {
        $response = new Response(200);
        $response
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('X-Request-Id', 'abc-123-def-456')
            ->withHeader('Cache-Control', 'no-cache, no-store')
            ->withHeader('X-Frame-Options', 'DENY');
        $response->getHeaders();
        $response->getHeader('Content-Type');
        $response->hasHeader('X-Request-Id');
    });

    expect($ops)->toBeGreaterThan(5000);
});

it('keeps response cookie chaining above 5k ops/s', function () {
    $ops = opsPerSecond(function (): void {
        $response = new Response(200);
        $response
            ->withCookie('session', 'abc123xyz', ['secure' => true, 'httponly' => true])
            ->withCookie('theme', 'dark')
            ->withCookie('lang', 'pt-BR', ['path' => '/app']);
        $response->getCookies();
        $response->getCookie('session');
    });

    expect($ops)->toBeGreaterThan(5000);
});

it('keeps a ten middleware pipeline above 5k ops/s', function () {
    $passThrough = new class implements MiddlewareInterface {
        public function process(
            RequestInterface $request,
            ResponseInterface $response,
            Closure $next
        ): ResponseInterface {
            return $next($request, $response);
        }
    };

    $manager = new MiddlewareManager();

    for ($i = 0; $i < 10; $i++) {
        $manager->add($passThrough);
    }

    $_SERVER = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/test'];
    $_GET = [];
    $_POST = [];

    $ops = opsPerSecond(function () use ($manager): void {
        $manager->handle(new Request(), new Response(200, [], 'ok'));
    }, 2000);

    expect($ops)->toBeGreaterThan(5000);
});

it('keeps URI parsing above 5k ops/s', function () {
    $url = 'https://user:pass@host.example.com:8443/docs/search?q=php&lang=en#section';

    $ops = opsPerSecond(function () use ($url): void {
        $uri = Uri::fromUrl($url);
        $uri->getScheme();
        $uri->getHost();
        $uri->getPath();
        $uri->getQuery();
        $uri->getFragment();
        (string) $uri;
    });

    expect($ops)->toBeGreaterThan(5000);
});
