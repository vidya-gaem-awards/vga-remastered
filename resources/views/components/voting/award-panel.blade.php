@props(['award', 'prevAward', 'nextAward', 'votingOpen'])

{{-- The award's title sits above its panel, with the previous/next arrows at the edges of the page column.
     The arrows are buttons; voting.ts goes to their data-href (after the unsent-votes warning, if needed). --}}
<header class="award-header">
    <button type="button" class="award-header__arrow award-header__arrow--prev" data-js="award-nav" data-href="{{ route('voting', $prevAward) }}" aria-label="Previous award: {{ $prevAward->name }}" title="{{ $prevAward->name }}">
        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
    </button>
    <div class="award-header__titles">
        <h1 class="award-header__name">{{ $award->name }}</h1>
        <p class="award-header__subtitle">{{ $award->subtitle }}</p>
    </div>
    <button type="button" class="award-header__arrow award-header__arrow--next" data-js="award-nav" data-href="{{ route('voting', $nextAward) }}" aria-label="Next award: {{ $nextAward->name }}" title="{{ $nextAward->name }}">
        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
    </button>
</header>

<section class="award-panel panel">
    @if($votingOpen)
        <p class="award-panel__mobile-hint">
            Tap on any nominee to make them your <span data-js="next-preference">1st</span> preference.
        </p>
    @endif
    <div class="nominee-grid nominee-grid--pool" data-js="pool">
        @foreach($award->nominees->shuffle() as $nominee)
            <x-voting.nominee-card :nominee="$nominee" :order="$loop->index" :voting-open="$votingOpen" />
        @endforeach
    </div>
</section>
