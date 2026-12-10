@props(['awards', 'currentAward', 'allVotes', 'votingOpen'])

<section {{ $attributes->class('awards-list panel') }}>
    <h2 class="section-title">Awards</h2>

    <ul class="awards-list__items">
        @foreach($awards as $award)
            <li class="awards-list__item">
                <a href="{{ route('voting', $award) }}"
                   class="awards-list__link"
                   data-js="award-link"
                   data-award="{{ $award->id }}"
                   @if($currentAward?->id === $award->id) aria-current="page" @endif
                   @if($allVotes[$award->id]) data-voted @endif>
                    <span class="awards-list__name">{{ $award->name }}</span>
                    <span class="awards-list__subtitle">{{ $award->subtitle }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</section>

