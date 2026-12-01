<?php

namespace ErnestDefoe\DigestMail\Tests\integration\console;

use Carbon\Carbon;
use ErnestDefoe\DigestMail\DigestQuery;
use ErnestDefoe\DigestMail\Tests\integration\SeedsDigest;
use Flarum\Testing\integration\ConsoleTestCase;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use PHPUnit\Framework\Attributes\Test;

/**
 * The Discourse-inspired style: popular discussions as cards with an excerpt,
 * likes and tag, the most-liked replies in speech bubbles, and the reader's
 * unread count, all without the query count growing per discussion.
 */
class DiscourseStyleTest extends ConsoleTestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDigest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags', 'flarum-likes');
        $this->seedDigest();
        $this->setting('ernestdefoe-digest-mail.style', 'discourse');

        $yesterday = Carbon::now()->subDay();
        $this->prepareDatabase([
            'tags' => [
                ['id' => 1, 'name' => 'Extension Support', 'slug' => 'support', 'color' => '#7c3aed', 'position' => 0],
            ],
            'discussion_tag' => [
                ['discussion_id' => 1, 'tag_id' => 1],
            ],
            'posts' => [
                ['id' => 5, 'discussion_id' => 1, 'number' => 2, 'user_id' => 6, 'type' => 'comment', 'created_at' => $yesterday,
                    'content' => '<r><p>Confirmed <STRONG><s>**</s>fixed<e>**</e></STRONG> on 1.3.0 <ISPOILER><s>&gt;!</s>the ending<e>!&lt;</e></ISPOILER></p></r>'],
            ],
            'post_likes' => [
                ['post_id' => 1, 'user_id' => 3],
                ['post_id' => 5, 'user_id' => 3],
                ['post_id' => 5, 'user_id' => 5],
            ],
        ]);
        $this->loadEnglish();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function the_digest_shows_cards_best_replies_and_the_unread_count()
    {
        $this->runCommand(['command' => 'digest:send', '--frequency' => 'weekly']);

        $this->assertSame(['reader@machine.local'], $this->recipients());
        $html = self::$sent[0]['html'];

        $this->assertStringContainsString('Popular this week', $html);
        $this->assertStringContainsString('Fresh this week', $html);
        $this->assertStringContainsString('Extension Support', $html, 'The primary tag');
        $this->assertStringContainsString('>Hello</p>', $html, 'The excerpt of the first post');
        $this->assertMatchesRegularExpression('#>1</strong> like\b#', $html, 'Likes on the first post');

        $this->assertStringContainsString('Best replies', $html);
        $this->assertStringContainsString('Confirmed fixed on 1.3.0', $html, 'The reply, with its markup characters gone');
        $this->assertStringNotContainsString('the ending', $html, 'Never a spoiler');
        $this->assertStringContainsString('/d/1-fresh/2', $html, 'Links to the reply itself');

        $this->assertStringContainsString('unread for you', $html);
        $this->assertStringNotContainsString('Hidden by a moderator', $html);
        $this->assertStringNotContainsString('flarumsafevalue', $html, 'Every translated value was put back');
    }

    #[Test]
    public function excerpts_keep_inline_text_and_drop_everything_else()
    {
        $xml = '<r><p>Hi <USERMENTION displayname="Wlork" id="3">@"Wlork"#3</USERMENTION>, see <URL url="https://x.test"><s>[</s>the docs<e>](https://x.test)</e></URL>.</p>'
            .'<QUOTE><i>&gt; </i><p>quoted words</p></QUOTE>'
            .'<CODE><s>```</s>secret();<e>```</e></CODE>'
            .'<UNKNOWN-EMBED>tracking text</UNKNOWN-EMBED>'
            .'<p>Second <EM><s>_</s>paragraph<e>_</e></EM></p></r>';

        $this->assertSame('Hi @Wlork, see the docs. Second paragraph', DigestQuery::excerpt($xml));
        $this->assertNull(DigestQuery::excerpt('<r><ISPOILER><s>&gt;!</s>all spoiler<e>!&lt;</e></ISPOILER></r>'));
        $this->assertSame('plain text from an old install', DigestQuery::excerpt('plain text from an old install'));

        $long = DigestQuery::excerpt('<t>'.str_repeat('word ', 80).'</t>', 50);
        $this->assertLessThanOrEqual(51, mb_strlen($long));
        $this->assertStringEndsWith('word…', $long);
    }

    #[Test]
    public function the_query_count_does_not_grow_with_discussions_and_grows_flat_per_recipient()
    {
        Carbon::setTestNow(Carbon::now());
        $db = $this->database();
        // Give the seeded discussion a last poster like the ones added below,
        // or Laravel skips that eager load for it and the counts differ by
        // two for a reason that has nothing to do with the list's length.
        $db->table('discussions')->where('id', 1)->update(['last_posted_user_id' => 1]);

        $count = function () use ($db): int {
            $this->app()->getContainer()->make('cache.store')->flush();
            $db->table('users')->update(['digest_last_sent_at' => null]);
            $db->table('digest_send_log')->delete();
            $db->flushQueryLog();
            $db->enableQueryLog();
            $this->runCommand(['command' => 'digest:send', '--frequency' => 'weekly', '--user' => 3]);
            $db->disableQueryLog();

            return count($db->getQueryLog());
        };

        $count(); // warm-up: the first run creates the token
        $one = $count();

        // 19 more discussions, each tagged, with a liked first post and a liked reply.
        $now = Carbon::now()->subHours(3);
        for ($id = 10; $id < 29; $id++) {
            // A minute apart, so the newest (28) is first in every database's order.
            $now = Carbon::now()->subHours(3)->addMinutes($id);
            $db->table('discussions')->insert(['id' => $id, 'title' => "Discussion $id", 'slug' => "d$id", 'user_id' => 2, 'created_at' => $now, 'last_posted_at' => $now,
                'last_posted_user_id' => 2, 'comment_count' => 2, 'participant_count' => 2]);
            $db->table('posts')->insert([
                ['id' => $id * 10, 'discussion_id' => $id, 'number' => 1, 'user_id' => 2, 'type' => 'comment', 'content' => "<t><p>Opening $id</p></t>", 'created_at' => $now],
                ['id' => $id * 10 + 1, 'discussion_id' => $id, 'number' => 2, 'user_id' => 6, 'type' => 'comment', 'content' => "<t><p>Reply $id</p></t>", 'created_at' => $now],
            ]);
            $db->table('discussions')->where('id', $id)->update(['first_post_id' => $id * 10]);
            $db->table('discussion_tag')->insert(['discussion_id' => $id, 'tag_id' => 1]);
            $db->table('post_likes')->insert([['post_id' => $id * 10, 'user_id' => 3], ['post_id' => $id * 10 + 1, 'user_id' => 3]]);
        }
        $twenty = $count();

        $this->assertStringContainsString('Discussion 28', end(self::$sent)['html']);
        $this->assertSame($one, $twenty, 'Same queries for 1 discussion as for 20');

        // Recipients: every confirmed weekly member is due once the stamps are
        // cleared, so 2 of the seeded ones, then 50.
        $all = function () use ($db): int {
            $this->app()->getContainer()->make('cache.store')->flush();
            $db->table('users')->update(['digest_last_sent_at' => null]);
            $db->table('digest_send_log')->delete();
            self::$sent = [];
            $db->flushQueryLog();
            $db->enableQueryLog();
            $this->runCommand(['command' => 'digest:send', '--frequency' => 'weekly']);
            $db->disableQueryLog();

            return count($db->getQueryLog());
        };
        $all(); // warm-up for the token
        $two = $all();
        $this->assertCount(2, self::$sent);

        for ($id = 100; $id < 148; $id++) {
            $db->table('users')->insert(['id' => $id, 'username' => "member$id", 'email' => "member$id@machine.local", 'password' => 'x',
                'is_email_confirmed' => 1, 'joined_at' => Carbon::now()->subMonth(), 'digest_frequency' => 'weekly']);
        }
        $all(); // warm-up: the new members' tokens are created once
        $fifty = $all();
        $this->assertCount(50, self::$sent);

        $perRecipient = ($fifty - $two) / 48;
        $this->assertSame(0.0, fmod($fifty - $two, 48), "A fixed number of queries per recipient ($two for 2, $fifty for 50)");
        $this->assertLessThanOrEqual(6, $perRecipient, "Only the per-recipient work: unread count, token, stamp ($perRecipient per recipient)");
    }
}
