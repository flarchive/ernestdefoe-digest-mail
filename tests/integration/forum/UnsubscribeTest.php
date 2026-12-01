<?php

namespace ErnestDefoe\DigestMail\Tests\integration\forum;

use Carbon\Carbon;
use ErnestDefoe\DigestMail\Tests\integration\SeedsDigest;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The link at the foot of every digest. The signed token is the only
 * authentication — no session, no CSRF — so it must work for exactly the
 * member it was made for and only while it is valid.
 */
class UnsubscribeTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDigest;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDigest();
        $this->token = str_repeat('c', 64);
        $this->prepareDatabase([
            'digest_unsubscribe_tokens' => [
                ['id' => 1, 'user_id' => 3, 'token' => $this->token, 'created_at' => Carbon::now()->subDays(10)],
                ['id' => 2, 'user_id' => 6, 'token' => str_repeat('d', 64), 'created_at' => Carbon::now()->subDays(91)],
            ],
        ]);
    }

    private function frequency(int $userId): ?string
    {
        return $this->database()->table('users')->where('id', $userId)->value('digest_frequency');
    }

    #[Test]
    public function the_link_shows_the_members_choices()
    {
        $response = $this->send($this->requestUrl('GET', '/digest/unsubscribe?token='.$this->token));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('token='.$this->token.'&amp;frequency=', (string) $response->getBody());
    }

    #[Test]
    public function choosing_off_unsubscribes_and_spends_the_token()
    {
        $response = $this->send($this->requestUrl('GET', '/digest/unsubscribe?token='.$this->token.'&frequency=off'));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/digest/unsubscribe?saved=1', $response->getHeaderLine('Location'));
        $this->assertNull($this->frequency(3));
        $this->assertSame(0, $this->database()->table('digest_unsubscribe_tokens')->where('user_id', 3)->count());
    }

    #[Test]
    public function choosing_another_frequency_switches_to_it()
    {
        $this->send($this->requestUrl('GET', '/digest/unsubscribe?token='.$this->token.'&frequency=monthly'));

        $this->assertSame('monthly', $this->frequency(3));
    }

    #[Test]
    public function an_expired_or_unknown_token_changes_nothing()
    {
        foreach ([str_repeat('d', 64), str_repeat('e', 64)] as $token) {
            $response = $this->send($this->requestUrl('GET', '/digest/unsubscribe?token='.$token.'&frequency=off'));

            $this->assertSame(200, $response->getStatusCode());
            $this->assertStringNotContainsString('frequency=', (string) $response->getBody());
        }

        $this->assertSame('monthly', $this->frequency(6));
    }

    #[Test]
    public function an_unknown_token_on_a_save_is_looked_up_once()
    {
        $this->app();
        $db = $this->database();
        $db->flushQueryLog();
        $db->enableQueryLog();

        $this->send($this->requestUrl('GET', '/digest/unsubscribe?token='.str_repeat('e', 64).'&frequency=off'));

        $lookups = array_filter($db->getQueryLog(), fn (array $q) => str_contains($q['query'], 'digest_unsubscribe_tokens'));
        $db->disableQueryLog();

        $this->assertCount(1, $lookups);
    }

    private function oneClick(string $token): \Psr\Http\Message\ResponseInterface
    {
        // As a mail client sends it (RFC 8058): no session, no CSRF token.
        return $this->send(
            $this->requestUrl('POST', '/digest/unsubscribe?token='.$token)
                ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
                ->withParsedBody(['List-Unsubscribe' => 'One-Click'])
        );
    }

    #[Test]
    public function one_click_unsubscribes_without_a_login_and_can_be_repeated()
    {
        $this->assertSame('weekly', $this->frequency(3));

        $response = $this->oneClick($this->token);
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertNull($this->frequency(3), 'Digest switched off');
        $this->assertSame('', (string) $response->getBody());

        $again = $this->oneClick($this->token);
        $this->assertSame(200, $again->getStatusCode(), 'A repeat is harmless');
        $this->assertNull($this->frequency(3));
    }

    #[Test]
    public function one_click_answers_a_bad_or_expired_token_the_same_way_and_changes_nothing()
    {
        $expired = $this->oneClick(str_repeat('d', 64));
        $made_up = $this->oneClick(str_repeat('e', 64));

        foreach ([$expired, $made_up] as $response) {
            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('', (string) $response->getBody());
        }
        $this->assertSame('monthly', $this->frequency(6), 'The expired token changed nothing');
        $this->assertSame('weekly', $this->frequency(3));
    }
}
