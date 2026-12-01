{{-- ── AWARDS ──────────────────────────────────────────────────────────────── --}}
@if ($awEnabled && !empty($awAwards))
{!! $sectionDivider() !!}
@foreach ($awAwards as $awEntry)
@php
    $aww        = $awEntry['award'];
    $awStatus   = $awEntry['effectiveStatus'];
    $awCats     = $awEntry['categories'];
    $awVotes    = $awEntry['totalVotes'];
    $awTop      = $awEntry['topNominees'];
    $awUrl      = rtrim($forumUrl, '/') . '/awards/' . (int)$aww->id . '-' . e($aww->slug);
    $awName      = e($aww->name);
    $awDesc      = $aww->description ? e($aww->description) : '';
    $awImage     = $aww->image_url ? e($aww->image_url) : null;
    $awShowVotes = (bool) $aww->show_live_votes;

    // Deadline countdown
    $awDeadline     = null;
    $awDaysLeft     = null;
    $awStartsIn     = null;
    if ($aww->ends_at) {
        $awEndsAt   = \Carbon\Carbon::parse($aww->ends_at);
        $awDeadline = $awEndsAt->translatedFormat('F j, Y');
        $awDaysLeft = max(0, (int) \Carbon\Carbon::now()->diffInDays($awEndsAt, false));
    }
    if ($awStatus === 'upcoming' && $aww->starts_at) {
        $awStartsAt = \Carbon\Carbon::parse($aww->starts_at);
        $awStartsIn = max(0, (int) \Carbon\Carbon::now()->diffInDays($awStartsAt, false));
        $awDeadline = $awStartsAt->translatedFormat('F j, Y');
    }
