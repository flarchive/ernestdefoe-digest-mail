{{-- ── BADGES ────────────────────────────────────────────────────────────── --}}
@if ($bdgEnabled && !empty($bdgEarners))
{!! $sectionDivider() !!}
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td>{!! $sectionHeader($translator->trans('ernestdefoe-digest-mail.email.sections.badges')) !!}</td></tr>

    <tr><td style="padding-bottom:16px;">
        <p class="t-muted" style="margin:0; font-size:14px; color:{{ $c['textMuted'] }}; line-height:1.6;">{{ $translator->trans('ernestdefoe-digest-mail.email.badges.intro', ['{period}' => $periodWord]) }}</p>
    </td></tr>

    @foreach ($bdgEarners as $earner)
    @php
        $eu  = $earner['user'];
        $eb  = $earner['badge'];
        $eat = $earner['earnedAt'];
        $badgeIcon = $badgeCircle($eb, 44);
    @endphp
    <tr>
        <td class="row-border" style="padding:16px 0; border-bottom:0.5px solid {{ $c['border'] }};">
            <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
                <td width="60" style="vertical-align:middle; padding-right:16px;">{!! $badgeIcon !!}</td>
                <td style="vertical-align:middle;">
                    <span class="t-main" style="font-size:15px; font-weight:500; color:{{ $c['text'] }}; display:block; margin-bottom:3px;">{{ $eb->name }}</span>
                    @if ($eb->description)
                    <span class="t-muted" style="font-size:13px; color:{{ $c['textMuted'] }};">{!! \Illuminate\Support\Str::limit($eb->description, 80) !!}</span>
                    @endif
                </td>
                <td style="vertical-align:middle; text-align:right; padding-left:16px; white-space:nowrap;">
                    <table cellpadding="0" cellspacing="0" role="presentation" style="margin-left:auto;"><tr>
                        <td style="vertical-align:middle; text-align:right; padding-right:10px;">
                            <span class="t-main" style="font-size:14px; font-weight:500; color:{{ $c['text'] }}; display:block;">{{ $eu->display_name }}</span>
                            <span class="t-muted" style="font-size:12px; color:{{ $c['textMuted'] }};">{{ $eat->diffForHumans() }}</span>
                        </td>
                        <td style="vertical-align:middle;">{!! $renderAvatar($eu, 36, 14) !!}</td>
                    </tr></table>
                </td>
            </tr></table>
        </td>
    </tr>
    @endforeach

    @if ($bdgMostEarned || $bdgRarest)
    <tr><td style="padding-top:20px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>

            @if ($bdgMostEarned)
            @php $mb = $bdgMostEarned['badge']; $mc = $bdgMostEarned['count']; @endphp
            <td style="width:{{ $bdgRarest ? '48%' : '100%' }}; vertical-align:top; @if ($bdgRarest) padding-right:8px; @endif">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                    <tr><td class="surface2 card-tint" style="background-color:{{ $c['surface2'] }}; border:0.5px solid {{ $c['border'] }}; border-radius:10px; padding:18px 20px;">
                        <p style="margin:0 0 12px; font-size:10px; font-weight:600; letter-spacing:1.5px; text-transform:uppercase; color:{{ $primaryColor }};">&#128293; {{ $translator->trans('ernestdefoe-digest-mail.email.badges.most_earned', ['{period}' => ucfirst($periodWord)]) }}</p>
                        <table cellpadding="0" cellspacing="0" role="presentation"><tr>
                            <td style="vertical-align:middle; padding-right:12px;">
                                {!! $badgeCircle($mb, 40) !!}
                            </td>
                            <td style="vertical-align:middle;">
                                <div class="t-main" style="font-size:15px; font-weight:500; color:{{ $c['text'] }}; margin-bottom:3px;">{{ $mb->name }}</div>
                                <div class="t-muted" style="font-size:13px; color:{{ $c['textMuted'] }};">{{ $mc === 1 ? $translator->trans('ernestdefoe-digest-mail.email.badges.earned_count_singular', ['{count}' => $mc, '{period}' => $periodWord]) : $translator->trans('ernestdefoe-digest-mail.email.badges.earned_count_plural', ['{count}' => $mc, '{period}' => $periodWord]) }}</div>
                            </td>
                        </tr></table>
                    </td></tr>
                </table>
            </td>
            @endif

            @if ($bdgRarest)
            @php $rb = $bdgRarest['badge']; $rc = $bdgRarest['earnedCount']; @endphp
            <td style="width:{{ $bdgMostEarned ? '48%' : '100%' }}; vertical-align:top; @if ($bdgMostEarned) padding-left:8px; @endif">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                    <tr><td class="surface2 card-tint" style="background-color:{{ $c['surface2'] }}; border:0.5px solid {{ $c['border'] }}; border-radius:10px; padding:18px 20px;">
                        <p style="margin:0 0 12px; font-size:10px; font-weight:600; letter-spacing:1.5px; text-transform:uppercase; color:{{ $primaryColor }};">&#128142; {{ $translator->trans('ernestdefoe-digest-mail.email.badges.rarest') }}</p>
                        <table cellpadding="0" cellspacing="0" role="presentation"><tr>
                            <td style="vertical-align:middle; padding-right:12px;">
                                {!! $badgeCircle($rb, 40) !!}
                            </td>
                            <td style="vertical-align:middle;">
                                <div class="t-main" style="font-size:15px; font-weight:500; color:{{ $c['text'] }}; margin-bottom:3px;">{{ $rb->name }}</div>
                                <div class="t-muted" style="font-size:13px; color:{{ $c['textMuted'] }};">{{ $rc === 1 ? $translator->trans('ernestdefoe-digest-mail.email.badges.rarest_count_singular', ['{count}' => $rc]) : $translator->trans('ernestdefoe-digest-mail.email.badges.rarest_count_plural', ['{count}' => $rc]) }}</div>
                            </td>
                        </tr></table>
                    </td></tr>
                </table>
            </td>
            @endif

        </tr></table>
    </td></tr>
    @endif

</table>
@endif
{{-- /BADGES --}}
