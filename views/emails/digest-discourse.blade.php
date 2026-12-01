@php
    /*
     * The Discourse-inspired digest. Layout ideas only (a colored band with
     * the period's numbers, popular discussions as cards, best replies in
     * speech bubbles); the markup and wording are this extension's own.
     *
     * Email-safe: tables and inline styles; the <style> block only adds the
     * phone layout and dark mode, so a client that drops it still gets a
     * readable light email. Colors, avatars and the section data come from
     * TemplateData, shared with the Classic template and its section partials.
     */
    $lt = [
        'bg' => '#f2f3f5', 'surface' => '#ffffff', 'surface2' => '#f6f7f9',
        'border' => '#e3e6ea', 'text' => '#1f2328', 'textMuted' => '#6b7280',
    ];
    $c = ($theme === 'dark') ? $dk : $lt;
    $accent = $accentColor;
    $font = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    $periodWord = $translator->trans('ernestdefoe-digest-mail.email.period.' . $content->frequency);

    // 🚨 Never hand markup or numbers to the mail translator as parameters: it
    // swaps every parameter for an opaque marker (so ICU plurals can't see the
    // number) and puts it back escaped after rendering. Translate with no
    // parameters, escape, then fill the placeholders; every value in $replace
    // must already be safe HTML. Plurals pick a _one/_other key here.
    $tr = function (string $key, array $replace = []) use ($translator): string {
        return strtr(e($translator->trans($key)), $replace);
    };
    $k = 'ernestdefoe-digest-mail.email.discourse.';
    $count = function (string $key, int $n, array $replace = []) use ($tr, $k): string {
        return $tr($k . $key . ($n === 1 ? '_one' : '_other'), $replace + ['{count}' => number_format($n)]);
    };

    $discUrl = fn ($d, ?int $near = null) => $url->to('forum')->route('discussion', array_filter(['id' => $d->id . '-' . $d->slug, 'near' => $near]));

    $button = function (string $label, string $href, bool $small = false) use ($accent): string {
        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td style="border-radius:6px; background-color:' . $accent . ';">'
            . '<a href="' . e($href) . '" style="display:inline-block; padding:' . ($small ? '8px 14px' : '11px 22px') . '; font-size:' . ($small ? '13' : '15') . 'px; font-weight:600; color:#ffffff; text-decoration:none; border-radius:6px;">' . $label . '</a>'
            . '</td></tr></table>';
    };
    $tag = function (?array $t) use ($c): string {
        if (! $t) return '';
        $color = $t['color'] ?: $c['textMuted'];
        return '<span style="display:inline-block; font-size:12px; font-weight:600; color:' . e($color) . '; white-space:nowrap;">'
            . '<span style="display:inline-block; width:8px; height:8px; border-radius:2px; background-color:' . e($color) . '; margin-right:6px; vertical-align:1px;"></span>'
            . e($t['name']) . '</span>';
    };
    $heading = fn (string $html) => '<tr><td class="px" style="padding:28px 24px 12px;"><h2 class="dm-text" style="margin:0; font-size:20px; font-weight:700; line-height:1.3; color:' . $c['text'] . ';">' . $html . '</h2></td></tr>';
    $card = fn (string $inner, string $pad = '22px 24px') => '<tr><td class="px-card" style="padding:0 16px 14px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="dm-card" style="background-color:' . $c['surface'] . '; border:1px solid ' . $c['border'] . '; border-radius:10px;"><tr><td class="card-pad" style="padding:' . $pad . ';">' . $inner . '</td></tr></table></td></tr>';

    // The shared section partials (leaderboard, badges, picks…) render inside a
    // card here: their heading becomes the card's title and they need no divider.
    $sectionHeader = fn (string $label) => '<h2 class="t-main" style="margin:0 0 16px; font-size:18px; font-weight:700; line-height:1.3; color:' . $c['text'] . ';">' . $label . '</h2>';
    $sectionDivider = fn () => '';
    $renderTeam = function ($team, string $align = 'left') use ($c) {
        $name = e($team->name);
        $nameSpan = '<span class="t-main" style="font-size:15px; font-weight:500; color:' . $c['text'] . '; display:block; margin-top:6px;">' . $name . '</span>';
        if (empty($team->logo_path)) return $nameSpan;
        return '<img src="' . e($team->logo_path) . '" alt="' . $name . '" width="72" height="72" style="width:72px; height:72px; object-fit:contain; display:block; border-radius:6px;" />' . $nameSpan;
    };
    $partials = ['leaderboard' => 'leaderboard', 'badges' => 'badges', 'pickem' => 'pickem', 'picks' => 'picks', 'giveaways' => 'giveaways',
        'gamepedia' => 'gamepedia', 'resofireGamepedia' => 'resofire-gamepedia', 'favorites' => 'favorites', 'awards' => 'awards'];

    $cards = $content->cards;
    $popular = $content->hotDiscussions->take($popularCount);
    if ($content->featuredDiscussion) {
        $popular = $popular->reject(fn ($d) => $d->id === $content->featuredDiscussion->id)->prepend($content->featuredDiscussion);
    }
    $shownIds = $popular->pluck('id')->all();
    $more = $content->newDiscussions->reject(fn ($d) => in_array($d->id, $shownIds, true));

    $stats = $content->stats;
    $band = [];
    if (! empty($stats)) {
        $band[] = [$stats['discussions'], $count('stat_discussions', (int) $stats['discussions'])];
        $band[] = [$stats['posts'], $count('stat_replies', (int) $stats['posts'])];
        $band[] = ($content->unreadCount ?? 0) > 0
            ? [$content->unreadCount, $tr($k . 'stat_unread')]
            : [$stats['newMembers'], $count('stat_members', (int) $stats['newMembers'])];
    }
    $sectionOrder = $content->sectionOrder ?: ['discussions', 'members', 'stats', 'leaderboard', 'badges', 'pickem', 'picks', 'giveaways', 'gamepedia', 'favorites', 'awards'];
