<?php declare(strict_types=1);

    namespace STDW\Http\Response;

    use InvalidArgumentException;

    use STDW\Contract\Http\ResponseInterface;
    use STDW\Http\Response;


    class FileResponse extends Response
    {
        /** @var string
         */
        protected string $filePath;


        /**
         * @param string $filePath
         * @param int $status
         * @param array<string, string> $headers
         * @param null|string $body
         * @return void
         * @throws InvalidArgumentException 
         */
        public function __construct(string $filePath, int $status = 200, array $headers = [], ?string $body = '')
        {
            if (str_contains($filePath, '..')) {
                throw new InvalidArgumentException("Invalid file path: path traversal detected");
            }

            $real = realpath($filePath);

            if ($real === false) {
                throw new InvalidArgumentException("Invalid file path: file does not exist");
            }

            $this->filePath = $real;

            parent::__construct($status, $headers, $body);
        }


        /**
         * @param int $code
         * @return ResponseInterface
         * @throws InvalidArgumentException
         */
        public function withStatus(int $code): ResponseInterface
        {
            if ( ! in_array($code, [200, 403, 404], true)) {
                throw new InvalidArgumentException("Invalid HTTP status code for FileResponse: {$code}");
            }

            $this->status = $code;

            return $this;
        }

        /**
         * @param null|string $body
         * @return ResponseInterface
         * @throws InvalidArgumentException 
         */
        public function withBody(?string $body): ResponseInterface
        {
            if (is_null($body) || $body === '') {
                return $this;
            }

            throw new InvalidArgumentException("Invalid body on FileResponse");
        }

        /** @return void
         */
        public function send(): void
        {
            /** Send
             */

            if ( ! is_file($this->filePath)) {
                $this->withStatus(404);
            }

            elseif ( ! is_readable($this->filePath)) {
                $this->withStatus(403);
            }

            else {
                $fileName = basename($this->filePath);
                $fileName = str_replace(['"', "\r", "\n"], '', $fileName);
                $fileSize = (string) filesize($this->filePath);

                $this
                    ->withStatus(200)
                    ->withHeader('Content-Description', 'File Transfer')
                    ->withHeader('Content-Type', 'application/octet-stream')
                    ->withHeader('Content-Disposition', 'attachment; filename="'.$fileName.'"')
                    ->withHeader('Content-Transfer-Encoding', 'binary')
                    ->withHeader('Expires', '0')
                    ->withHeader('Cache-Control', 'must-revalidate')
                    ->withHeader('Pragma', 'public')
                    ->withHeader('Content-Length', $fileSize);
            }

            parent::send();

            /** Download file
             */

            if ($this->status !== 200) {
                return;
            }

            $handle = fopen($this->filePath, 'rb');

            if ($handle) {
                fpassthru($handle);
                fclose($handle);
            }
        }


        /**
         * @param ResponseInterface $response
         * @return void
         */
        protected function copyStatusFrom(ResponseInterface $response): void
        { }

        /**
         * @param ResponseInterface $response
         * @return void
         */
        protected function copyBodyFrom(ResponseInterface $response): void
        { }
    }
