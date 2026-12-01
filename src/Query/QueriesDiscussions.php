<?php

namespace ErnestDefoe\DigestMail\Query;

use Carbon\Carbon;
use Flarum\Discussion\Discussion;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * QueriesDiscussions: extracted from DigestQuery to keep each integration's digest queries
 * in its own cohesive unit. Composed into DigestQuery via `use`.
 */
trait QueriesDiscussions
{
    // -------------------------------------------------------------------------
    // Section 0 — Featured discussion
    // -------------------------------------------------------------------------

    /**
     * Load the admin-pinned featured discussion, if one is configured and
     * the discussion is still visible (not hidden, not deleted).
     *
     * Returns the Discussion model or null.
     */
    public function getFeaturedDiscussion(User $actor): ?Discussion
    {
        $raw = $this->settings->get('ernestdefoe-digest-mail.featured_discussion_id');
        if (! $raw) {
            return null;
        }

        $id = (int) $raw;
        if ($id <= 0) {
            return null;
        }

        return $this->withoutSpoilers(Discussion::whereVisibleTo($actor))
            ->where('discussions.id', $id)
            ->whereNull('discussions.hidden_at')
            ->with(['user', 'lastPostedUser'])
            ->first();
    }

    // -------------------------------------------------------------------------
    // Section 1 — New discussions
    // -------------------------------------------------------------------------

    public function getNewDiscussions(User $actor, Carbon $since, int $limit): Collection
    {
        return $this->withoutSpoilers(Discussion::whereVisibleTo($actor))
            ->select([
                'discussions.id',
                'discussions.title',
                'discussions.slug',
                'discussions.comment_count',
                'discussions.participant_count',
                'discussions.first_post_id',
                'discussions.created_at',
                'discussions.user_id',
                'discussions.last_posted_user_id',
            ])
            ->where('discussions.created_at', '>=', $since)
            ->whereNull('discussions.hidden_at')
            ->with(['user', 'lastPostedUser'])
            ->orderByDesc('discussions.created_at')
            ->limit($limit)
            ->get();
    }

    // -------------------------------------------------------------------------
    // Section 2 — Hot discussions
    // -------------------------------------------------------------------------

    public function getHotDiscussions(User $actor, Carbon $since, int $limit): Collection
    {
        $replyWeight = (float) $this->settings->get('ernestdefoe-digest-mail.hot_reply_weight', 1.0);
        $recencyWeight = (float) $this->settings->get('ernestdefoe-digest-mail.hot_recency_weight', 0.5);

        // The hot score blends reply volume with recency. The recency term needs
        // "hours since last post", which has no portable SQL spelling
        // (TIMESTAMPDIFF is MySQL-only; PG/SQLite differ), so we pull a bounded
        // candidate set for the digest window and rank in PHP. The window itself
        // (last_posted_at >= since) keeps the candidate set small.
        $candidates = $this->withoutSpoilers(Discussion::whereVisibleTo($actor))
            ->select([
                'discussions.id',
                'discussions.title',
                'discussions.slug',
                'discussions.comment_count',
                'discussions.participant_count',
                'discussions.first_post_id',
                'discussions.created_at',
                'discussions.last_posted_at',
                'discussions.user_id',
                'discussions.last_posted_user_id',
            ])
            ->where('discussions.last_posted_at', '>=', $since)
            ->whereNull('discussions.hidden_at')
            ->with(['user', 'lastPostedUser'])
            ->orderByDesc('comment_count')
            ->orderByDesc('last_posted_at')
            ->limit(max($limit * 5, 100))
            ->get();

        $now = Carbon::now();

        return $candidates
            ->sortByDesc(function (Discussion $d) use ($replyWeight, $recencyWeight, $now) {
                $hours = $d->last_posted_at ? max(0, $now->diffInHours($d->last_posted_at)) : PHP_INT_MAX;

                return ((int) $d->comment_count * $replyWeight)
                    + (1.0 / (1.0 + $hours * $recencyWeight));
            })
            ->take($limit)
            ->values();
    }