@endphp
<!DOCTYPE html>
<html lang="{{ $translator->getLocale() }}" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="color-scheme" content="{{ $theme === 'auto' ? 'light dark' : $theme }}" />
<meta name="supported-color-schemes" content="{{ $theme === 'auto' ? 'light dark' : $theme }}" />
<title>{{ $translator->trans('ernestdefoe-digest-mail.email.document_title', ['{forum}' => $forumTitle, '{frequency}' => $frequencyLabel]) }}</title>
<style>
    body, table, td, a { -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%; }
    table, td { mso-table-lspace:0pt; mso-table-rspace:0pt; }
    img { -ms-interpolation-mode:bicubic; border:0; outline:none; text-decoration:none; }
    a { text-decoration:none; }
    @media only screen and (max-width:480px) {
        .container { width:100% !important; }
        .px { padding-left:16px !important; padding-right:16px !important; }
        .px-card { padding-left:10px !important; padding-right:10px !important; }
        .card-pad { padding:18px 16px !important; }
        .stack { display:block !important; width:100% !important; text-align:left !important; }
        .stack-gap { padding-top:14px !important; }
        .stat-num { font-size:28px !important; }
        .title { font-size:18px !important; }
        .hide-sm { display:none !important; }
        .show-sm { display:block !important; max-height:none !important; overflow:visible !important; padding-top:12px !important; }
        .podium-cell { display:block !important; width:100% !important; padding:0 0 10px 0 !important; }
    }
    @if ($theme === 'auto')
    @media (prefers-color-scheme: dark) {
        .dm-page, .body-bg { background-color:{{ $dk['bg'] }} !important; }
        .dm-card, .card { background-color:{{ $dk['surface'] }} !important; border-color:{{ $dk['border'] }} !important; }
        .dm-tail { border-top-color:{{ $dk['surface'] }} !important; }
        .dm-text, .t-main, .t-strong { color:{{ $dk['text'] }} !important; }
        .dm-muted, .t-muted { color:{{ $dk['textMuted'] }} !important; }
        .dm-rule, .row-border { border-color:{{ $dk['border'] }} !important; }
        .dm-chip, .surface2 { background-color:{{ $dk['surface2'] }} !important; }
        .card-tint, .score-bg, .vs-bg { background-color:{{ $dk['surface2'] }} !important; border-color:{{ $dk['border'] }} !important; }
    }
    [data-ogsc] .dm-page { background-color:{{ $dk['bg'] }} !important; }
    [data-ogsc] .dm-card { background-color:{{ $dk['surface'] }} !important; border-color:{{ $dk['border'] }} !important; }
    [data-ogsc] .dm-tail { border-top-color:{{ $dk['surface'] }} !important; }
    [data-ogsc] .dm-text, [data-ogsc] .t-main { color:{{ $dk['text'] }} !important; }
    [data-ogsc] .dm-muted, [data-ogsc] .t-muted { color:{{ $dk['textMuted'] }} !important; }
    @endif
