{{-- ── FAVORITE DISCUSSIONS ────────────────────────────────────────────────── --}}
@if (!empty($favEntries))
{!! $sectionDivider() !!}
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td>{!! $sectionHeader($translator->trans('ernestdefoe-digest-mail.email.sections.favorites')) !!}</td></tr>
    <tr><td>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
        @php $favCol = 0; @endphp
        @foreach ($favEntries as $fav)
            @if ($favCol % 3 === 0 && $favCol > 0) </tr><tr> @endif
            @php
                $favDisc = $fav['discussion'];
                $favUser = $favDisc->user;
                $favUrl  = rtrim($forumUrl, '/') . '/d/' . e($favDisc->slug);
                $favMode = $fav['mode'];
                $favName = $favUser ? e($favUser->username) : $translator->trans('ernestdefoe-digest-mail.email.favorites.unknown_author');
            @endphp
            <td width="33%" style="padding:5px; vertical-align:top;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation"
                       style="background-color:{{ $c['surface2'] }}; border:1px solid {{ $c['border'] }}; border-radius:10px; overflow:hidden; height:100%;">
                    {{-- Title --}}
                    <tr><td style="padding:14px 14px 10px;">
                        <a href="{{ $favUrl }}"
                           style="font-size:14px; font-weight:700; color:{{ $c['text'] }}; text-decoration:none; line-height:1.4; display:block;">{{ e($favDisc->title) }}</a>
                    </td></tr>
                    {{-- Author --}}
                    <tr><td style="padding:0 14px 10px;">
                        <table cellpadding="0" cellspacing="0" role="presentation">
                            <tr>
                                <td style="vertical-align:middle; padding-right:7px;">
                                    @if ($favUser) {!! $renderAvatar($favUser, 22, 10) !!} @endif
                                </td>
                                <td style="vertical-align:middle;">
                                    <span style="font-size:12px; color:{{ $c['textMuted'] }};">{{ $favName }}</span>
                                </td>
                            </tr>
                        </table>
                    </td></tr>
                    {{-- Engagement --}}
                    <tr><td style="padding:0 14px 14px;">
                        @if ($favMode === 'reactions' && !empty($fav['reactions']))
                            <span style="font-size:13px; color:{{ $c['textMuted'] }}; line-height:1.6;">
                                @foreach ($fav['reactions'] as $ri => $rxn)
                                    {{ $rxn['emoji'] }}&thinsp;{{ $rxn['count'] }}@if ($ri !== array_key_last($fav['reactions'])) &middot; @endif
                                @endforeach
                            </span>
                        @else
                            <span style="font-size:13px; color:{{ $c['textMuted'] }};">👍&thinsp;{{ $fav['likeCount'] }}</span>
                        @endif
                    </td></tr>
                </table>
            </td>
            @php $favCol++; @endphp
        @endforeach
        {{-- Pad to complete the last row if needed --}}
        @while ($favCol % 3 !== 0)
            <td width="33%" style="padding:5px;"></td>
            @php $favCol++; @endphp
        @endwhile
        </tr></table>
    </td></tr>
</table>
@endif
{{-- /FAVORITE DISCUSSIONS --}}
