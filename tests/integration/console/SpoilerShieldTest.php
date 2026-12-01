<?php

namespace ErnestDefoe\DigestMail\Tests\integration\console;

use Carbon\Carbon;
use ErnestDefoe\DigestMail\Tests\integration\SeedsDigest;
use Flarum\Testing\integration\ConsoleTestCase;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * With Spoiler Shield on, nothing it marks reaches an inbox: not the title of
 * a marked discussion, not its opening post, and not a marked reply, in
 * either style. The digest is built once for every recipient, so it mails
 * only what carries no mark (members past a mark read it on the forum).
 */
class SpoilerShieldTest extends ConsoleTestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDigest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags', 'flarum-likes', 'ernestdefoe-spoiler-shield');
        $this->seedDigest();

        $yesterday = Carbon::now()->subDay();
        $this->prepareDatabase([
            'discussions' => [
                ['id' => 7, 'title' => 'Ending of book five', 'slug' => 'ending', 'user_id' => 2, 'created_at' => $yesterday, 'last_posted_at' => $yesterday,
                    'comment_count' => 2, 'participant_count' => 2, 'first_post_id' => 70, 'spoiler_work' => 'bk:1', 'spoiler_position' => 500],
            ],
            'posts' => [
                ['id' => 70, 'discussion_id' => 7, 'number' => 1, 'user_id' => 2, 'type' => 'comment', 'created_at' => $yesterday, 'content' => '<t><p>The dragon dies</p></t>'],
                ['id' => 71, 'discussion_id' => 7, 'number' => 2, 'user_id' => 6, 'type' => 'comment', 'created_at' => $yesterday, 'content' => '<t><p>Reply inside the marked discussion</p></t>'],
                // A marked reply in an unmarked discussion.
                ['id' => 72, 'discussion_id' => 1, 'number' => 2, 'user_id' => 6, 'type' => 'comment', 'created_at' => $yesterday, 'content' => '<t><p>Marked reply text</p></t>',
                    'spoiler_position' => 500],
                // An unmarked reply, so the section itself still shows.
                ['id' => 73, 'discussion_id' => 1, 'number' => 3, 'user_id' => 5, 'type' => 'comment', 'created_at' => $yesterday, 'content' => '<t><p>Plain reply text</p></t>'],
            ],
            'post_likes' => [
                ['post_id' => 70, 'user_id' => 3, 'created_at' => $yesterday],
                ['post_id' => 71, 'user_id' => 3, 'created_at' => $yesterday],
                ['post_id' => 71, 'user_id' => 5, 'created_at' => $yesterday],
                ['post_id' => 72, 'user_id' => 3, 'created_at' => $yesterday],
                ['post_id' => 72, 'user_id' => 5, 'created_at' => $yesterday],
                ['post_id' => 73, 'user_id' => 3, 'created_at' => $yesterday],
            ],
        ]);
    }

    public static function styles(): array
    {
        return ['classic' => ['classic'], 'discourse' => ['discourse']];
    }

    #[Test]
    #[DataProvider('styles')]
    public function a_marked_discussion_or_reply_never_reaches_an_inbox(string $style)
    {
        $this->setting('ernestdefoe-digest-mail.style', $style);
        $this->loadEnglish();

        $this->runCommand(['command' => 'digest:send', '--frequency' => 'weekly']);

        $this->assertSame(['reader@machine.local'], $this->recipients(), 'Reader has not reached the mark (no progress saved)');
        $html = self::$sent[0]['html'];

        $this->assertStringContainsString('Fresh this week', $html, 'Unmarked discussions still arrive');
        $this->assertStringNotContainsString('Ending of book five', $html, 'Not the title');
        $this->assertStringNotContainsString('The dragon dies', $html, 'Not the opening post');
        $this->assertStringNotContainsString('Reply inside the marked discussion', $html, 'Not a reply in a marked discussion');
        $this->assertStringNotContainsString('Marked reply text', $html, 'Not a marked reply');
        $this->assertStringNotContainsString('/d/7', $html, 'No link to it either');

        if ($style === 'discourse') {
            $this->assertStringContainsString('Plain reply text', $html, 'Best replies still shows unmarked replies');
        }
    }
}
