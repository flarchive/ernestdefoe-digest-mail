@php
    // Flarum 2 keeps the forum logo as WebP, which many mail clients can't
    // show. From 2.0.0 core gives emails their own logo instead: one the admin
    // uploaded for email, or a PNG copy of the forum logo. Use the one core's
    // emails do.
    if (class_exists(\Flarum\Mail\EmailLogo::class)) {
        $logoUrl  = resolve(\Flarum\Mail\EmailLogo::class)->resolve()['url'] ?? null;
    } else {
        $logoPath = $settings->get('logo_path');
        $logoUrl  = $logoPath ? $url->to('forum')->path('assets/' . $logoPath) : null;
    }

    $c = ($theme === 'dark') ? $dk : $lt;

    $periodWord = $translator->trans('ernestdefoe-digest-mail.email.period.' . $content->frequency);

    /*
     * The digest heading, per frequency.
     *
     * A daily digest used to read "What's been happening this day", because
     * the heading interpolated the same {period} word that strings like
     * "+{points} this {period}" need. Each frequency now gets its own
     * sentence.
     *
     * Falls back to the generic "this {period}" heading when a locale has not
     * translated the specific key — trans() hands back the key itself when it
     * has no translation, which would otherwise print the raw key to the
     * reader. Same guard the mailer uses for the frequency label.
     */
    $headingKey  = 'ernestdefoe-digest-mail.email.heading_' . $content->frequency;
    $headingText = $translator->trans($headingKey);
    if ($headingText === $headingKey) {
        $headingText = $translator->trans(
            'ernestdefoe-digest-mail.email.heading',
            ['{period}' => $periodWord]
        );
    }

    // Team logo + name helper
    $renderTeam = function ($team, string $align = 'left') use ($c) {
        $name = e($team->name);
        $logo = $team->logo_path ?? null;
        $nameSpan = '<span style="font-size:15px; font-weight:500; color:' . $c['text'] . '; display:block; margin-top:6px;">' . $name . '</span>';
        if (!$logo) return $nameSpan;
        $img = '<img src="' . e($logo) . '" alt="' . $name . '" width="72" height="72"'
             . ' style="width:72px; height:72px; object-fit:contain; display:block; border-radius:6px;" />';
        return $img . $nameSpan;
    };

    // Section header helper
    $sectionHeader = function (string $label) use ($primaryColor) {
        return '<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:24px;">'
             . '<tr><td style="text-align:center; font-size:18px; font-weight:700; letter-spacing:2px; text-transform:uppercase;'
             . ' color:' . $primaryColor . '; padding-bottom:12px;">'
             . $label . '</td></tr></table>';
    };

    // Section divider — option C: short centred bar in primary color
    $sectionDivider = function () use ($primaryColor) {
        return '<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:40px 0 32px;">'
             . '<tr><td style="text-align:center; font-size:0; line-height:0;">'
             . '<div style="display:inline-block; width:48px; height:2px; background-color:' . $primaryColor . '; border-radius:2px;">&nbsp;</div>'
             . '</td></tr></table>';
    };

