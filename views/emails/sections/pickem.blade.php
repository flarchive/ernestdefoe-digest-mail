{{-- ── PICK'EM ────────────────────────────────────────────────────────────── --}}
@if ($pkEnabled && (!empty($pkUpcoming) || !empty($pkResults) || !empty($pkLeaderboard)))
{!! $sectionDivider() !!}
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td>{!! $sectionHeader($translator->trans('ernestdefoe-digest-mail.email.sections.pickem')) !!}</td></tr>

    {{-- Upcoming matches --}}
    @if (!empty($pkUpcoming))
    <tr><td style="padding-bottom:12px;">
        <p style="margin:0 0 6px; font-size:13px; font-weight:600; letter-spacing:1px; text-transform:uppercase; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.upcoming_heading') }}</p>
        <p class="t-muted" style="margin:0; font-size:14px; color:{{ $c['textMuted'] }}; line-height:1.6;">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.upcoming_note') }}</p>
    </td></tr>
    @foreach ($pkUpcoming as $ev)
    <tr>
        <td class="row-border" style="padding:20px 0; border-bottom:0.5px solid {{ $c['border'] }};">
            <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
                <td style="vertical-align:middle; text-align:left; width:38%;">{!! $renderTeam($ev['homeTeam'], 'left') !!}</td>
                <td style="vertical-align:middle; text-align:center; width:24%;">
                    <span class="vs-bg" style="font-size:12px; font-weight:600; color:{{ $c['textMuted'] }}; background-color:{{ $c['surface2'] }}; border:0.5px solid {{ $c['border'] }}; border-radius:6px; padding:5px 14px;">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.vs') }}</span>
                </td>
                <td style="vertical-align:middle; text-align:right; width:38%;">{!! $renderTeam($ev['awayTeam'], 'right') !!}</td>
            </tr></table>
            <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-top:10px;"><tr>
                <td class="t-muted" style="font-size:13px; color:{{ $c['textMuted'] }};">&#128197; {{ $translator->trans('ernestdefoe-digest-mail.email.pickem.match_time', ['{time}' => $ev['matchDate']->translatedFormat('D, M j g:i A')]) }}</td>
                <td class="t-muted" style="font-size:13px; color:{{ $c['textMuted'] }}; text-align:right;">&#9200; {{ $translator->trans('ernestdefoe-digest-mail.email.pickem.picks_close', ['{when}' => $ev['cutoff']->diffForHumans()]) }}</td>
            </tr></table>
        </td>
    </tr>
    @endforeach
    <tr><td style="padding-top:22px; text-align:center;">
        <a href="{{ $pkForumUrl }}" style="display:inline-block; padding:11px 28px; background-color:{{ $primaryColor }}; color:#fff; font-size:14px; font-weight:500; text-decoration:none; border-radius:6px;">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.cta') }}</a>
    </td></tr>
    @endif

    {{-- Recent results --}}
    @if (!empty($pkResults))
    <tr><td style="padding:{{ !empty($pkUpcoming) ? '32px' : '0px' }} 0 12px;">
        <p style="margin:0; font-size:13px; font-weight:600; letter-spacing:1px; text-transform:uppercase; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.results_heading') }}</p>
    </td></tr>
    @foreach ($pkResults as $res)
    @php
        $homeWon = $res['result'] === 'home';
        $awayWon = $res['result'] === 'away';
        $isDraw  = $res['result'] === 'draw';
    @endphp
    <tr>
        <td class="row-border" style="padding:20px 0; border-bottom:0.5px solid {{ $c['border'] }};">
            <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
                <td style="vertical-align:middle; text-align:left; width:35%;">
                    {!! $renderTeam($res['homeTeam'], 'left') !!}
                    @if ($homeWon)<div style="font-size:13px; margin-top:5px;">&#127942; {{ $translator->trans('ernestdefoe-digest-mail.email.pickem.winner') }}</div>@endif
                </td>
                <td style="vertical-align:middle; text-align:center; width:30%;">
                    <span class="score-bg" style="font-size:20px; font-weight:600; color:{{ $c['text'] }}; background-color:{{ $c['surface2'] }}; border:0.5px solid {{ $c['border'] }}; border-radius:8px; padding:6px 14px; white-space:nowrap; display:inline-block;">{{ $res['homeScore'] }} – {{ $res['awayScore'] }}</span>
                    @if ($isDraw)<div class="t-muted" style="font-size:11px; font-weight:600; color:{{ $c['textMuted'] }}; text-transform:uppercase; letter-spacing:1px; margin-top:6px;">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.draw') }}</div>@endif
                </td>
                <td style="vertical-align:middle; text-align:right; width:35%;">
                    {!! $renderTeam($res['awayTeam'], 'right') !!}
                    @if ($awayWon)<div style="font-size:13px; margin-top:5px; text-align:right;">&#127942; {{ $translator->trans('ernestdefoe-digest-mail.email.pickem.winner') }}</div>@endif
                </td>
            </tr></table>
            <p class="t-muted" style="margin:8px 0 0; font-size:13px; color:{{ $c['textMuted'] }};">{{ $res['matchDate']->translatedFormat('D, M j') }}</p>
        </td>
    </tr>
    @endforeach
    @endif

    {{-- Pick'em leaderboard --}}
    @if (!empty($pkLeaderboard))
    <tr><td style="padding:{{ (!empty($pkUpcoming) || !empty($pkResults)) ? '32px' : '0px' }} 0 12px;">
        <p style="margin:0; font-size:13px; font-weight:600; letter-spacing:1px; text-transform:uppercase; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.leaderboard_heading') }}</p>
    </td></tr>
    <tr><td>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
            <tr>
                <td width="36" style="padding:0 0 10px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.col_rank') }}</td>
                <td style="padding:0 0 10px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.col_player') }}</td>
                <td width="48" style="padding:0 0 10px; text-align:right; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.col_pts') }}</td>
                <td width="72" style="padding:0 0 10px; text-align:right; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.col_accuracy') }}</td>
            </tr>
            @foreach ($pkLeaderboard as $entry)
            @php $pkMedals = [1=>'🥇',2=>'🥈',3=>'🥉']; $rankEmoji = $pkMedals[$entry['rank']] ?? $entry['rank'] . '.'; @endphp
            <tr>
                <td class="row-border" style="padding:14px 0; border-bottom:0.5px solid {{ $c['border'] }}; vertical-align:middle; font-size:18px;">{{ $rankEmoji }}</td>
                <td class="row-border" style="padding:14px 8px 14px 0; border-bottom:0.5px solid {{ $c['border'] }}; vertical-align:middle;">
                    <table cellpadding="0" cellspacing="0" role="presentation"><tr>
                        <td style="vertical-align:middle; padding-right:12px;">{!! $renderAvatar($entry['user'], 36, 14) !!}</td>
                        <td style="vertical-align:middle;">
                            <span class="t-main" style="font-size:15px; font-weight:500; color:{{ $c['text'] }}; display:block;">{{ $entry['user']->display_name }}</span>
                            <span class="t-muted" style="font-size:12px; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.pickem.correct', ['{correct}' => $entry['correctPicks'], '{total}' => $entry['totalPicks']]) }}</span>
                        </td>
                    </tr></table>
                </td>
                <td class="row-border" style="padding:14px 8px 14px 0; border-bottom:0.5px solid {{ $c['border'] }}; vertical-align:middle; text-align:right;">
                    <span style="font-size:16px; font-weight:600; color:{{ $primaryColor }};">{{ $entry['totalPoints'] }}</span>
                </td>
                <td class="row-border" style="padding:14px 0; border-bottom:0.5px solid {{ $c['border'] }}; vertical-align:middle; text-align:right;">
                    <span class="t-muted" style="font-size:13px; color:{{ $c['textMuted'] }};">{{ $entry['accuracy'] }}%</span>
                </td>
            </tr>
            @endforeach
        </table>
    </td></tr>
    @endif

</table>
@endif
{{-- /PICK'EM --}}
