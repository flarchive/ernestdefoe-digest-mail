{{-- ── RESOFIRE GAMEPEDIA (resofire/gamepedia) ─────────────────────────────── --}}
@if ($rgpEnabled && (!empty($rgpMostDiscussed) || !empty($rgpNewGames) || !empty($rgpTopGenres)))
{!! $sectionDivider() !!}
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:36px;">
    <tr><td>{!! $sectionHeader($translator->trans('ernestdefoe-digest-mail.email.sections.gamepedia')) !!}</td></tr>

    {{-- Most discussed --}}
    <tr><td style="padding-bottom:16px;">
        <p style="margin:0; font-size:12px; font-weight:600; letter-spacing:1px; text-transform:uppercase; text-align:center; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.resofire_gamepedia.most_discussed', ['{period}' => ucfirst($periodWord)]) }}</p>
    </td></tr>
    <tr><td>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
        @php $rgpMdCol = 0; @endphp
        @foreach ($rgpMostDiscussed as $entry)
            @if ($rgpMdCol % 3 === 0 && $rgpMdCol > 0) </tr><tr> @endif
            @php
                $game       = $entry['game'];
                $coverUrl   = $rgpCoverUrl($game);
                $gameUrl    = rtrim($forumUrl, '/') . '/gamepedia/' . e($game->slug);
                $gameGenres = $entry['genres'] ?? [];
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
                        @if (!empty($gameGenres))
                        <div style="font-size:10px; color:{{ $c['textMuted'] }}; margin-bottom:4px;">{{ implode(' · ', array_map(fn($g) => e($g->name), array_slice($gameGenres, 0, 2))) }}</div>
                        @endif
                        <div style="font-size:11px; color:{{ $c['textMuted'] }};">{{ $entry['postCount'] }} {{ $entry['postCount'] === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.post') : $translator->trans('ernestdefoe-digest-mail.email.units.posts') }}</div>
                    </td></tr>
                </table>
            </td>
            @php $rgpMdCol++; @endphp
        @endforeach
        </tr></table>
    </td></tr>

    {{-- New games --}}
    @if (!empty($rgpNewGames))
    <tr><td style="padding:{{ !empty($rgpMostDiscussed) ? '28px' : '0px' }} 0 16px;">
        <p style="margin:0; font-size:12px; font-weight:600; letter-spacing:1px; text-transform:uppercase; text-align:center; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.resofire_gamepedia.newly_added') }}</p>
    </td></tr>
    <tr><td>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
        @php $rgpNgCol = 0; @endphp
        @foreach ($rgpNewGames as $game)
            @if ($rgpNgCol % 3 === 0 && $rgpNgCol > 0) </tr><tr> @endif
            @php
                $coverUrl   = $rgpCoverUrl($game);
                $gameUrl    = rtrim($forumUrl, '/') . '/gamepedia/' . e($game->slug);
                $gameGenres = $game->genres ?? [];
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
                        @if (!empty($gameGenres))
                        <div style="font-size:10px; color:{{ $c['textMuted'] }};">{{ implode(' · ', array_map(fn($g) => e($g->name), array_slice($gameGenres, 0, 2))) }}</div>
                        @endif
                    </td></tr>
                </table>
            </td>
            @php $rgpNgCol++; @endphp
        @endforeach
        </tr></table>
    </td></tr>
    @endif

    {{-- Top genres --}}
    @if (!empty($rgpTopGenres))
    <tr><td style="padding:{{ (!empty($rgpMostDiscussed) || !empty($rgpNewGames)) ? '28px' : '0px' }} 0 16px;">
        <p style="margin:0; font-size:12px; font-weight:600; letter-spacing:1px; text-transform:uppercase; text-align:center; color:{{ $c['textMuted'] }};">{{ $translator->trans('ernestdefoe-digest-mail.email.resofire_gamepedia.top_genres', ['{period}' => ucfirst($periodWord)]) }}</p>
    </td></tr>
    <tr><td>
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
        @foreach ($rgpTopGenres as $i => $genreEntry)
            @php
                $genre    = $genreEntry['genre'];
                $genreUrl = rtrim($forumUrl, '/') . '/gamepedia?genre=' . e($genre->slug);
                $bg       = $i % 2 === 0 ? $c['surface'] : $c['surface2'];
            @endphp
            <tr style="background:{{ $bg }};">
                <td style="padding:10px 14px; font-size:14px; font-weight:600; color:{{ $c['text'] }};">
                    <a href="{{ $genreUrl }}" style="color:{{ $c['text'] }}; text-decoration:none;">{{ e($genre->name) }}</a>
                </td>
                <td style="padding:10px 14px; font-size:13px; color:{{ $c['textMuted'] }}; text-align:right; white-space:nowrap;">
                    {{ $genreEntry['gameCount'] }} {{ $genreEntry['gameCount'] === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.game') : $translator->trans('ernestdefoe-digest-mail.email.units.games') }}
                    &nbsp;·&nbsp;
                    {{ $genreEntry['postCount'] }} {{ $genreEntry['postCount'] === 1 ? $translator->trans('ernestdefoe-digest-mail.email.units.post') : $translator->trans('ernestdefoe-digest-mail.email.units.posts') }}
                </td>
            </tr>
        @endforeach
        </table>
    </td></tr>
    @endif

    {{-- CTA --}}
    <tr><td style="padding-top:24px; text-align:center;">
        <a href="{{ $rgpForumUrl }}" style="display:inline-block; padding:11px 28px; background-color:{{ $primaryColor }}; color:#fff; font-size:14px; font-weight:500; text-decoration:none; border-radius:6px;">{{ $translator->trans('ernestdefoe-digest-mail.email.resofire_gamepedia.cta') }}</a>
    </td></tr>

</table>
@endif
{{-- /RESOFIRE GAMEPEDIA --}}