    // -------------------------------------------------------------------------
    // Section 3 — Unread discussions
    // -------------------------------------------------------------------------

    public function getUnreadDiscussions(User $actor, Carbon $since, int $limit): Collection
    {
        return $this->unreadQuery($actor, $since)
            ->select([
                'discussions.id',
                'discussions.title',
                'discussions.slug',
                'discussions.comment_count',
                'discussions.created_at',
                'discussions.user_id',
            ])
            ->with(['user'])
            ->orderByDesc('discussions.created_at')
            ->limit($limit)
            ->get();
    }

    /** How many of this period's discussions the member hasn't opened yet. */
    public function countUnreadDiscussions(User $actor, Carbon $since): int
    {
        return $this->unreadQuery($actor, $since)->count();
    }

    /**
     * Spoiler Shield hides a marked discussion or post from each member until
     * they have reached its place in the book, show or game. A digest's
     * sections are built once for every recipient, so with Spoiler Shield on
     * the digest only ever mails discussions and posts that carry no mark at
     * all: an allow-list, so the gate holds in the inbox too (titles, excerpts
     * and best replies), at no extra query per recipient. Members who are past
     * a mark read those discussions on the forum, not in the digest.
     *
     * @template T of Builder
     * @param T $query
     * @return T
     */
    private function withoutSpoilers(Builder $query, string $table = 'discussions'): Builder
    {
        return $this->spoilerShieldOn() ? $query->whereNull($table.'.spoiler_position') : $query;
    }

    private function spoilerShieldOn(): bool
    {
        return $this->extensions->isEnabled('ernestdefoe-spoiler-shield');
    }

    private function unreadQuery(User $actor, Carbon $since): Builder
    {
        return $this->withoutSpoilers(Discussion::whereVisibleTo($actor))
            ->leftJoin('discussion_user as du', function ($join) use ($actor) {
                $join->on('du.discussion_id', '=', 'discussions.id')
                     ->where('du.user_id', '=', $actor->id);
            })
            ->whereNull('du.user_id')
            ->where('discussions.created_at', '>=', $since)
            ->whereNull('discussions.hidden_at');
    }

    // -------------------------------------------------------------------------
    // Section 4 — New members
    // -------------------------------------------------------------------------

    public function getNewMembers(Carbon $since, int $limit): Collection
    {
        return User::query()
            ->select(['id', 'username', 'avatar_url', 'joined_at'])
            ->where('is_email_confirmed', true)
            ->where('joined_at', '>=', $since)
            ->orderByDesc('joined_at')
            ->limit($limit)
            ->get();
    }

    // -------------------------------------------------------------------------
    // Period stats — counts for the stats bar
    // -------------------------------------------------------------------------

    public function getStats(Carbon $since): array
    {
        // is_approved belongs to flarum/approval, which a forum may not have:
        // filtering on it unconditionally failed every digest there.
        $schema = $this->db->getSchemaBuilder();
        $postsApproved = $schema->hasColumn('posts', 'is_approved');
        $discussionsApproved = $schema->hasColumn('discussions', 'is_approved');

        $posts = \Flarum\Post\Post::where('created_at', '>=', $since)
            ->where('type', 'comment')
            ->whereNull('hidden_at')
            ->when($postsApproved, fn ($q) => $q->where('is_approved', true))
            ->count();

        $discussions = Discussion::where('created_at', '>=', $since)
            ->whereNull('hidden_at')
            ->when($discussionsApproved, fn ($q) => $q->where('is_approved', true))
            ->count();

        $newMembers = User::where('joined_at', '>=', $since)
            ->where('is_email_confirmed', true)
            ->count();

        $activeUsers = \Flarum\Post\Post::where('created_at', '>=', $since)
            ->where('type', 'comment')
            ->whereNull('hidden_at')
            ->when($postsApproved, fn ($q) => $q->where('is_approved', true))
            ->whereNotNull('user_id')
            ->distinct()
            ->count('user_id');

        return compact('posts', 'discussions', 'newMembers', 'activeUsers');
    }
}
