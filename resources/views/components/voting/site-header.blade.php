@props(['text', 'logoPath'])

<header class="site-header">
    <a class="site-header__logo" href="{{ route('index') }}">
        <img class="site-header__logo-image" src="{{ asset($logoPath) }}" alt="">
        <span class="site-header__title">{{ year() }} Vidya Gaem Awards</span>
    </a>
    <p class="site-header__text">{{ $text }}</p>
</header>
