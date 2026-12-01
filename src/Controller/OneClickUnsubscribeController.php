<?php

namespace ErnestDefoe\DigestMail\Controller;

use ErnestDefoe\DigestMail\Token\UnsubscribeToken;
use Flarum\User\User;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\EmptyResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * POST /digest/unsubscribe?token=… — one-click unsubscribe (RFC 8058).
 *
 * Mail clients call this from the List-Unsubscribe header the digest carries,
 * with no session and no CSRF token (the route is exempt), so the signed
 * token is the only proof. A valid token turns the member's digest off and is
 * used up, as on the page. Every request gets the same empty 200, whether the
 * token was valid, already used or made up: the answer tells nothing about
 * tokens, and repeating the request changes nothing.
 */
class OneClickUnsubscribeController implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $token = UnsubscribeToken::findValid((string) Arr::get($request->getQueryParams(), 'token', ''));

        if ($token !== null) {
            User::query()->where('id', $token->user_id)->update(['digest_frequency' => null]);
            $token->delete();
        }

        return new EmptyResponse(200);
    }
}
