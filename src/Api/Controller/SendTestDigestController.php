<?php

namespace ErnestDefoe\DigestMail\Api\Controller;

use ErnestDefoe\DigestMail\DigestMailer;
use ErnestDefoe\DigestMail\DigestQuery;
use ErnestDefoe\DigestMail\Token\UnsubscribeTokenGenerator;
use Flarum\Http\RequestUtil;
use Flarum\Locale\TranslatorInterface;
use Flarum\User\Exception\PermissionDeniedException;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * POST /api/ernestdefoe/digest-mail/test-send.
 *
 * Renders and sends a digest email immediately to an arbitrary address,
 * without touching digest_last_sent_at or consuming any unsubscribe token.
 *
 * Admin only. Intended for verifying mail settings and template rendering.
 *
 * Request body (JSON):
 *   {
 *     "email":     "test@example.com",   // required — recipient address
 *     "frequency": "weekly"              // optional — daily|weekly|monthly, default "weekly"
 *   }
 *
 * Success response (200):
 *   { "sent": true, "to": "test@example.com", "frequency": "weekly" }
 *
 * Error responses:
 *   400  missing/invalid fields
 *   403  actor is not an admin
 *   500  mail sending failed (generic message; cause is logged server-side)
 */
class SendTestDigestController implements RequestHandlerInterface
{
    private const VALID_FREQUENCIES = ['daily', 'weekly', 'monthly'];

    public function __construct(
        private DigestQuery $query,
        private DigestMailer $mailer,
        private UnsubscribeTokenGenerator $tokenGenerator,
        private LoggerInterface $log,
        private TranslatorInterface $translator,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        // Admin only.
        $actor = RequestUtil::getActor($request);
        if (! $actor->isAdmin()) {
            throw new PermissionDeniedException();
        }

        $body = $request->getParsedBody();
        $email = trim((string) Arr::get($body, 'email', ''));
        $frequency = (string) Arr::get($body, 'frequency', 'weekly');
        $theme = (string) Arr::get($body, 'theme', 'auto');
        if (! in_array($theme, ['light', 'dark', 'auto'], true)) {
            $theme = 'auto';
        }

        // Validate inputs.
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return new JsonResponse(
                ['error' => $this->translator->trans('ernestdefoe-digest-mail.api.email_required')],
                400
            );
        }

        if (! in_array($frequency, self::VALID_FREQUENCIES, true)) {
            return new JsonResponse(
                ['error' => $this->translator->trans('ernestdefoe-digest-mail.api.frequency_invalid')],
                400
            );
        }

        // Build digest content using the actor's own visibility scope so the
        // preview reflects what a real subscriber would see. We look back one
        // full period so there is content to show even on a quiet forum.
        $content = $this->query->buildPreview($actor, $frequency, $theme);

        $testUser = clone $actor;
        $testUser->email = $email;
        $testUser->display_name = $testUser->display_name ?? $testUser->username;

        // Generate (or reuse) a real unsubscribe token so the link in the
        // test email is fully clickable. The next real digest send will
        // overwrite it with a fresh token automatically.
        $token = $this->tokenGenerator->getOrCreate($actor);

        try {
            $this->mailer->sendToUser($testUser, $content, $token);
        } catch (\Throwable $e) {
            // Log the real cause for the admin's server logs; don't leak the raw
            // exception message (which can include mail credentials / host detail)
            // back to the API caller.
            $this->log->error('[digest-mail] test send failed: '.$e->getMessage(), ['exception' => $e]);

            return new JsonResponse(
                ['error' => $this->translator->trans('ernestdefoe-digest-mail.api.mail_failed')],
                500
            );
        }

        $lb = $content->leaderboard;

        return new JsonResponse([
            'sent' => true,
            'to' => $email,
            'frequency' => $frequency,
            '_lb_enabled' => $lb['enabled'] ?? null,
            '_lb_count' => count($lb['entries'] ?? []),
        ]);
    }
}
