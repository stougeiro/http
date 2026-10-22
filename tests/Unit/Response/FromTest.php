<?php declare(strict_types=1);

use STDW\Http\Response;
use STDW\Http\Response\EmptyResponse;
use STDW\Http\Response\FileResponse;
use STDW\Http\Response\HtmlResponse;
use STDW\Http\Response\JsonResponse;
use STDW\Http\Response\RedirectResponse;
use STDW\Http\Response\SseResponse;
use STDW\Http\Response\TextResponse;

describe('Response from()', function () {

    describe('Base Response', function () {
        it('copies status, headers, cookies and body', function () {
            $source = new Response(201, ['X-Test' => 'yes'], 'payload');
            $source->withCookie('sid', 'abc123');

            $target = (new Response())->from($source);

            expect($target->getStatus())->toBe(201)
                ->and($target->getHeader('X-Test'))->toBe('yes')
                ->and($target->getBody())->toBe('payload')
                ->and($target->getCookie('sid'))->not->toBeNull();
        });

        it('returns the target instance for chaining', function () {
            $target = new Response();

            expect($target->from(new Response()))->toBe($target);
        });

        it('copies cookie options', function () {
            $source = new Response();
            $source->withCookie('sid', 'abc123', [
                'path' => '/api',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);

            $cookie = (new Response())->from($source)->getCookie('sid');

            expect($cookie)->not->toBeNull()
                ->and($cookie['options']['path'])->toBe('/api')
                ->and($cookie['options']['httponly'])->toBeFalse()
                ->and($cookie['options']['samesite'])->toBe('Lax');
        });

        it('keeps its own body when source body is empty', function () {
            $target = (new Response(200, [], 'own'))->from(new Response());

            expect($target->getBody())->toBe('own');
        });
    });

    describe('EmptyResponse', function () {
        it('keeps status 204 and empty body, copying only state', function () {
            $source = new Response(404, ['X-Test' => 'yes'], '<h1>missing</h1>');
            $source->withCookie('sid', 'abc123');

            $target = (new EmptyResponse())->from($source);

            expect($target->getStatus())->toBe(204)
                ->and($target->getBody())->toBeNull()
                ->and($target->getHeader('X-Test'))->toBe('yes')
                ->and($target->getCookie('sid'))->not->toBeNull();
        });
    });

    describe('HtmlResponse', function () {
        it('copies status and body', function () {
            $source = new Response(500, [], '<p>error</p>');

            $target = (new HtmlResponse())->from($source);

            expect($target->getStatus())->toBe(500)
                ->and($target->getBody())->toBe('<p>error</p>');
        });
    });

    describe('TextResponse', function () {
        it('copies status and body', function () {
            $source = new Response(202, [], 'plain text');

            $target = (new TextResponse())->from($source);

            expect($target->getStatus())->toBe(202)
                ->and($target->getBody())->toBe('plain text');
        });
    });

    describe('JsonResponse', function () {
        it('copies status and valid JSON body', function () {
            $source = new Response(422, [], '{"error":"invalid"}');

            $target = (new JsonResponse())->from($source);

            expect($target->getStatus())->toBe(422)
                ->and($target->getBody())->toBe('{"error":"invalid"}');
        });

        it('keeps default body when source body is not valid JSON', function () {
            $source = new Response(500, [], '<p>error</p>');

            $target = (new JsonResponse())->from($source);

            expect($target->getBody())->toBe('{}');
        });

        it('keeps default body when source body is empty', function () {
            $target = (new JsonResponse())->from(new Response());

            expect($target->getBody())->toBe('{}');
        });
    });

    describe('RedirectResponse', function () {
        it('keeps its own status and body', function () {
            $source = new Response(404, ['X-Test' => 'yes'], 'ignored');

            $target = (new RedirectResponse('/login'))->from($source);

            expect($target->getStatus())->toBe(302)
                ->and($target->getBody())->toBeNull()
                ->and($target->getHeader('X-Test'))->toBe('yes');
        });
    });

    describe('FileResponse', function () {
        it('keeps its own status and body', function () {
            $path = sys_get_temp_dir() . '/from_test_' . uniqid() . '.txt';
            file_put_contents($path, 'file-content');

            try {
                $source = new Response(418, ['X-Test' => 'yes'], 'ignored');
                $target = (new FileResponse($path))->from($source);

                expect($target->getStatus())->toBe(200)
                    ->and($target->getBody())->toBeNull()
                    ->and($target->getHeader('X-Test'))->toBe('yes');
            } finally {
                unlink($path);
            }
        });
    });

    describe('SseResponse', function () {
        it('keeps its own status and body', function () {
            $source = new Response(418, ['X-Test' => 'yes'], 'ignored');

            $target = (new SseResponse(fn () => null))->from($source);

            expect($target->getStatus())->toBe(200)
                ->and($target->getHeader('X-Test'))->toBe('yes');
        });
    });
});
