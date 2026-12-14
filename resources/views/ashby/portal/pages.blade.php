@php
    $P = $words['common']['portal'];
    $M = $P['sitemap'];
    $groups = [
        ['title' => $M['start'][0], 'about' => $M['start'][1], 'links' => [
            ['label' => $P['about'], 'about' => $M['about'], 'href' => '/help/about'],
            ['label' => $P['guide'], 'about' => $M['guide'], 'href' => '/help'],
            ['label' => $P['pages'], 'about' => $M['pages'], 'href' => '/help/pages'],
        ]],
    ];
    if ($hasTeam) {
        $groups[] = ['title' => $M['team'][0], 'about' => $M['team'][1], 'links' => array_values(array_filter([
            ['label' => $P['home'], 'about' => $M['home'], 'href' => '/home'],
            ['label' => $P['year'], 'about' => $M['year'], 'href' => '/play'],
            ['label' => $P['results'], 'about' => $M['results'], 'href' => '/results'],
            ['label' => $P['readings'], 'about' => $M['readings'], 'href' => '/play/readings'],
            $replayOpen ? ['label' => $P['replay'], 'about' => $M['replay'], 'href' => '/play/replay'] : null,
        ]))];
    }
@endphp
<x-site :title="$P['pages']" :sub="$P['pages']" here="pages">
    @include('ashby.pages-body', ['title' => $P['pages'], 'lead' => $P['pages_lead'], 'groups' => $groups])
</x-site>
