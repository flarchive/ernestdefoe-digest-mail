{{-- ── GAMEPEDIA (huseyinfiliz/gamepedia) ────────────────────────────────── --}}
@if ($gpEnabled && (!empty($gpMostDiscussed) || !empty($gpNewGames)))
{!! $sectionDivider() !!}
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td>{!! $sectionHeader($translator->trans('ernestdefoe-digest-mail.email.sections.gamepedia')) !!}</td></tr>

    {{-- Most discussed --}}
    <tr><td style="padding-bottom:16px;">
        <p style="margin:0; font-size:12px; font-weight:600; letter-spacing:1px; text-transform:uppercase; text-align:center; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.gamepedia.most_discussed', ['{period}' => ucfirst($periodWord)]) }}</p>
    </td></tr>
    <tr><td>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
        @php $gpMdCol = 0; @endphp
        @foreach ($gpMostDiscussed as $entry)
            @if ($gpMdCol % 3 === 0 && $gpMdCol > 0) </tr><tr> @endif
            @php
                $game     = $entry['game'];
                $coverUrl = $gpCoverUrl($game->cover_image_id ?? null);
                $gameUrl  = rtrim($forumUrl, '/') . '/gamepedia/' . e($game->slug);
            @endphp
            <td width="33%" style="padding:5px; vertical-align:top;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:{{ $c['surface2'] }}; border:1px solid {{ $c['border'] }}; border-radius:10px; overflow:hidden;">
                    <tr><td style="padding:0;">
                        <a href="{{ $gameUrl }}" style="display:block; text-decoration:none;">
                            @if ($coverUrl)
                                <img src="{{ $coverUrl }}" alt="{{ e($game->name) }}" style="width:100%; height:auto; display:block;" />
                            @else
                                <div style="width:100%; padding-top:140%; background-color:{{ $c['surface2'] }};"></div>
                            @endif
                        </a>
                    </td></tr>
                    <tr><td style="padding:10px 10px 12px; text-align:center;">
                        <div style="font-size:15px; font-weight:700; color:{{ $c['text'] }}; line-height:1.35; margin-bottom:3px;">{{ $game->name }}</div>
                        <div style="font-size:11px; color:{{ $c['textMuted'] }};">{{ $entry['postCount'] }} {{ $entry['postCount'] === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.post') : $translator->trans('ernestdefoe-digest-mail.email.units.posts') }}</div>
                    </td></tr>
                </table>
            </td>
            @php $gpMdCol++; @endphp
        @endforeach
        </tr></table>
    </td></tr>

    {{-- New games --}}
    @if (!empty($gpNewGames))
    <tr><td style="padding:{{ !empty($gpMostDiscussed) ? '28px' : '0px' }} 0 16px;">
        <p style="margin:0; font-size:12px; font-weight:600; letter-spacing:1px; text-transform:uppercase; text-align:center; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.gamepedia.newly_added') }}</p>
    </td></tr>
    <tr><td>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
        @php $gpNgCol = 0; @endphp
        @foreach ($gpNewGames as $game)
            @if ($gpNgCol % 3 === 0 && $gpNgCol > 0) </tr><tr> @endif
            @php
                $coverUrl = $gpCoverUrl($game->cover_image_id ?? null);
                $gameUrl  = rtrim($forumUrl, '/') . '/gamepedia/' . e($game->slug);
            @endphp
            <td width="33%" style="padding:5px; vertical-align:top;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:{{ $c['surface2'] }}; border:1px solid {{ $c['border'] }}; border-radius:10px; overflow:hidden;">
                    <tr><td style="padding:0;">
                        <a href="{{ $gameUrl }}" style="display:block; text-decoration:none;">
                            @if ($coverUrl)
                                <img src="{{ $coverUrl }}" alt="{{ e($game->name) }}" style="width:100%; height:auto; display:block;" />
                            @else
                                <div style="width:100%; padding-top:140%; background-color:{{ $c['surface2'] }};"></div>
                            @endif
                        </a>
                    </td></tr>
                    <tr><td style="padding:10px 10px 12px; text-align:center;">
                        <div style="font-size:15px; font-weight:700; color:{{ $c['text'] }}; line-height:1.35;">{{ $game->name }}</div>
                    </td></tr>
                </table>
            </td>
            @php $gpNgCol++; @endphp
        @endforeach
        </tr></table>
    </td></tr>
    @endif

    {{-- CTA --}}
    <tr><td style="padding-top:24px; text-align:center;">
        <a href="{{ $gpForumUrl }}" style="display:inline-block; padding:11px 28px; background-color:{{ $primaryColor }}; color:#fff; font-size:14px; font-weight:500; text-decoration:none; border-radius:6px;">{{ $translator->trans('ernestdefoe-digest-mail.email.gamepedia.cta') }}</a>
    </td></tr>

</table>
@endif
{{-- /GAMEPEDIA --}}
