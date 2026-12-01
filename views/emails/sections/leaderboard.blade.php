{{-- ── LEADERBOARD ───────────────────────────────────────────────────────── --}}
@if ($lbEnabled && !empty($lbEntries))
{!! $sectionDivider() !!}
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td>{!! $sectionHeader($translator->trans('ernestdefoe-digest-mail.email.sections.leaderboard')) !!}</td></tr>

    <tr><td style="padding-bottom:20px;">
        <p class="t-muted" style="margin:0; font-size:14px; color:{{ $c['textMuted'] }}; line-height:1.6;">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.rankings_note') }}</p>
    </td></tr>

    {{-- Podium top 3 --}}
    @if (count($lbTop3) === 3)
    <tr><td style="padding-bottom:16px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
            @foreach ($lbTop3 as $entry)
            @php
                $m      = $medals[$entry['rank']];
                $u      = $entry['user'];
                $pts    = number_format($entry['points']);
                $pPts   = $entry['periodPoints'];
                $change = $entry['rankChange'];
                $isNew  = $entry['isNew'];
                if ($isNew) {
                    $changeHtml = '<span style="font-size:11px; font-weight:600; color:#2fa899;">&#9733; ' . $translator->trans('ernestdefoe-digest-mail.email.leaderboard.change_new') . '</span>';
                } elseif ($change > 0) {
                    $changeHtml = '<span style="font-size:11px; font-weight:600; color:#2e9e5b;">&#9650; ' . $translator->trans('ernestdefoe-digest-mail.email.leaderboard.change_up', ['{n}' => $change]) . '</span>';
                } elseif ($change < 0) {
                    $changeHtml = '<span style="font-size:11px; font-weight:600; color:#e05c3a;">&#9660; ' . $translator->trans('ernestdefoe-digest-mail.email.leaderboard.change_down', ['{n}' => abs($change)]) . '</span>';
                } else {
                    $changeHtml = '<span style="font-size:11px; font-weight:500; color:#9ca3af;">&#8212; ' . $translator->trans('ernestdefoe-digest-mail.email.leaderboard.change_held') . '</span>';
                }
            @endphp
            <td class="podium-cell" width="33%" style="padding:0 5px; vertical-align:top;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                    <tr><td style="background-color:{{ $m['bg'] }}; border:1px solid {{ $m['border'] }}; border-radius:10px; padding:20px 12px 16px; text-align:center;">
                        <div style="font-size:24px; line-height:1; margin-bottom:10px;">{{ $m['emoji'] }}</div>
                        <div style="margin:0 auto 10px; width:48px; height:48px;">{!! $renderAvatar($u, 48, 18) !!}</div>
                        <div style="font-size:14px; font-weight:500; color:#111; margin-bottom:4px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $u->display_name }}</div>
                        <div style="font-size:15px; font-weight:600; color:{{ $primaryColor }}; margin-bottom:6px;">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.points', ['{points}' => $pts]) }}</div>
                        {!! $changeHtml !!}
                        @if ($pPts > 0)
                        <div style="font-size:12px; color:#9ca3af; margin-top:4px;">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.points_this_period', ['{points}' => number_format($pPts), '{period}' => $periodWord]) }}</div>
                        @endif
                    </td></tr>
                </table>
            </td>
            @endforeach
        </tr></table>
    </td></tr>
    @endif

    {{-- Ranks 4+ --}}
    @if (!empty($lbRest))
    <tr><td>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
            <tr>
                <td width="28" style="padding:0 0 10px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.col_rank') }}</td>
                <td style="padding:0 0 10px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.col_member') }}</td>
                <td width="56" style="padding:0 0 10px; text-align:center; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.col_move') }}</td>
                <td width="80" style="padding:0 0 10px; text-align:right; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.col_score') }}</td>
            </tr>
            @foreach ($lbRest as $entry)
            @php
                $u      = $entry['user'];
                $change = $entry['rankChange'];
                $isNew  = $entry['isNew'];
                $pPts   = $entry['periodPoints'];
                if ($isNew) {
                    $moveColor = '#2fa899'; $moveLabel = '&#9733; New';
                } elseif ($change > 0) {
                    $moveColor = '#2e9e5b'; $moveLabel = '&#9650; +' . $change;
                } elseif ($change < 0) {
                    $moveColor = '#e05c3a'; $moveLabel = '&#9660; ' . $change;
                } else {
                    $moveColor = '#9ca3af'; $moveLabel = '&#8212;';
                }
            @endphp
            <tr>
                <td class="row-border" style="padding:14px 0; border-bottom:0.5px solid {{ $c['border'] }}; vertical-align:middle;">
                    <span class="t-muted" style="font-size:13px; font-weight:500; color:{{ $c['textMuted'] }};">{{ $entry['rank'] }}</span>
                </td>
                <td class="row-border" style="padding:14px 8px; border-bottom:0.5px solid {{ $c['border'] }}; vertical-align:middle;">
                    <table cellpadding="0" cellspacing="0" role="presentation"><tr>
                        <td style="vertical-align:middle; padding-right:12px;">{!! $renderAvatar($u, 36, 14) !!}</td>
                        <td style="vertical-align:middle;">
                            <span class="t-main" style="font-size:15px; font-weight:500; color:{{ $c['text'] }}; display:block;">{{ $u->display_name }}</span>
                            @if ($isNew)<span style="font-size:10px; font-weight:600; background:#e9f8f5; color:#2fa899; padding:2px 6px; border-radius:4px; letter-spacing:.5px; text-transform:uppercase; margin-top:2px; display:inline-block;">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.new_badge') }}</span>@endif
                        </td>
                    </tr></table>
                </td>
                <td class="row-border" style="padding:14px 6px; border-bottom:0.5px solid {{ $c['border'] }}; text-align:center; vertical-align:middle;">
                    <span style="font-size:12px; font-weight:600; color:{{ $moveColor }}; white-space:nowrap;">{!! $moveLabel !!}</span>
                </td>
                <td class="row-border" style="padding:14px 0; border-bottom:0.5px solid {{ $c['border'] }}; text-align:right; vertical-align:middle;">
                    <span class="t-main" style="font-size:15px; font-weight:500; color:{{ $c['text'] }}; display:block;">{{ number_format($entry['points']) }}</span>
                    @if ($pPts > 0)<span class="t-muted" style="font-size:12px; color:{{ $c['textMuted'] }}; display:block;">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.points_this_period', ['{points}' => number_format($pPts), '{period}' => $periodWord]) }}</span>@endif
                </td>
            </tr>
            @endforeach
        </table>
    </td></tr>
    @endif

    {{-- Biggest mover --}}
    @if ($lbMover)
    @php $mu = $lbMover['user']; $mPts = $lbMover['periodPoints']; $mMove = $lbMover['rankChange']; @endphp
    <tr><td style="padding-top:20px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
            <tr><td style="background:#e9f8f5; border:0.5px solid #b8eae2; border-radius:10px; padding:18px 20px;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
                    <td width="40" style="vertical-align:middle; padding-right:14px; font-size:28px; line-height:1;">&#128640;</td>
                    <td style="vertical-align:middle;">
                        <div style="font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:1.5px; color:#2fa899; margin-bottom:4px;">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.biggest_mover', ['{period}' => ucfirst($periodWord)]) }}</div>
                        <div style="font-size:16px; font-weight:500; color:#111;">{{ $mu->display_name }}</div>
                        <div style="font-size:13px; color:#777; margin-top:3px;">{{ $translator->trans('ernestdefoe-digest-mail.email.leaderboard.pts_this_period', ['{points}' => number_format($mPts), '{period}' => $periodWord]) }}@if ($mMove > 0) &nbsp;&middot;&nbsp; &#9650; {{ $mMove }} {{ $mMove === 1 ? $translator->trans('ernestdefoe-digest-mail.email.leaderboard.spot_singular') : $translator->trans('ernestdefoe-digest-mail.email.leaderboard.spot_plural') }}@endif</div>
                    </td>
                    @if ($mMove > 0)
                    <td width="52" style="text-align:right; vertical-align:middle;">
                        <div style="font-size:30px; font-weight:700; color:#2e9e5b; line-height:1;">&#9650;{{ $mMove }}</div>
                        <div style="font-size:10px; color:#999; text-transform:uppercase; letter-spacing:.5px;">{{ $mMove === 1 ? $translator->trans('ernestdefoe-digest-mail.email.leaderboard.spot_singular') : $translator->trans('ernestdefoe-digest-mail.email.leaderboard.spot_plural') }}</div>
                    </td>
                    @endif
                </tr></table>
            </td></tr>
        </table>
    </td></tr>
    @endif

</table>
@endif
{{-- /LEADERBOARD --}}
