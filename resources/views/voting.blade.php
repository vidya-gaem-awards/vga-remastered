@extends('base.voting')

@section('fullTitle', '/v/GAs – Voting')

{{-- Reward CSS sits at the end of <body>, after the page stylesheet (which is in <head>, also when Vite injects it in dev), so it wins any specificity tie. --}}
@pushonce('js')
    <style>
        {{-- TODO: This is how we've always done it, but we should be loading from a separate CSS file. --}}
        {!! $rewardCSS !!}
    </style>

    @if($lootboxTest)
        <style data-js="lootbox-editor-style">
            {!! $lootboxTest->css_contents !!}
        </style>
    @endif
@endpushonce

@section('head')
    @if($award)
        <script type="text/javascript">
            var votingEnabled = {{ $votingOpen ? 'true' : 'false' }};
            var lastVotes = {{ Js::from($votes) }};
            var postURL = "{{ route('voting.post', $award) }}";
        </script>
    @endif

    <script type="text/javascript">
        const lootboxTest = {{ $lootboxTest->id ?? 'null' }};
        @if($lootboxTest)
        const lootboxItemUpdateUrl = "{{ route('lootbox.items.css') }}";
        @endif
        const lootboxSettings = {{ Js::from($lootboxSettings) }};
        const lootboxTiers = {{ Js::from($lootboxTiers) }};
        const rewards = {{ Js::from($items) }};
        @if($award)
        var currentAward = "{{ $award->id }}";
        @else
        var currentAward;
        @endif
    </script>
@endsection

@section('body')
    <x-voting.site-header :text="$voteText" :logo-path="'generic-theme/vga-logo-placeholder.webp'" />

    {{-- Empty anchor elements that reward CSS can position buddies against. --}}
    <div class="buddy-helpers" aria-hidden="true">
        @for($i = 1; $i <= 6; $i++)
            <div class="buddy-helper buddy-helper--{{ $i }}"></div>
        @endfor
    </div>

    @if($award)
        <img class="reward-buddie" data-js="reward-buddie" alt="" hidden>
    @endif

    {{-- One .page-section per major piece of the page: the panels carry the class themselves, except the award, whose title sits outside its panel. --}}
    <div class="voting-layout">
        @if($award)
            <div class="page-section page-section--award">
                <x-voting.award-panel
                    :award="$award"
                    :prev-award="$prevAward"
                    :next-award="$nextAward"
                    :voting-open="$votingOpen"
                />
            </div>

            @if($votingOpen)
                <x-voting.ballot class="page-section page-section--ballot" />
            @endif
        @else
            <x-voting.start-message
                class="page-section page-section--start"
                :voting-not-yet-open="$votingNotYetOpen"
                :voting-open="$votingOpen"
                :voting-closed="$votingClosed"
                :first-award="$awards->first()" />
        @endif

        <x-voting.awards-list class="page-section page-section--awards" :awards="$awards" :current-award="$award" :all-votes="$allVotes" :voting-open="$votingOpen" />

        @if($award)
            <x-voting.inventory class="page-section page-section--inventory" />

            {{-- Hidden until the Konami code (voting.ts) --}}
            <x-voting.cheat-code class="page-section page-section--cheat-code" data-js="cheat-code-section" hidden />
        @endif
    </div>

    @if($award)
        <x-voting.loot-modal />
    @endif

    @if($lootboxTest)
        <x-voting.lootbox-editor :item="$lootboxTest" />
    @endif

    @if($votingOpen)
        <x-voting.leave-modal />
    @endif

    @env('local')
        @if($award)
            <x-voting.test-panel :voting-open="$votingOpen" />
        @endif
    @endenv
@endsection