@endphp
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:48px;">
    <tr><td>{!! $sectionHeader($awName) !!}</td></tr>

    {{-- Banner image --}}
    @if ($awImage)
    <tr><td style="padding-bottom:20px;">
        <a href="{{ $awUrl }}" style="display:block; text-decoration:none;">
            <img src="{{ $awImage }}" alt="{{ $awName }}" style="width:100%; max-height:220px; object-fit:cover; display:block; border-radius:10px;" />
        </a>
    </td></tr>
    @endif

    {{-- Description --}}
    @if ($awDesc)
    <tr><td style="padding-bottom:20px; text-align:center;">
        <p style="margin:0; font-size:14px; color:{{ $c['textMuted'] }}; line-height:1.6;">{{ $awDesc }}</p>
    </td></tr>
    @endif

    {{-- Status-specific content --}}

    {{-- UPCOMING: voting not yet open --}}
    @if ($awStatus === 'upcoming')
    <tr><td style="padding-bottom:24px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
            <tr><td style="background-color:{{ $c['surface2'] }}; border:1px solid {{ $c['border'] }}; border-radius:10px; padding:24px; text-align:center;">
                @if ($awStartsIn !== null)
                <div style="font-size:28px; font-weight:800; color:{{ $primaryColor }}; line-height:1;">
                    {{ $awStartsIn }} {{ $awStartsIn === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.day') : $translator->trans('ernestdefoe-digest-mail.email.units.days') }}
                </div>
                <div style="font-size:13px; color:{{ $c['textMuted'] }}; margin-top:6px;">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.until_voting_opens', ['{date}' => $awDeadline]) }}</div>
                @else
                <div style="font-size:16px; font-weight:700; color:{{ $primaryColor }}; line-height:1;">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.coming_soon') }}</div>
                @endif
                @if (!empty($awCats))
                <div style="margin-top:16px; font-size:13px; color:{{ $c['text'] }}; font-weight:600;">
                    {{ count($awCats) }} {{ count($awCats) === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.category') : $translator->trans('ernestdefoe-digest-mail.email.units.categories') }} &mdash;
                    {!! implode(', ', array_map(fn($cat) => e($cat->name), $awCats)) !!}
                </div>
                @endif
            </td></tr>
        </table>
    </td></tr>

    {{-- ACTIVE: voting is open --}}
    @elseif ($awStatus === 'active')

    {{-- Deadline + vote count bar --}}
    <tr><td style="padding-bottom:20px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
            <tr>
                <td style="background-color:{{ $c['surface2'] }}; border:1px solid {{ $c['border'] }}; border-radius:10px; padding:18px 24px;">
                    <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
                        <td style="vertical-align:middle;">
                            <div style="font-size:22px; font-weight:800; color:{{ $primaryColor }}; line-height:1;">
                                @if ($awDaysLeft !== null && $awDaysLeft === 0)
                                    {{ $translator->trans('ernestdefoe-digest-mail.email.awards.closes_today') }}
                                @elseif ($awDaysLeft !== null)
                                    {{ $translator->trans('ernestdefoe-digest-mail.email.awards.days_left', ['{days}' => $awDaysLeft, '{unit}' => ($awDaysLeft === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.day') : $translator->trans('ernestdefoe-digest-mail.email.units.days'))]) }}
                                @endif
                            </div>
                            @if ($awDeadline)
                            <div style="font-size:12px; color:{{ $c['textMuted'] }}; margin-top:4px;">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.voting_closes', ['{date}' => $awDeadline]) }}</div>
                            @endif
                        </td>
                        @if ($awShowVotes && $awVotes > 0)
                        <td style="vertical-align:middle; text-align:right; padding-left:16px;">
                            <div style="font-size:22px; font-weight:800; color:{{ $c['text'] }}; line-height:1;">{{ number_format($awVotes) }}</div>
                            <div style="font-size:12px; color:{{ $c['textMuted'] }}; margin-top:4px;">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.votes_cast') }}</div>
                        </td>
                        @endif
                    </tr></table>
                </td>
            </tr>
        </table>
    </td></tr>

    {{-- Category list with nominee counts --}}
    @if (!empty($awCats))
    <tr><td style="padding-bottom:16px;">
        <p style="margin:0 0 12px; font-size:12px; font-weight:600; letter-spacing:1px; text-transform:uppercase; text-align:center; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.categories') }}</p>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
        @foreach ($awCats as $cat)
        <tr><td style="padding:8px 0; border-bottom:0.5px solid {{ $c['border'] }};">
            <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
                <td style="font-size:14px; font-weight:500; color:{{ $c['text'] }};">{{ e($cat->name) }}</td>
                <td style="text-align:right; font-size:12px; color:{{ $c['textMuted'] }}; white-space:nowrap;">
                    {{ $cat->nominee_count }} {{ $cat->nominee_count === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.nominee') : $translator->trans('ernestdefoe-digest-mail.email.units.nominees') }}
                    @if ($awShowVotes && $cat->vote_count > 0)
                        &nbsp;&middot;&nbsp;{{ number_format($cat->vote_count) }} {{ $cat->vote_count === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.vote') : $translator->trans('ernestdefoe-digest-mail.email.units.votes') }}
                    @endif
                </td>
            </tr></table>
        </td></tr>
        @endforeach
        </table>
    </td></tr>
    @endif

    {{-- Front-runners (show_live_votes only) --}}
    @if ($awShowVotes && !empty($awTop))
    <tr><td style="padding-bottom:20px; padding-top:8px;">
        <p style="margin:0 0 12px; font-size:12px; font-weight:600; letter-spacing:1px; text-transform:uppercase; text-align:center; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.front_runners') }}</p>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
        @php $awTopCol = 0; @endphp
        @foreach ($awTop as $tn)
            @if ($awTopCol % 3 === 0 && $awTopCol > 0) </tr><tr> @endif
            <td width="33%" style="padding:5px; vertical-align:top;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation"
                       style="background-color:{{ $c['surface2'] }}; border:1px solid {{ $c['border'] }}; border-radius:10px; overflow:hidden;">
                    @if ($tn['nomineeImage'])
                    <tr><td style="padding:0;">
                        <img src="{{ e($tn['nomineeImage']) }}" alt="{{ e($tn['nomineeName']) }}"
                             style="width:100%; height:auto; display:block; max-height:140px; object-fit:cover;" />
                    </td></tr>
                    @endif
                    <tr><td style="padding:10px 10px 12px; text-align:center;">
                        <div style="font-size:11px; font-weight:600; letter-spacing:0.8px; text-transform:uppercase; color:{{ $c['textMuted'] }}; margin-bottom:4px;">{{ e($tn['categoryName']) }}</div>
                        <div style="font-size:14px; font-weight:700; color:{{ $c['text'] }}; line-height:1.3;">{{ e($tn['nomineeName']) }}</div>
                    </td></tr>
                </table>
            </td>
            @php $awTopCol++; @endphp
        @endforeach
        @while ($awTopCol % 3 !== 0)
            <td width="33%" style="padding:5px;"></td>
            @php $awTopCol++; @endphp
        @endwhile
        </tr></table>
    </td></tr>
    @endif

    {{-- ENDED: results pending --}}
    @elseif ($awStatus === 'ended')
    <tr><td style="padding-bottom:24px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
            <tr><td style="background-color:{{ $c['surface2'] }}; border:1px solid {{ $c['border'] }}; border-radius:10px; padding:24px; text-align:center;">
                <div style="font-size:16px; font-weight:700; color:{{ $c['text'] }}; margin-bottom:6px;">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.voting_closed') }}</div>
                <div style="font-size:13px; color:{{ $c['textMuted'] }}; line-height:1.6;">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.tallying') }}</div>
            </td></tr>
        </table>
    </td></tr>

    {{-- PUBLISHED: show winners --}}
    @elseif ($awStatus === 'published')
    @if (!empty($awTop))
    <tr><td style="padding-bottom:20px; padding-top:4px;">
        <p style="margin:0 0 12px; font-size:12px; font-weight:600; letter-spacing:1px; text-transform:uppercase; text-align:center; color:{{ $c['textMuted'] }};">&#127942; {{ $translator->trans('ernestdefoe-digest-mail.email.awards.winners_heading') }}</p>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
        @php $awWinCol = 0; @endphp
        @foreach ($awTop as $tn)
            @if ($awWinCol % 3 === 0 && $awWinCol > 0) </tr><tr> @endif
            <td width="33%" style="padding:5px; vertical-align:top;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation"
                       style="background-color:{{ $c['surface2'] }}; border:1px solid {{ $c['border'] }}; border-radius:10px; overflow:hidden;">
                    @if ($tn['nomineeImage'])
                    <tr><td style="padding:0;">
                        <img src="{{ e($tn['nomineeImage']) }}" alt="{{ e($tn['nomineeName']) }}"
                             style="width:100%; height:auto; display:block; max-height:140px; object-fit:cover;" />
                    </td></tr>
                    @endif
                    <tr><td style="padding:10px 10px 12px; text-align:center;">
                        <div style="font-size:11px; font-weight:600; letter-spacing:0.8px; text-transform:uppercase; color:{{ $c['textMuted'] }}; margin-bottom:4px;">{{ e($tn['categoryName']) }}</div>
                        <div style="font-size:14px; font-weight:700; color:{{ $c['text'] }}; line-height:1.3;">&#127942; {{ e($tn['nomineeName']) }}</div>
                    </td></tr>
                </table>
            </td>
            @php $awWinCol++; @endphp
        @endforeach
        @while ($awWinCol % 3 !== 0)
            <td width="33%" style="padding:5px;"></td>
            @php $awWinCol++; @endphp
        @endwhile
        </tr></table>
    </td></tr>
    @endif
    @endif

    {{-- CTA button --}}
    <tr><td style="padding-top:20px; text-align:center;">
        @if ($awStatus === 'active')
            <a href="{{ $awUrl }}" style="display:inline-block; padding:13px 32px; background-color:{{ $primaryColor }}; color:#fff; font-size:15px; font-weight:600; text-decoration:none; border-radius:8px; letter-spacing:.3px;">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.cta_vote') }} &rarr;</a>
        @elseif ($awStatus === 'upcoming')
            <a href="{{ $awUrl }}" style="display:inline-block; padding:13px 32px; background-color:{{ $primaryColor }}; color:#fff; font-size:15px; font-weight:600; text-decoration:none; border-radius:8px; letter-spacing:.3px;">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.cta_nominees') }} &rarr;</a>
        @elseif ($awStatus === 'ended')
            <a href="{{ $awUrl }}" style="display:inline-block; padding:13px 32px; background-color:{{ $primaryColor }}; color:#fff; font-size:15px; font-weight:600; text-decoration:none; border-radius:8px; letter-spacing:.3px;">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.cta_view') }} &rarr;</a>
        @elseif ($awStatus === 'published')
            <a href="{{ $awUrl }}" style="display:inline-block; padding:13px 32px; background-color:{{ $primaryColor }}; color:#fff; font-size:15px; font-weight:600; text-decoration:none; border-radius:8px; letter-spacing:.3px;">{{ $translator->trans('ernestdefoe-digest-mail.email.awards.cta_results') }} &rarr;</a>
        @endif
    </td></tr>

</table>
@endforeach
@endif
{{-- /AWARDS --}}
