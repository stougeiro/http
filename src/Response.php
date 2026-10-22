<?php declare(strict_types=1);

    namespace STDW\Http;

    use InvalidArgumentException;

    use STDW\Contract\Http\ResponseInterface;
    use STDW\Http\Spec\HeadersTrait;


    class Response implements ResponseInterface
    {
        use HeadersTrait;


        /** @var int
         */
        protected int $status = 200;

        /** @var array<string, string>
         */
        protected array $headers = [];

        /**
         * @var array<string, array{
         *     name: string,
         *     value: string,
         *     options: array{
         *         expires?: int,
         *         path?: string,
         *         domain?: string,
         *         secure?: bool,
         *         httponly?: bool,
         *         samesite?: 'Lax'|'lax'|'None'|'none'|'Strict'|'strict'
         *     }
         * }>
         */
        protected array $cookies = [];

        /** @var null|string
         */
        protected ?string $body = null;


        /**
         * @param int $status 
         * @param array<string, string> $headers 
         * @param null|string $body 
         * @return void 
         */
        public function __construct(int $status = 200, array $headers = [], ?string $body = '')
        {
            $this->withStatus($status);

            foreach ($headers as $name => $value) {
                $this->withHeader($name, $value);
            }

            $this->withBody($body);
        }


        /**
         * @param ResponseInterface $response 
         * @return ResponseInterface 
         */
        public function from(ResponseInterface $response): ResponseInterface
        {
            $this->copyHeadersFrom($response);
            $this->copyCookiesFrom($response);
            $this->copyStatusFrom($response);
            $this->copyBodyFrom($response);

            return $this;
        }


        /** @return int 
         */
        public function getStatus(): int
        {
            return $this->status;
        }

        /**
         * @param int $code 
         * @return ResponseInterface 
         * @throws InvalidArgumentException
         */
        public function withStatus(int $code): ResponseInterface
        {
            if ($code < 100 || $code > 599) {
                throw new InvalidArgumentException("Invalid HTTP status code: {$code}");
            }

            $this->status = $code;

            return $this;
        }

        /** @return array<string, string>
         */
        public function getHeaders(): array
        {
            return $this->headers;
        }

        /**
         * @param string $name 
         * @return null|string 
         */
        public function getHeader(string $name): ?string
        {
            return $this->headers[$this->normalizeHeaderName($name)] ?? null;
        }

        /**
         * @param string $name 
         * @return bool 
         */
        public function hasHeader(string $name): bool
        {
            return isset($this->headers[$this->normalizeHeaderName($name)]);
        }

        /**
         * @param string $name 
         * @param string $value 
         * @return ResponseInterface 
         */
        public function withHeader(string $name, string $value): ResponseInterface
        {
            $key = $this->normalizeHeaderName($name);
            $this->headers[$key] = str_replace(["\r", "\n"], '', $value);

            return $this;
        }

        /**
         * @param string $name 
         * @return ResponseInterface 
         */
        public function withoutHeader(string $name): ResponseInterface
        {
            $key = $this->normalizeHeaderName($name);
            unset($this->headers[$key]);

            return $this;
        }

        /**
         * @return array<string, array{
         *     name: string,
         *     value: string,
         *     options: array{
         *         expires?: int,
         *         path?: string,
         *         domain?: string,
         *         secure?: bool,
         *         httponly?: bool,
         *         samesite?: 'Lax'|'lax'|'None'|'none'|'Strict'|'strict'
         *     }
         * }>
         */
        public function getCookies(): array
        {
            return $this->cookies;
        }

        /**
         * @param string $name
         * @return null|array{
         *     name: string,
         *     value: string,
         *     options: array{
         *         expires?: int,
         *         path?: string,
         *         domain?: string,
         *         secure?: bool,
         *         httponly?: bool,
         *         samesite?: 'Lax'|'lax'|'None'|'none'|'Strict'|'strict'
         *     }
         * }
         */
        public function getCookie(string $name): ?array
        {
            return $this->cookies[$name] ?? null;
        }

        /**
         * @param string $name 
         * @param string $value 
         * @param array{
         *     expires?: int,
         *     path?: string,
         *     domain?: string,
         *     secure?: bool,
         *     httponly?: bool,
         *     samesite?: 'Lax'|'lax'|'None'|'none'|'Strict'|'strict'
         * } $options 
         * @return ResponseInterface 
         */
        public function withCookie(string $name, string $value, array $options = []): ResponseInterface
        {
            $this->cookies[$name] = [
                'name' => $name,
                'value' => $value,
                'options' => $this->normalizeCookieOptions($options),
            ];

            return $this;
        }

        /**
         * @param string $name
         * @return ResponseInterface
         */
        public function withoutCookie(string $name): ResponseInterface
        {
            unset($this->cookies[$name]);

            return $this;
        }

        /** @return ResponseInterface
         */
        public function clearCookies(): ResponseInterface
        {
            $this->cookies = [];

            return $this;
        }

        /** @return null|string 
         */
        public function getBody(): ?string
        {
            return $this->body;
        }

        /**
         * @param null|string $body 
         * @return ResponseInterface 
         */
        public function withBody(?string $body): ResponseInterface
        {
            $this->body = $body;

            return $this;
        }

        /** @return void 
         */
        public function send(): void
        {
            $this->sendStatus();
            $this->sendHeaders();
            $this->sendCookies();
            $this->sendBody();
        }


        /** @return void 
         */
        protected function sendStatus(): void
        {
            http_response_code($this->status);
        }

        /** @return void 
         */
        protected function sendHeaders(): void
        {
            foreach ($this->headers as $name => $value) {
                header($this->canonicalizeHeaderName($name) . ': ' . $value);
            }
        }

        /** @return void 
         */
        protected function sendCookies(): void
        {
            /**
             * @var array{
             *     name: string,
             *     value: string,
             *     options: array{
             *         expires: int,
             *         path: string,
             *         domain: string,
             *         secure: bool,
             *         httponly: bool,
             *         samesite: 'Lax'|'lax'|'None'|'none'|'Strict'|'strict'
             *     }
             * } $cookie
             */
            foreach ($this->cookies as $cookie) {
                setcookie(
                    $cookie['name'],
                    $cookie['value'],
                    $cookie['options']
                );
            }
        }

        /** @return void 
         */
        protected function sendBody(): void
        {
            if (
                   $this->statusHasNoBody($this->status)
                || is_null($this->body)
                || $this->body === ''
            ) {
                return;
            }

            echo $this->body;
        }

        /**
         * @param int $code 
         * @return bool 
         */
        protected function statusHasNoBody(int $code): bool
        {
            return (
                ($code >= 100 && $code < 200)
                || $code === 204
                || $code === 304
            );
        }

        /**
         * Normalizes cookie options ensuring a complete shape.
         *
         * @param array{
         *     expires?: int,
         *     path?: string,
         *     domain?: string,
         *     secure?: bool,
         *     httponly?: bool,
         *     samesite?: 'Lax'|'lax'|'None'|'none'|'Strict'|'strict'
         * } $options 
         * @return array{
         *     expires: int,
         *     path: string,
         *     domain: string,
         *     secure: bool,
         *     httponly: bool,
         *     samesite: 'Lax'|'lax'|'None'|'none'|'Strict'|'strict'
         * }
         */
        protected function normalizeCookieOptions(array $options): array
        {
            return [
                'expires' => $options['expires'] ?? 0,
                'path' => $options['path'] ?? '/',
                'domain' => $options['domain'] ?? '',
                'secure' => $options['secure'] ?? $this->isSecureRequest(),
                'httponly' => $options['httponly'] ?? true,
                'samesite' => $options['samesite'] ?? 'strict',
            ];
        }

        /** @return bool 
         */
        protected function isSecureRequest(): bool
        {
            if ( ! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                return true;
            }

            if (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] === '443') {
                return true;
            }

            if ( ! empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
                return true;
            }

            return false;
        }

        /**
         * @param ResponseInterface $response 
         * @return void 
         */
        protected function copyHeadersFrom(ResponseInterface $response): void
        {
            foreach ($response->getHeaders() as $name => $value) {
                $this->withHeader($name, $value);
            }
        }

        /**
         * @param ResponseInterface $response 
         * @return void 
         */
        protected function copyCookiesFrom(ResponseInterface $response): void
        {
            foreach ($response->getCookies() as $cookie) {
                $this->withCookie($cookie['name'], $cookie['value'], $cookie['options']);
            }
        }

        /**
         * @param ResponseInterface $response 
         * @return void 
         */
        protected function copyStatusFrom(ResponseInterface $response): void
        {
            $this->withStatus($response->getStatus());
        }

        /**
         * @param ResponseInterface $response 
         * @return void 
         */
        protected function copyBodyFrom(ResponseInterface $response): void
        {
            $body = $response->getBody();

            if (is_null($body) || $body === '') {
                return;
            }

            $this->withBody($body);
        }
    }
