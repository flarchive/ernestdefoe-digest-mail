<?php

namespace ErnestDefoe\DigestMail\Api\Controller;

use ErnestDefoe\DigestMail\DigestMailer;
use ErnestDefoe\DigestMail\DigestQuery;
use ErnestDefoe\DigestMail\Token\UnsubscribeTokenGenerator;
use Flarum\Http\RequestUtil;
use Flarum\User\Exception\PermissionDeniedException;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\HtmlResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * GET /api/ernestdefoe/digest-mail/preview?frequency=weekly&theme=auto&style=discourse.
 *
 * Admin-only. Shows the admin's own digest in the browser exactly as it would
 * be mailed, in the saved style or the one named by ?style=, so a style can be
 * compared before it is switched on. Nothing is sent or recorded.
 */
class PreviewDigestController implements RequestHandlerInterface
{
    public function __construct(
        private DigestQuery $query,
        private DigestMailer $mailer,
        private UnsubscribeTokenGenerator $tokenGenerator,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        if (! $actor->isAdmin()) {
            throw new PermissionDeniedException();
        }

        $params = $request->getQueryParams();
        $frequency = (string) Arr::get($params, 'frequency', 'weekly');
        $theme = (string) Arr::get($params, 'theme', 'auto');
        $style = Arr::get($params, 'style');

        $content = $this->query->buildPreview(
            $actor,
            in_array($frequency, ['daily', 'weekly', 'monthly'], true) ? $frequency : 'weekly',
            in_array($theme, ['light', 'dark', 'auto'], true) ? $theme : 'auto',
            is_string($style) ? $style : null,
        );

        $html = $this->mailer->renderHtml($actor, $content, $this->tokenGenerator->getOrCreate($actor));

        // An email never runs scripts; the preview page doesn't either.
        return new HtmlResponse($html, 200, [
            'Content-Security-Policy' => "default-src 'none'; img-src * data:; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'",
            'Cache-Control' => 'no-store',
        ]);
    }
}
