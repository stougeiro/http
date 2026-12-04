<?php declare(strict_types=1);

namespace Bench\Support;

use Closure;
use STDW\Contract\Http\MiddlewareInterface;
use STDW\Contract\Http\RequestInterface;
use STDW\Contract\Http\ResponseInterface;

final class PassThroughMiddleware implements MiddlewareInterface
{
    public function process(
        RequestInterface $request,
        ResponseInterface $response,
        Closure $next
    ): ResponseInterface {
        return $next($request, $response);
    }
}