@endphp
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="color-scheme" content="{{ $theme === 'auto' ? 'light dark' : $theme }}" />
    <meta name="supported-color-schemes" content="{{ $theme === 'auto' ? 'light dark' : $theme }}" />
    <title>{{ $translator->trans('ernestdefoe-digest-mail.email.document_title', ['{forum}' => $forumTitle, '{frequency}' => $frequencyLabel]) }}</title>
    <style>
        body, table, td, a { -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%; }
        table, td { mso-table-lspace:0pt; mso-table-rspace:0pt; }
        img { -ms-interpolation-mode:bicubic; border:0; outline:none; text-decoration:none; }
        a { text-decoration:none; }
        @media only screen and (max-width:620px) {
            .wrapper  { width:100% !important; }
            .pad      { padding-left:24px !important; padding-right:24px !important; }
            .podium-cell { display:block !important; width:100% !important; padding:0 0 10px 0 !important; }
        }
        @if ($theme === 'auto')
        @media (prefers-color-scheme: dark) {
            .body-bg    { background-color:{{ $dk['bg']      }} !important; }
            .card       { background-color:{{ $dk['surface']  }} !important; }
            .card-foot  { background-color:{{ $dk['surface2'] }} !important; border-top-color:{{ $dk['border'] }} !important; }
            .t-main     { color:{{ $dk['text']      }} !important; }
            .t-muted    { color:{{ $dk['textMuted'] }} !important; }
            .t-strong   { color:{{ $dk['text']      }} !important; }
            .row-border { border-bottom-color:{{ $dk['border'] }} !important; }
            .surface2   { background-color:{{ $dk['surface2'] }} !important; }
            .card-tint  { background-color:{{ $dk['surface2'] }} !important; border-color:{{ $dk['border'] }} !important; }
            .score-bg   { background-color:{{ $dk['surface2'] }} !important; border-color:{{ $dk['border'] }} !important; }
            .vs-bg      { background-color:{{ $dk['surface2'] }} !important; border-color:{{ $dk['border'] }} !important; }
        }
        @endif
    </style>
</head>
<body class="body-bg" style="margin:0; padding:0; background-color:{{ $c['bg'] }}; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:16px; line-height:1.6; color:{{ $c['text'] }};">

<table class="body-bg" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:{{ $c['bg'] }};"><tr><td align="center" style="padding:36px 16px;">
<table class="wrapper card" width="600" cellpadding="0" cellspacing="0" role="presentation" style="background-color:{{ $c['surface'] }}; border-radius:12px; overflow:hidden; box-shadow:0 1px 6px rgba(0,0,0,.10);">

{{-- ── HEADER ───────────────────────────────────────────────────────────── --}}
<tr>
    <td class="pad" style="padding:36px 48px 30px; text-align:center; border-bottom:3px solid {{ $primaryColor }};">
        @if ($logoUrl)
            <a href="{{ $forumUrl }}" style="text-decoration:none; display:block;">
                <img src="{{ $logoUrl }}" alt="{{ $forumTitle }}" height="52" style="max-height:52px; max-width:240px; display:block; margin:0 auto;" />
            </a>
        @else
            <a href="{{ $forumUrl }}" style="color:{{ $primaryColor }}; font-size:26px; font-weight:600; text-decoration:none; letter-spacing:-0.5px;">{{ $forumTitle }}</a>
        @endif
        <p style="margin:10px 0 0; font-size:11px; font-weight:600; letter-spacing:2px; text-transform:uppercase; color:{{ $c['textMuted'] }};">{{-- 🚨 Do NOT uppercase this in PHP.

         Flarum's mail pipeline replaces every translation PARAMETER with an
         opaque marker — flarumsafevalue<hex>endflarumsafevalue — and puts the
         real value back after the view has rendered (Flarum\Mail\MutateEmail,
         via SafeSubstitution::restore). That restore matches the marker
         case-sensitively, with no /i flag.

         mb_strtoupper() therefore turned the marker into
         FLARUMSAFEVALUE4461696C79ENDFLARUMSAFEVALUE, which no longer matched,
         so subscribers received the raw marker under the logo instead of
         "Daily Digest" — 4461696c79 being the hex for "Daily".

         The uppercasing is already handled by text-transform on this element,
         which is how every other badge in this template does it. --}}
      {{ $translator->trans('ernestdefoe-digest-mail.email.header_badge', ['{frequency}' => $frequencyLabel]) }}</p>
    </td>
</tr>

