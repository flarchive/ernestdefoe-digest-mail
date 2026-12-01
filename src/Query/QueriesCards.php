<?php

namespace ErnestDefoe\DigestMail\Query;

use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Data the Discourse-inspired style adds: an excerpt, likes and the primary
 * tag for each discussion card, and the most-liked replies of the period.
 *
 * Every lookup is batched over the whole (already limited) set of discussions,
 * so the query count does not grow with the number of discussions shown, and
 * all of it runs once per send run as part of the shared data.
 */
trait QueriesCards
{
    /**
     * Formatting tags whose text may appear in an excerpt. Everything else is
     * dropped together with its text: spoilers (whose whole point is to stay
     * hidden), quotes of other posts, code blocks, images, uploads and embeds
     * from other extensions. An allow-list, so a tag added by an extension we
     * don't know about stays out of the email.
     */
    private const EXCERPT_TAGS = [
        'r', 't', 'p', 'br', 'B', 'I', 'U', 'S', 'EM', 'STRONG', 'DEL', 'INS',
        'URL', 'EMOJI', 'E', 'C', 'LIST', 'LI', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6',
        'USERMENTION', 'POSTMENTION',
    ];

    /**
     * Card data keyed by discussion id. Discussions need first_post_id loaded.
     *
     * @param Collection<int, Discussion> $discussions
     * @return array<int, array{excerpt: ?string, likes: ?int, tag: ?array{name: string, color: ?string}}>
     */
    public function getCards(Collection $discussions, bool $withExcerpts): array
    {
        $discussions = $discussions->unique('id')->values();
        if ($discussions->isEmpty()) {
            return [];
        }

        $likesOn = $this->extensions->isEnabled('flarum-likes');
        $tagsOn = $this->extensions->isEnabled('flarum-tags');

        $relations = [];
        if ($withExcerpts || $likesOn) {
            $relations['firstPost'] = function ($query) use ($withExcerpts, $likesOn) {
                $query->select(array_merge(
                    ['posts.id', 'posts.type', 'posts.discussion_id', 'posts.hidden_at'],
                    $withExcerpts ? ['posts.content'] : []
                ));
                if ($likesOn) {
                    $query->withCount('likes');
                }
                if ($this->spoilerShieldOn()) {
                    $query->whereNull('posts.spoiler_position');
                }
            };
        }
        if ($tagsOn) {
            $relations[] = 'tags';
        }
        if ($relations) {
            $discussions->load($relations);
        }

        $cards = [];
        foreach ($discussions as $discussion) {
            $post = $discussion->relationLoaded('firstPost') ? $discussion->getRelation('firstPost') : null;
            $shown = $post && ! $post->hidden_at;
            $cards[(int) $discussion->getKey()] = [
                'excerpt' => $withExcerpts && $shown ? self::excerpt($post->getRawOriginal('content')) : null,
                'likes' => $likesOn && $shown ? (int) $post->getAttribute('likes_count') : null,
                'tag' => $tagsOn ? self::primaryTag($discussion) : null,
            ];
            // The shared data is cached for the whole send run: keep the post
            // bodies and tag models out of it once the card is built.
            $discussion->unsetRelation('firstPost')->unsetRelation('tags');
        }

        return $cards;
    }

    /**
     * The most-liked replies of the period (opening posts excluded), as the
     * member actor can see them. Needs flarum/likes; without it the section
     * has nothing to rank by and is left out.
     *
     * @return list<array{excerpt: string, likes: int, user: ?User, discussion: Discussion, number: int}>
     */
    public function getBestReplies(User $actor, Carbon $since, int $limit): array
    {
        if ($limit <= 0 || ! $this->extensions->isEnabled('flarum-likes')) {
            return [];
        }

        $posts = $this->withoutSpoilers(Post::whereVisibleTo($actor), 'posts')
            ->where('posts.type', 'comment')
            ->where('posts.number', '>', 1)
            ->where('posts.created_at', '>=', $since)
            ->whereNull('posts.hidden_at')
            ->whereHas('discussion', fn ($query) => $this->withoutSpoilers($query))
            ->whereHas('likes')
            ->withCount('likes')
            ->with(['user', 'discussion'])
            ->orderByDesc('likes_count')
            ->orderByDesc('posts.created_at')
            ->limit($limit)
            ->get();

        $replies = [];
        foreach ($posts as $post) {
            $excerpt = self::excerpt($post->getRawOriginal('content'));
            // A reply that is all spoiler, quote or image has nothing to show.
            if ($excerpt === null || ! $post->discussion) {
                continue;
            }
            $replies[] = [
                'excerpt' => $excerpt,
                'likes' => (int) $post->getAttribute('likes_count'),
                'user' => $post->user,
                'discussion' => $post->discussion,
                'number' => (int) $post->number,
            ];
        }

        return $replies;
    }

    /**
     * Plain text from a post's stored XML, cut to about $max characters on a
     * word boundary. Markup characters (**, links' URLs, escapes) and any tag
     * outside the allow-list are removed; returns null when nothing is left.
     */
    public static function excerpt(?string $xml, int $max = 220): ?string
    {
        if ($xml === null || trim($xml) === '') {
            return null;
        }

        if ($xml[0] !== '<') {
            $text = $xml;
        } else {
            $dom = new DOMDocument();
            $previous = libxml_use_internal_errors(true);
            $loaded = $dom->loadXML($xml);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            if (! $loaded || ! $dom->documentElement) {
                return null;
            }

            $xpath = new DOMXPath($dom);
            // s/e hold the markup characters, i the ignored ones (escapes).
            foreach (iterator_to_array($xpath->query('//*')) as $node) {
                /** @var DOMElement $node */
                if (! in_array($node->nodeName, self::EXCERPT_TAGS, true) && $node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
            // Keep words of separate paragraphs and list items apart.
            foreach (iterator_to_array($xpath->query('//p | //br | //LI')) as $node) {
                $node->parentNode?->insertBefore($dom->createTextNode(' '), $node->nextSibling);
            }
            $text = $dom->documentElement->textContent;
        }

        // Mentions keep their source form (@"Name"#p12); show them as @Name.
        $text = preg_replace('/@"([^"]+)"#[a-z]?\d+/u', '@$1', $text) ?? $text;
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if ($text === '') {
            return null;
        }

        if (mb_strlen($text) > $max) {
            $cut = mb_substr($text, 0, $max);
            $space = mb_strrpos($cut, ' ');
            $text = rtrim($space > $max * 0.6 ? mb_substr($cut, 0, $space) : $cut, ' ,.;:-').'…';
        }

        return $text;
    }

    /** @return array{name: string, color: ?string}|null */
    private static function primaryTag(Discussion $discussion): ?array
    {
        $tags = $discussion->relationLoaded('tags') ? $discussion->getRelation('tags') : null;
        if (! $tags || $tags->isEmpty()) {
            return null;
        }

        // Primary tags (those with a position) first, children before their parents.
        $tag = $tags->sortBy(fn ($t) => [$t->position === null ? 1 : 0, $t->parent_id === null ? 1 : 0, $t->position])->first();

        return ['name' => (string) $tag->name, 'color' => $tag->color ?: null];
    }
}
