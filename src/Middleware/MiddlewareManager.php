<?php declare(strict_types=1);

namespace STDW\Http\Middleware;

use STDW\Contract\Http\MiddlewareManagerInterface;
use STDW\Contract\Http\MiddlewareInterface;
use STDW\Contract\Http\RequestHandlerInterface;
use STDW\Contract\Http\RequestInterface;
use STDW\Contract\Http\ResponseInterface;


class MiddlewareManager implements MiddlewareManagerInterface
{
    /** @var array<int, MiddlewareInterface>
     */
    protected array $middlewares = [];

    /** @var null|MiddlewareInterface|RequestHandlerInterface
     */
    protected MiddlewareInterface|RequestHandlerInterface|null $finalHandler = null;


    /**
     * @param MiddlewareInterface $middleware
     * @return void
     */
    public function add(MiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;
    }

    /**
     * @param MiddlewareInterface|RequestHandlerInterface $handler
     * @return void
     */
    public function setFinalHandler(MiddlewareInterface|RequestHandlerInterface $handler): void
    {
        $this->finalHandler = $handler;
    }

    /**
     * @param RequestInterface $request
     * @param ResponseInterface $response
     * @return ResponseInterface
     */
    public function handle(RequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $index = 0;
        $middlewares = $this->middlewares;
        $finalHandler = $this->finalHandler;

        $next = function (RequestInterface $req, ResponseInterface $res) use (&$index, $middlewares, $finalHandler, &$next): ResponseInterface {
            if ( ! isset($middlewares[$index])) {
                if ($finalHandler instanceof RequestHandlerInterface) {
                    return $finalHandler->handle($req, $res);
                }

                if ($finalHandler instanceof MiddlewareInterface) {
                    return $finalHandler->process($req, $res, static fn($q, $s) => $s);
                }

                return $res;
            }

            $middleware = $middlewares[$index++];

            return $middleware->process($req, $res, $next);
        };

        return $next($request, $response);
    }
}