{{-- ── TITLE + DATE ──────────────────────────────────────────────────────── --}}
<tr>
    <td class="pad" style="padding:30px 48px 26px; text-align:center; border-bottom:0.5px solid {{ $c['border'] }};">
        <h1 class="t-main" style="margin:0 0 10px; font-size:26px; font-weight:600; color:{{ $c['text'] }}; letter-spacing:-0.5px; line-height:1.3;">{{ $headingText }}</h1>
        <p class="t-muted" style="margin:0; font-size:15px; color:{{ $c['textMuted'] }};">{{ $content->periodStart->translatedFormat('F j') }} – {{ $periodEnd->translatedFormat('F j, Y') }}</p>
    </td>
</tr>

{{-- ── STATS BAR ─────────────────────────────────────────────────────────── --}}
@if (!empty($content->stats))
<tr>
    <td style="background-color:{{ $primaryColor }}; padding:0;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
            <td width="25%" style="padding:18px 8px; text-align:center; border-right:1px solid rgba(255,255,255,.2);">
                <span style="display:block; font-size:26px; font-weight:600; color:#fff; line-height:1; margin-bottom:5px;">{{ number_format($content->stats['posts']) }}</span>
                <span style="display:block; font-size:10px; font-weight:600; letter-spacing:1.2px; text-transform:uppercase; color:rgba(255,255,255,.75);">{{ $translator->trans('ernestdefoe-digest-mail.email.stats.posts') }}</span>
            </td>
            <td width="25%" style="padding:18px 8px; text-align:center; border-right:1px solid rgba(255,255,255,.2);">
                <span style="display:block; font-size:26px; font-weight:600; color:#fff; line-height:1; margin-bottom:5px;">{{ number_format($content->stats['discussions']) }}</span>
                <span style="display:block; font-size:10px; font-weight:600; letter-spacing:1.2px; text-transform:uppercase; color:rgba(255,255,255,.75);">{{ $translator->trans('ernestdefoe-digest-mail.email.stats.discussions') }}</span>
            </td>
            <td width="25%" style="padding:18px 8px; text-align:center; border-right:1px solid rgba(255,255,255,.2);">
                <span style="display:block; font-size:26px; font-weight:600; color:#fff; line-height:1; margin-bottom:5px;">{{ number_format($content->stats['newMembers']) }}</span>
                <span style="display:block; font-size:10px; font-weight:600; letter-spacing:1.2px; text-transform:uppercase; color:rgba(255,255,255,.75);">{{ $translator->trans('ernestdefoe-digest-mail.email.stats.new_members') }}</span>
            </td>
            <td width="25%" style="padding:18px 8px; text-align:center;">
                <span style="display:block; font-size:26px; font-weight:600; color:#fff; line-height:1; margin-bottom:5px;">{{ number_format($content->stats['activeUsers']) }}</span>
                <span style="display:block; font-size:10px; font-weight:600; letter-spacing:1.2px; text-transform:uppercase; color:rgba(255,255,255,.75);">{{ $translator->trans('ernestdefoe-digest-mail.email.stats.active_users') }}</span>
            </td>
        </tr></table>
    </td>
</tr>
@endif

{{-- ── BODY ──────────────────────────────────────────────────────────────── --}}
<tr><td class="pad" style="padding:36px 48px 40px;">

{{-- ── DISCUSSION ROW MACRO ─────────────────────────────────────────────── --}}
@php
// 🚨 Never hand markup to the translator as a parameter.
//
// In an email, Flarum's MailTranslator swaps every parameter for an opaque
// marker and puts the value back only after the template has rendered —
// HTML-escaped (Flarum\Mail\SafeSubstitution::restore). A `<strong>` passed
// as {user} was delivered to subscribers as visible source, and a value
// escaped here first came out escaped twice. So translate with no parameters
// (the placeholders come back intact), escape the sentence, and fill the
// placeholders here. Every value in $replace must already be safe HTML.
$tr = function (string $key, array $replace) use ($translator): string {
    return strtr(e($translator->trans($key)), $replace);
};
@endphp

