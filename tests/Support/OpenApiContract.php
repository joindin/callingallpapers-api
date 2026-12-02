<?php
/**
 * Copyright (c) The callingallpapers.com Developer Team
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

declare(strict_types=1);

namespace CallingallpapersTest\Api\Support;

use Callingallpapers\Api\Settings;
use League\OpenAPIValidation\PSR7\OperationAddress;
use League\OpenAPIValidation\PSR7\PathFinder;
use League\OpenAPIValidation\PSR7\ResponseValidator;
use League\OpenAPIValidation\PSR7\ServerRequestValidator;
use League\OpenAPIValidation\PSR7\ValidatorBuilder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;

/**
 * Validates requests and responses against public/openapi.json.
 *
 * Only active when the file exists, its version is the current
 * `git describe --tags --always` and .tools/openapi is installed.
 * Otherwise a PHPUnit warning (once per run) says why.
 */
final class OpenApiContract
{
    private static ?self $instance = null;

    private bool $warned = false;

    private function __construct(
        public readonly string $baseUrl,
        private readonly ?ServerRequestValidator $requests,
        private readonly ?ResponseValidator $responses,
        private readonly string $reason,
    ) {
    }

    public static function get(): self
    {
        return self::$instance ??= self::load();
    }

    /**
     * Validates the request and the response, or warns once why not.
     * With $validRequest = false only the response is validated, for
     * requests that are invalid on purpose (e.g. no token).
     */
    public function validate(
        ServerRequestInterface $request,
        ResponseInterface $response,
        bool $validRequest = true
    ): void {
        if ($this->requests === null || $this->responses === null) {
            if (! $this->warned) {
                $this->warned = true;
                trigger_error(
                    'OpenAPI tests skipped: ' . $this->reason,
                    E_USER_WARNING
                );
            }

            return;
        }

        $operation = $validRequest
            ? $this->requests->validate($request)
            : $this->operation($request);
        $this->responses->validate($operation, $response);
    }

    private function operation(
        ServerRequestInterface $request
    ): OperationAddress {
        $schema = $this->responses?->getSchema();
        if ($schema === null) {
            throw new RuntimeException('No OpenAPI spec loaded');
        }
        $found = new PathFinder(
            $schema,
            (string) $request->getUri(),
            strtolower($request->getMethod())
        )->search();
        if ($found === []) {
            throw new RuntimeException(sprintf(
                'No operation for %1$s %2$s in the spec',
                $request->getMethod(),
                $request->getUri()->getPath()
            ));
        }

        return $found[0];
    }

    private static function load(): self
    {
        $root = dirname(__DIR__, 2);
        $default = Settings::fromEnvironment([])->publicUrl;
        $file = $root . '/public/openapi.json';
        $tools = $root . '/.tools/openapi/vendor/autoload.php';

        if (! is_file($file)) {
            return self::unusable($default, 'public/openapi.json is '
                . 'missing; run composer openapi.');
        }
        $spec = json_decode((string) file_get_contents($file), true);
        $version = is_array($spec) && is_array($spec['info'] ?? null)
            ? $spec['info']['version'] ?? null
            : null;

        exec(
            'git -C ' . escapeshellarg($root)
                . ' describe --tags --always 2>/dev/null',
            $lines,
            $status
        );
        $current = trim($lines[0] ?? '');
        if ($status !== 0 || $current === '') {
            return self::unusable(
                $default,
                'cannot read the current version from git.'
            );
        }
        if ($version !== $current) {
            return self::unusable($default, sprintf(
                'public/openapi.json is version %1$s, current is %2$s; '
                . 'run composer openapi.',
                is_string($version) ? $version : '(none)',
                $current
            ));
        }
        if (! is_file($tools)) {
            return self::unusable($default, 'the validator is missing; '
                . 'run composer tools-install.');
        }
        require_once $tools;

        // The version matched, so $spec is an array here.
        $servers = $spec['servers'] ?? [];
        $url = is_array($servers) && is_array($servers[0] ?? null)
            ? $servers[0]['url'] ?? $default
            : $default;
        $builder = new ValidatorBuilder()->fromJsonFile($file);

        return new self(
            is_string($url) ? $url : $default,
            $builder->getServerRequestValidator(),
            $builder->getResponseValidator(),
            '',
        );
    }

    private static function unusable(string $baseUrl, string $reason): self
    {
        return new self($baseUrl, null, null, $reason);
    }
}
