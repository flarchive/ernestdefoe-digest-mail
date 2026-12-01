<?php

namespace ErnestDefoe\DigestMail\View;

use ErnestDefoe\DigestMail\DigestContent;
use Flarum\Settings\SettingsRepositoryInterface;

/**
 * The colors, helpers and per-section data both digest styles share.
 *
 * Both email templates (Classic and Discourse-inspired) render the same
 * section partials (leaderboard, badges, picks…), which read these values.
 * They used to be worked out at the top of the Classic template; keeping them
 * here means the second template doesn't repeat them. Anything that has to go
 * through the mail view's translator (headings, period words) stays in the
 * templates, so Flarum's safe-substitution markers still apply to it.
 */
class TemplateData
{
    public function __construct(
        private SettingsRepositoryInterface $settings,
    ) {
    }

    /**
     * @param array<string, string>|null $darkColors from DigestMailer::darkColorsFromSecondary()
     * @return array<string, mixed>
     */
    public function for(DigestContent $content, string $forumUrl, ?array $darkColors): array
    {
        $primaryColor = $this->settings->get('theme_primary_color', '#4f46e5');
        $year = date('Y');
        $theme = $content->theme;

        $dk = $darkColors ?? [
            'bg' => '#111827', 'surface' => '#1f2937',
            'surface2' => '#263042', 'border' => '#2d3748',
            'text' => '#e5e7eb', 'textMuted' => '#9ca3af',
        ];
        $lt = [
            'bg' => '#f4f4f5', 'surface' => '#ffffff',
            'surface2' => '#f9fafb', 'border' => '#e5e7eb',
            'text' => '#111827', 'textMuted' => '#6b7280',
        ];

        // Deterministic avatar colour from username
        $avatarColor = function ($u) {
            $colors = ['#4f46e5', '#7c3aed', '#db2777', '#dc2626', '#d97706',
                '#059669', '#0284c7', '#0891b2', '#65a30d', '#9333ea'];

            return $colors[abs(crc32($u->username)) % count($colors)];
        };

        // Avatar helper
        $renderAvatar = function ($u, int $size = 40, int $fsize = 15) use ($avatarColor) {
            $initial = strtoupper(mb_substr($u->display_name ?? $u->username, 0, 1));
            $color = $avatarColor($u);
            if ($u->avatar_url) {
                return '<img src="'.e($u->avatar_url).'" alt="" width="'.$size.'" height="'.$size.'"'
                     .' style="border-radius:50%; display:block; width:'.$size.'px; height:'.$size.'px;" />';
            }

            return '<div style="width:'.$size.'px; height:'.$size.'px; border-radius:50%;'
                 .' background-color:'.$color.'; display:inline-block; text-align:center;'
                 .' line-height:'.$size.'px; font-size:'.$fsize.'px;'
                 .' font-weight:600; color:#fff;">'.$initial.'</div>';
        };

        // Badge circle — email-safe: renders the badge background colour with the
        // first letter of the badge name, since Font Awesome icons don't load in email clients.
        $badgeCircle = function ($badge, int $size = 44) {
            $initial = strtoupper(mb_substr($badge->name, 0, 1));
            $bg = e($badge->background_color ?: '#6b7280');
            $color = e($badge->icon_color ?: '#ffffff');
            $fsize = (int) round($size * 0.40);

            return '<div style="width:'.$size.'px; height:'.$size.'px; border-radius:50%;'
                 .' background-color:'.$bg.'; display:inline-block; text-align:center;'
                 .' line-height:'.$size.'px; font-size:'.$fsize.'px;'
                 .' font-weight:700; color:'.$color.';">'.$initial.'</div>';
        };

        $periodEnd = $content->periodStart->copy()->add(
            $content->frequency === 'daily' ? '1 day' :
            ($content->frequency === 'weekly' ? '1 week' : '1 month')
        );

        $lb = $content->leaderboard ?? [];
        $lbEnabled = ! empty($lb) && ($lb['enabled'] ?? false);
        $lbEntries = $lbEnabled ? ($lb['entries'] ?? []) : [];
        $lbMover = $lbEnabled ? ($lb['biggestMover'] ?? null) : null;
        $lbTop3 = array_slice($lbEntries, 0, 3);
        $lbRest = array_slice($lbEntries, 3);

        $bdg = $content->badges ?? [];
        $bdgEnabled = ! empty($bdg) && ($bdg['enabled'] ?? false);
        $bdgEarners = $bdgEnabled ? ($bdg['recentEarners'] ?? []) : [];
        $bdgMostEarned = $bdgEnabled ? ($bdg['mostEarned'] ?? null) : null;
        $bdgRarest = $bdgEnabled ? ($bdg['rarest'] ?? null) : null;

        $pk = $content->pickem ?? [];
        $pkEnabled = ! empty($pk) && ($pk['enabled'] ?? false);
        $pkUpcoming = $pkEnabled ? ($pk['upcomingEvents'] ?? []) : [];
        $pkResults = $pkEnabled ? ($pk['recentResults'] ?? []) : [];
        $pkLeaderboard = $pkEnabled ? ($pk['leaderboard'] ?? []) : [];
        $pkForumUrl = rtrim($forumUrl, '/').'/pickem';

        $pks = $content->picks ?? [];
        $pksEnabled = ! empty($pks) && ($pks['enabled'] ?? false);
        $pksConfidenceMode = $pksEnabled ? ($pks['confidenceMode'] ?? false) : false;
        $pksCurrentWeek = $pksEnabled ? ($pks['currentWeek'] ?? null) : null;
        $pksUpcoming = $pksEnabled ? ($pks['upcomingEvents'] ?? []) : [];
        $pksResults = $pksEnabled ? ($pks['recentResults'] ?? []) : [];
        $pksLeaderboard = $pksEnabled ? ($pks['leaderboard'] ?? []) : [];
        $pksLeaderboardLabel = $pksEnabled ? ($pks['leaderboardLabel'] ?? '') : '';
        $pksForumUrl = $pksEnabled ? ($pks['picksForumUrl'] ?? '') : '';

        $gv = $content->giveaways ?? [];
        $gvEnabled = ! empty($gv) && ($gv['enabled'] ?? false);
        $gvEndingSoon = $gvEnabled ? ($gv['endingSoon'] ?? []) : [];
        $gvRecentWinners = $gvEnabled ? ($gv['recentWinners'] ?? []) : [];
        $gvForumUrl = $gvEnabled ? ($gv['forumUrl'] ?? (rtrim($forumUrl, '/').'/giveaways')) : '';

        $gp = $content->gamepedia ?? [];
        $gpEnabled = ! empty($gp) && ($gp['enabled'] ?? false);
        $gpMostDiscussed = $gpEnabled ? ($gp['mostDiscussed'] ?? []) : [];
        $gpNewGames = $gpEnabled ? ($gp['newGames'] ?? []) : [];
        $gpForumUrl = rtrim($forumUrl, '/').'/gamepedia';

        $rgp = $content->resofireGamepedia ?? [];
        $rgpEnabled = ! empty($rgp) && ($rgp['enabled'] ?? false);
        $rgpMostDiscussed = $rgpEnabled ? ($rgp['mostDiscussed'] ?? []) : [];
        $rgpNewGames = $rgpEnabled ? ($rgp['newGames'] ?? []) : [];
        $rgpTopGenres = $rgpEnabled ? ($rgp['topGenres'] ?? []) : [];
        $rgpForumUrl = rtrim($forumUrl, '/').'/gamepedia';

        $favEntries = $content->favorites ?? [];

        $aw = $content->awards ?? [];
        $awEnabled = ! empty($aw) && ($aw['enabled'] ?? false);
        $awAwards = $awEnabled ? ($aw['awards'] ?? []) : [];
        $awForumUrl = rtrim($forumUrl, '/').'/awards';

        // huseyinfiliz/gamepedia cover URL — built from IGDB cover_image_id
        $gpCoverUrl = function (?string $imageId): ?string {
            if (! $imageId) {
                return null;
            }

            return 'https://images.igdb.com/igdb/image/upload/t_cover_big/'.$imageId.'.jpg';
        };

        // resofire/gamepedia cover URL — stored directly as a full URL on the game row
        $rgpCoverUrl = function (mixed $game): ?string {
            return ! empty($game->cover_image_url) ? $game->cover_image_url : null;
        };

        // Medal colours for podium
        $medals = [
            1 => ['emoji' => '🥇', 'bg' => '#fffbeb', 'border' => '#f5d96b'],
            2 => ['emoji' => '🥈', 'bg' => '#f8f8f8', 'border' => '#d8d8d8'],
            3 => ['emoji' => '🥉', 'bg' => '#fff6f2', 'border' => '#f0c4a8'],
        ];

        return compact(
            'primaryColor',
            'year',
            'theme',
            'dk',
            'lt',
            'avatarColor',
            'renderAvatar',
            'badgeCircle',
            'periodEnd',
            'lb',
            'lbEnabled',
            'lbEntries',
            'lbMover',
            'lbTop3',
            'lbRest',
            'bdg',
            'bdgEnabled',
            'bdgEarners',
            'bdgMostEarned',
            'bdgRarest',
            'pk',
            'pkEnabled',
            'pkUpcoming',
            'pkResults',
            'pkLeaderboard',
            'pkForumUrl',
            'pks',
            'pksEnabled',
            'pksConfidenceMode',
            'pksCurrentWeek',
            'pksUpcoming',
            'pksResults',
            'pksLeaderboard',
            'pksLeaderboardLabel',
            'pksForumUrl',
            'gv',
            'gvEnabled',
            'gvEndingSoon',
            'gvRecentWinners',
            'gvForumUrl',
            'gp',
            'gpEnabled',
            'gpMostDiscussed',
            'gpNewGames',
            'gpForumUrl',
            'rgp',
            'rgpEnabled',
            'rgpMostDiscussed',
            'rgpNewGames',
            'rgpTopGenres',
            'rgpForumUrl',
            'favEntries',
            'aw',
            'awEnabled',
            'awAwards',
            'awForumUrl',
            'gpCoverUrl',
            'rgpCoverUrl',
            'medals',
        );
    }
}