@php
$discRow = function ($disc, string $metaHtml) use ($url, $c, $renderAvatar) {
    $href       = $url->to('forum')->route('discussion', ['id' => $disc->id . '-' . $disc->slug]);
    $avatar     = $disc->user ? $renderAvatar($disc->user, 44, 17) : '';
    $avatarCell = $avatar
        ? '<td width="58" style="vertical-align:top; padding-right:16px; padding-top:2px;">' . $avatar . '</td>'
        : '';
    return
        '<table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>'
        . $avatarCell
        . '<td style="vertical-align:top;">'
        . '<a class="t-main" href="' . $href . '" style="font-size:16px; font-weight:500; color:' . $c['text'] . '; text-decoration:none; line-height:1.4; display:block; margin-bottom:5px;">' . e($disc->title) . '</a>'
        . '<span class="t-muted" style="font-size:14px; color:' . $c['textMuted'] . '; line-height:1.5;">' . $metaHtml . '</span>'
        . '</td></tr></table>';
};
@endphp

{{-- ── FEATURED DISCUSSION ──────────────────────────────────────────────── --}}
@if ($content->featuredDiscussion)
@php
    $fd     = $content->featuredDiscussion;
    $fdHref = $url->to('forum')->route('discussion', ['id' => $fd->id . '-' . $fd->slug]);
    $fdMeta = $fd->comment_count . ' ' . ($fd->comment_count === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.reply') : $translator->trans('ernestdefoe-digest-mail.email.units.replies'));
    if ($fd->last_posted_at) $fdMeta .= ' &middot; ' . $tr('ernestdefoe-digest-mail.email.meta.last_activity', ['{time_ago}' => e($fd->last_posted_at->diffForHumans())]);
@endphp
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td class="card-tint" style="background-color:{{ $c['surface2'] }}; border:1.5px solid {{ $primaryColor }}; border-radius:10px; padding:24px 28px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
            <tr><td style="padding-bottom:16px;">
                <table cellpadding="0" cellspacing="0" role="presentation"><tr>
                    @if ($fd->user)
                    <td style="vertical-align:middle; padding-right:12px;">{!! $renderAvatar($fd->user, 44, 17) !!}</td>
                    <td style="vertical-align:middle;">
                        <span class="t-main" style="font-size:15px; font-weight:500; color:{{ $c['text'] }}; display:block;">{{ $fd->user->display_name }}</span>
                        <span class="t-muted" style="font-size:13px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.featured.author_label') }}</span>
                    </td>
                    @endif
                    <td style="vertical-align:middle; padding-left:12px;">
                        <span style="font-size:11px; font-weight:600; letter-spacing:1px; text-transform:uppercase; background-color:{{ $primaryColor }}; color:#fff; padding:3px 10px; border-radius:20px;">{{ $translator->trans('ernestdefoe-digest-mail.email.featured.badge') }}</span>
                    </td>
                </tr></table>
            </td></tr>
            <tr><td>
                <a href="{{ $fdHref }}" class="t-main" style="font-size:19px; font-weight:600; color:{{ $c['text'] }}; text-decoration:none; line-height:1.4; display:block; margin-bottom:8px;">{{ $fd->title }}</a>
                <p class="t-muted" style="margin:0 0 18px; font-size:14px; color:{{ $c['textMuted'] }};">{!! $fdMeta !!}</p>
                <a href="{{ $fdHref }}" style="display:inline-block; padding:10px 22px; background-color:{{ $primaryColor }}; color:#fff; font-size:14px; font-weight:500; text-decoration:none; border-radius:6px;">{{ $translator->trans('ernestdefoe-digest-mail.email.featured.cta') }}</a>
            </td></tr>
        </table>
    </td></tr>
</table>
@endif

@php $sectionOrder = $content->sectionOrder ?: ['discussions','members','stats','leaderboard','badges','pickem','picks','giveaways','gamepedia','favorites','awards']; @endphp
@foreach ($sectionOrder as $__section)
@switch($__section)

@case('discussions')
{{-- ── NEW DISCUSSIONS ───────────────────────────────────────────────────── --}}
@if ($content->newDiscussions->isNotEmpty())
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td>{!! $sectionHeader($translator->trans('ernestdefoe-digest-mail.email.sections.new_discussions')) !!}</td></tr>
    @foreach ($content->newDiscussions as $disc)
    @php
        $meta = '';
        if ($disc->user) $meta .= $tr('ernestdefoe-digest-mail.email.meta.started_by', ['{name}' => '<strong class="t-strong" style="font-weight:500; color:' . $c['text'] . ';">' . e($disc->user->display_name) . '</strong>']) . ' &middot; ';
        $meta .= $disc->comment_count . ' ' . ($disc->comment_count === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.reply') : $translator->trans('ernestdefoe-digest-mail.email.units.replies'));
    @endphp
    <tr><td class="row-border" style="padding:16px 0; border-bottom:0.5px solid {{ $c['border'] }};">{!! $discRow($disc, $meta) !!}</td></tr>
    @endforeach
</table>
@endif

{{-- ── HOT DISCUSSIONS ───────────────────────────────────────────────────── --}}
@if ($content->hotDiscussions->isNotEmpty())
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td>{!! $sectionHeader($translator->trans('ernestdefoe-digest-mail.email.sections.active_discussions')) !!}</td></tr>
    @foreach ($content->hotDiscussions as $disc)
    @php
        $meta = $disc->comment_count . ' ' . ($disc->comment_count === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.reply') : $translator->trans('ernestdefoe-digest-mail.email.units.replies'));
        if ($disc->lastPostedUser) $meta .= ' &middot; ' . $tr('ernestdefoe-digest-mail.email.meta.last_reply_by', ['{name}' => '<strong class="t-strong" style="font-weight:500; color:' . $c['text'] . ';">' . e($disc->lastPostedUser->display_name) . '</strong>']);
        if ($disc->last_posted_at) $meta .= ' &middot; ' . e($disc->last_posted_at->diffForHumans());
    @endphp
    <tr><td class="row-border" style="padding:16px 0; border-bottom:0.5px solid {{ $c['border'] }};">{!! $discRow($disc, $meta) !!}</td></tr>
    @endforeach
</table>
@endif

{{-- ── UNREAD DISCUSSIONS ────────────────────────────────────────────────── --}}
@if ($content->unreadDiscussions->isNotEmpty())
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td>{!! $sectionHeader($translator->trans('ernestdefoe-digest-mail.email.sections.unread')) !!}</td></tr>
    @foreach ($content->unreadDiscussions as $disc)
    @php
        $meta = '';
        if ($disc->user) $meta .= $tr('ernestdefoe-digest-mail.email.meta.by', ['{name}' => '<strong class="t-strong" style="font-weight:500; color:' . $c['text'] . ';">' . e($disc->user->display_name) . '</strong>']) . ' &middot; ';
        $meta .= $disc->comment_count . ' ' . ($disc->comment_count === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.reply') : $translator->trans('ernestdefoe-digest-mail.email.units.replies'));
        $meta .= ' &middot; ' . $tr('ernestdefoe-digest-mail.email.meta.started', ['{time_ago}' => e($disc->created_at->diffForHumans())]);
    @endphp
    <tr><td class="row-border" style="padding:16px 0; border-bottom:0.5px solid {{ $c['border'] }};">{!! $discRow($disc, $meta) !!}</td></tr>
    @endforeach
</table>
@endif
@break

@case('members')
{{-- ── NEW MEMBERS ───────────────────────────────────────────────────────── --}}
@if ($content->newMembers->isNotEmpty())
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td>{!! $sectionHeader($translator->trans('ernestdefoe-digest-mail.email.sections.new_members')) !!}</td></tr>
    @foreach ($content->newMembers as $member)
    <tr><td style="padding-bottom:8px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
            <tr><td class="surface2" style="background-color:{{ $c['surface2'] }}; border-radius:8px; padding:14px 16px; vertical-align:middle;">
                <table cellpadding="0" cellspacing="0" role="presentation"><tr>
                    <td style="vertical-align:middle; padding-right:14px;">{!! $renderAvatar($member, 44, 17) !!}</td>
                    <td style="vertical-align:middle;">
                        <span class="t-main" style="font-size:15px; font-weight:500; color:{{ $c['text'] }}; display:block;">{{ $member->display_name }}</span>
                        <span class="t-muted" style="font-size:13px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.members.joined', ['{time_ago}' => $member->joined_at->diffForHumans()]) }}</span>
                    </td>
                </tr></table>
            </td></tr>
        </table>
    </td></tr>
    @endforeach
</table>
@endif
@break

@case('stats')
{{-- Stats bar renders outside the switch above --}}
@break

@case('leaderboard')
@include('ernestdefoe-digest-mail::emails.sections.leaderboard')
@break

@case('badges')
@include('ernestdefoe-digest-mail::emails.sections.badges')
@break

@case('pickem')
@include('ernestdefoe-digest-mail::emails.sections.pickem')
@break

@case('picks')
@include('ernestdefoe-digest-mail::emails.sections.picks')
@break

@case('giveaways')
@include('ernestdefoe-digest-mail::emails.sections.giveaways')
@break

@case('gamepedia')
@include('ernestdefoe-digest-mail::emails.sections.gamepedia')
@break

@case('resofireGamepedia')
@include('ernestdefoe-digest-mail::emails.sections.resofire-gamepedia')
@break

@case('favorites')
@include('ernestdefoe-digest-mail::emails.sections.favorites')
@break

@case('awards')
@include('ernestdefoe-digest-mail::emails.sections.awards')
@break

@endswitch
@endforeach


{{-- ── CTA ─────────────────────────────────────────────────────────────── --}}
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-top:40px; border-top:0.5px solid {{ $c['border'] }}; padding-top:36px;">
    <tr><td align="center">
        <a href="{{ $forumUrl }}" style="display:inline-block; padding:14px 40px; background-color:{{ $primaryColor }}; color:#fff; font-size:16px; font-weight:500; text-decoration:none; border-radius:8px; letter-spacing:.2px;">{{ $translator->trans('ernestdefoe-digest-mail.email.button.visit', ['{forum}' => $forumTitle]) }}</a>
    </td></tr>
</table>

</td></tr>
{{-- /BODY --}}

{{-- ── FOOTER ───────────────────────────────────────────────────────────── --}}
<tr>
    <td class="pad card-foot" style="background-color:{{ $c['surface2'] }}; border-top:0.5px solid {{ $c['border'] }}; padding:24px 48px; text-align:center;">
        <p class="t-muted" style="margin:0 0 8px; font-size:13px; color:{{ $c['textMuted'] }}; line-height:1.7;">
            {!! $tr('ernestdefoe-digest-mail.email.footer.notice', ['{forum}' => '<a href="' . e($forumUrl) . '" class="t-muted" style="color:' . $c['textMuted'] . '; text-decoration:underline;">' . e($forumTitle) . '</a>', '{frequency}' => '<strong>' . e($frequencyLabel) . '</strong>']) !!}
        </p>
        <p class="t-muted" style="margin:0; font-size:13px; color:{{ $c['textMuted'] }};">
            <a href="{{ $unsubscribeUrl }}" class="t-muted" style="color:{{ $c['textMuted'] }}; text-decoration:underline;">{{ $translator->trans('ernestdefoe-digest-mail.email.footer.unsubscribe') }}</a>
            &nbsp;&middot;&nbsp;
            <a href="{{ $forumUrl }}" class="t-muted" style="color:{{ $c['textMuted'] }}; text-decoration:underline;">{{ $forumTitle }}</a>
            &nbsp;&middot;&nbsp; &copy; {{ $year }}
        </p>
    </td>
</tr>

</table>{{-- /CARD --}}
</td></tr></table>{{-- /WRAPPER --}}
</body>
</html>