</style>
</head>
<body class="dm-page" style="margin:0; padding:0; background-color:{{ $c['bg'] }}; font-family:{!! $font !!};">
<div style="display:none; max-height:0; overflow:hidden; opacity:0; mso-hide:all;">{{ $translator->trans($k . 'preheader', ['{forum}' => $forumTitle, '{period}' => $periodWord]) }}&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="dm-page" style="background-color:{{ $c['bg'] }}; font-family:{!! $font !!};">

{{-- ── BAND: logo, greeting and the period's numbers on the forum's color ── --}}
<tr><td align="center" style="background-color:{{ $primaryColor }}; padding:0;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" class="container" style="width:600px;">
    <tr><td align="center" style="padding:26px 24px 6px;">
        @if ($showLogo && $logoUrl)
            <a href="{{ $forumUrl }}"><img src="{{ $logoUrl }}" height="34" alt="{{ $forumTitle }}" style="display:block; height:34px; max-width:240px; border:0; color:#ffffff; font-size:20px; font-weight:700;" /></a>
        @else
            <a href="{{ $forumUrl }}" style="color:#ffffff; font-size:22px; font-weight:700; text-decoration:none;">{{ $forumTitle }}</a>
        @endif
    </td></tr>
    <tr><td align="center" class="px" style="padding:16px 24px 4px; color:#ffffff; font-size:15px; line-height:1.5;">
        {!! $tr($k . 'greeting', ['{period}' => e($periodWord), '{forum}' => e($forumTitle), '{name}' => e($user->display_name ?? $user->username)]) !!}
    </td></tr>
    @if ($band)
    <tr><td style="padding:12px 16px 30px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="table-layout:fixed;"><tr>
            @foreach ($band as [$n, $label])
            <td align="center" style="padding:0 4px;">
                <a href="{{ $forumUrl }}" style="color:#ffffff; text-decoration:none;">
                    <span class="stat-num" style="display:block; font-size:34px; font-weight:700; line-height:1.1;">{{ number_format($n) }}</span>
                    <span style="display:block; font-size:13px; font-weight:600; margin-top:4px; color:#ffffff; opacity:.85;">{!! $label !!}</span>
                </a>
            </td>
            @endforeach
        </tr></table>
    </td></tr>
    @else
    <tr><td style="padding:0 0 26px;"></td></tr>
    @endif
</table>
</td></tr>

<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" class="container" style="width:600px;">

@foreach ($sectionOrder as $__section)
@switch($__section)

