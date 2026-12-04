<?php declare(strict_types=1);

use STDW\Http\Response\SseResponse;

if ( ! function_exists('fastcgi_finish_request')) {
    function fastcgi_finish_request(): bool
    {
        return true;
    }
}

final class FinishingSseResponse extends SseResponse
{
    protected function flushOutputBuffers(): void
    { }
}

it('finishes the request when fastcgi support exists', function () {
    $response = new FinishingSseResponse(static fn (): ?array => null);

    ob_start();

    try {
        $response->send();
        $output = ob_get_clean();
    } catch (Throwable $exception) {
        ob_end_clean();

        throw $exception;
    }

    expect($output)->toBe('');
});
