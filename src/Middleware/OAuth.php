<?php
/**
 * Copyright (c) 2016-2016 The callingallpapers.com Developer Team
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
 *
 * @author    Andreas Heigl<andreas@heigl.org>
 * @copyright 2016-2016 The callingallpapers.com Developer Team
 * @license   http://www.opensource.org/licenses/mit-license.php MIT-License
 * @version   0.0
 * @since     16.01.2016
 * @link      https://github.com/joindin/callingallpapers
 */

declare(strict_types=1);

namespace Callingallpapers\Api\Middleware;

use Callingallpapers\Api\PersistenceLayer\UserPersistenceLayer;
use Callingallpapers\Api\Problem\Unauthorized;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use UnexpectedValueException;

/**
 * GET is public. Every other method needs "Authorization: Bearer <token>".
 * The user name is added as request attribute "user".
 */
#[OA\SecurityScheme(
    securityScheme: 'bearer',
    type: 'http',
    description: 'Needed for POST, PUT and DELETE.',
    scheme: 'bearer',
)]
final readonly class OAuth implements MiddlewareInterface
{
    public function __construct(private UserPersistenceLayer $users)
    {
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        if ($request->getMethod() === 'GET') {
            return $handler->handle($request);
        }

        $auth = $request->getHeader('Authorization')[0] ?? '';
        $bearer = explode(' ', $auth)[1] ?? '';
        if ($bearer === '') {
            throw Unauthorized::noToken();
        }

        try {
            $user = $this->users->getUserForToken($bearer);
        } catch (UnexpectedValueException) {
            throw Unauthorized::invalidToken();
        }

        return $handler->handle($request->withAttribute('user', $user));
    }
}