@case('discussions')
    {{-- ── POPULAR: full cards ─────────────────────────────────────────── --}}
    @if ($popular->isNotEmpty())
        {!! $heading($tr($k . 'popular', ['{period}' => e($periodWord)])) !!}
        @foreach ($popular as $disc)
        @php
            $info = $cards[$disc->id] ?? ['excerpt' => null, 'likes' => null, 'tag' => null];
            $replies = max(0, (int) $disc->comment_count - 1);
            $isFeatured = $content->featuredDiscussion && $disc->id === $content->featuredDiscussion->id;
            ob_start();
        @endphp
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
                <td>{!! $tag($info['tag']) !!}@if ($isFeatured)<span style="display:inline-block; margin-left:8px; padding:2px 8px; border-radius:999px; background-color:{{ $accent }}; color:#ffffff; font-size:11px; font-weight:700;">{{ $translator->trans('ernestdefoe-digest-mail.email.featured.badge') }}</span>@endif</td>
                <td align="right" class="dm-muted" style="font-size:12px; color:{{ $c['textMuted'] }}; white-space:nowrap;">{{ $disc->created_at?->translatedFormat('M j') }}</td>
            </tr></table>
            <a href="{{ $discUrl($disc) }}" class="dm-text title" style="display:block; margin:10px 0 14px; font-size:20px; font-weight:700; line-height:1.3; color:{{ $c['text'] }}; text-decoration:none;">{{ $disc->title }}</a>
            @if ($disc->user)
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td valign="middle" width="32">{!! $renderAvatar($disc->user, 32, 14) !!}</td>
                <td valign="middle" style="padding-left:10px;">
                    <span class="dm-text" style="font-size:14px; font-weight:600; color:{{ $c['text'] }};">{{ $disc->user->display_name }}</span>
                    @if ($disc->created_at)<span class="dm-muted" style="font-size:13px; color:{{ $c['textMuted'] }};"> · {!! $tr($k . 'started', ['{time_ago}' => e($disc->created_at->diffForHumans())]) !!}</span>@endif
                </td>
            </tr></table>
            @endif
            @if ($info['excerpt'])
            <p class="dm-muted" style="margin:14px 0 0; font-size:15px; line-height:1.55; color:{{ $c['textMuted'] }};">{{ $info['excerpt'] }}</p>
            @endif
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="dm-rule" style="margin-top:18px; border-top:1px solid {{ $c['border'] }};"><tr>
                <td class="stack dm-muted" valign="middle" style="padding-top:14px; font-size:13px; color:{{ $c['textMuted'] }};">
                    @if ($info['likes'] !== null)<span style="color:#e11d48;">&#9829;</span> {!! $count('likes', $info['likes'], ['{count}' => '<strong class="dm-text" style="color:' . $c['text'] . ';">' . number_format($info['likes']) . '</strong>']) !!} &nbsp;&nbsp;@endif
                    {!! $count('replies', $replies, ['{count}' => '<strong class="dm-text" style="color:' . $c['text'] . ';">' . number_format($replies) . '</strong>']) !!}
                    @if ($disc->participant_count)&nbsp;&nbsp; {!! $count('people', (int) $disc->participant_count, ['{count}' => '<strong class="dm-text" style="color:' . $c['text'] . ';">' . number_format((int) $disc->participant_count) . '</strong>']) !!}@endif
                </td>
                <td class="stack stack-gap" align="right" valign="middle" style="padding-top:14px;">{!! $button($tr('ernestdefoe-digest-mail.email.featured.cta'), $discUrl($disc), true) !!}</td>
            </tr></table>
        {!! $card(ob_get_clean()) !!}
        @endforeach
    @endif

    {{-- ── BEST REPLIES: speech bubbles with a tail pointing at the author ── --}}
    @if (! empty($content->bestReplies))
        {!! $heading($tr($k . 'best_replies')) !!}
        @foreach ($content->bestReplies as $i => $reply)
        @php $replyUrl = $discUrl($reply['discussion'], $reply['number']); @endphp
        <tr><td class="px-card" style="padding:0 16px {{ $loop->last ? '6' : '22' }}px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
                <td class="dm-card card-pad" style="background-color:{{ $c['surface'] }}; border-radius:14px; padding:20px 22px;">
                    <p class="dm-text" style="margin:0; font-size:16px; line-height:1.6; color:{{ $c['text'] }};">{{ $reply['excerpt'] }}</p>
                </td>
            </tr></table>
            {{-- The tail: a CSS-border triangle. Outlook desktop leaves it out and keeps the bubble. --}}
            <div class="dm-tail" style="width:0; height:0; margin-left:26px; border-left:12px solid transparent; border-right:12px solid transparent; border-top:13px solid {{ $c['surface'] }}; font-size:0; line-height:0;">&nbsp;</div>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:8px;"><tr>
                <td width="44" valign="top" style="padding-left:16px;">@if ($reply['user']){!! $renderAvatar($reply['user'], 36, 15) !!}@endif</td>
                <td valign="top" style="padding-left:12px;">
                    @if ($reply['user'])<span class="dm-text" style="font-size:14px; font-weight:700; color:{{ $c['text'] }};">{{ $reply['user']->display_name }}</span>@endif
                    <span class="dm-muted" style="font-size:13px; color:{{ $c['textMuted'] }};"> · <span style="color:#e11d48;">&#9829;</span> {{ number_format($reply['likes']) }}</span><br />
                    <a href="{{ $replyUrl }}" class="dm-muted" style="font-size:13px; line-height:1.5; color:{{ $c['textMuted'] }}; text-decoration:underline;">{{ $reply['discussion']->title }}</a>
                </td>
                <td class="hide-sm" align="right" valign="middle" style="padding-left:12px; white-space:nowrap;">{!! $button($tr($k . 'read_reply'), $replyUrl, true) !!}</td>
            </tr></table>
            {{-- Phones: the button gets its own row instead of squeezing the title. --}}
            <div class="show-sm" style="display:none; max-height:0; overflow:hidden; mso-hide:all; padding-left:72px;">{!! $button($tr($k . 'read_reply'), $replyUrl, true) !!}</div>
        </td></tr>
        @endforeach
    @endif

    {{-- ── MORE NEW DISCUSSIONS: one compact list ───────────────────────── --}}
    @if ($more->isNotEmpty())
        {!! $heading($tr($k . 'more_new')) !!}
        @php ob_start(); @endphp
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            @foreach ($more as $disc)
            @php
                $info = $cards[$disc->id] ?? ['likes' => null, 'tag' => null];
                $replies = max(0, (int) $disc->comment_count - 1);
                $rule = $loop->last ? '' : 'border-bottom:1px solid ' . $c['border'] . ';';
            @endphp
            <tr>
                <td class="dm-rule" style="padding:12px 0; {{ $rule }}">
                    <a href="{{ $discUrl($disc) }}" class="dm-text" style="display:block; font-size:15px; font-weight:600; line-height:1.35; color:{{ $c['text'] }}; text-decoration:none;">{{ $disc->title }}</a>
                    @if ($info['tag'])<div style="margin-top:5px;">{!! $tag($info['tag']) !!}</div>@endif
                </td>
                <td align="right" valign="middle" class="dm-muted dm-rule" style="padding:12px 0 12px 12px; {{ $rule }} font-size:13px; color:{{ $c['textMuted'] }}; white-space:nowrap;">
                    @if ($info['likes'] !== null)<span style="color:#e11d48;">&#9829;</span> {{ number_format($info['likes']) }}<br />@endif
                    {!! $count('replies', $replies) !!}
                </td>
            </tr>
            @endforeach
            </table>
        {!! $card(ob_get_clean(), '6px 20px') !!}
    @endif
@break

@case('members')
    @if ($content->newMembers->isNotEmpty())
        @php $joined = max((int) ($stats['newMembers'] ?? 0), $content->newMembers->count()); @endphp
        {!! $heading($count('say_hello', $joined)) !!}
        @php ob_start(); @endphp
            <div style="text-align:center;">
            @foreach ($content->newMembers as $member)
                <div style="display:inline-block; width:76px; margin:6px 4px; text-align:center; vertical-align:top;">
                    <div style="display:inline-block;">{!! $renderAvatar($member, 44, 17) !!}</div>
                    <div class="dm-text" style="margin-top:6px; font-size:12px; font-weight:600; color:{{ $c['text'] }}; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $member->display_name }}</div>
                </div>
            @endforeach
            </div>
        {!! $card(ob_get_clean(), '14px 12px 18px') !!}
    @endif
@break

@case('stats')
    {{-- The numbers are in the band at the top. --}}
@break

@default
    @if (isset($partials[$__section]))
        @php $__html = trim($__env->make('ernestdefoe-digest-mail::emails.sections.' . $partials[$__section], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render()); @endphp
        @if ($__html !== '')
            {!! $card($__html, '22px 24px 0') !!}
        @endif
    @endif
@endswitch
@endforeach

    <tr><td align="center" style="padding:20px 24px 8px;">{!! $button($tr('ernestdefoe-digest-mail.email.button.visit', ['{forum}' => e($forumTitle)]), $forumUrl) !!}</td></tr>
    <tr><td class="px dm-muted" align="center" style="padding:18px 32px 40px; font-size:12px; line-height:1.6; color:{{ $c['textMuted'] }};">
        {!! $tr($k . 'footer_notice', ['{frequency}' => '<strong>' . e(mb_strtolower($frequencyLabel)) . '</strong>', '{forum}' => '<a href="' . e($forumUrl) . '" class="dm-muted" style="color:' . $c['textMuted'] . '; text-decoration:underline;">' . e($forumTitle) . '</a>']) !!}<br />
        <a href="{{ $unsubscribeUrl }}" class="dm-muted" style="color:{{ $c['textMuted'] }}; text-decoration:underline;">{{ $translator->trans('ernestdefoe-digest-mail.email.footer.unsubscribe') }}</a>
        &nbsp;&middot;&nbsp; &copy; {{ $year }}
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
