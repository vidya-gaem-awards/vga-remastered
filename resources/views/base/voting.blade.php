<!DOCTYPE html>
{{--
The voting page's own layout. Unlike base.root and base.special, it loads no Bootstrap, jQuery UI,
core.css or theme.css: everything the page needs comes from the voting Vite bundle.
--}}
<html lang="en" class="env-{{ config('app.env') }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2C3E50">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('fullTitle')</title>

    <script src="https://kit.fontawesome.com/a7a6918ba5.js" crossorigin="anonymous"></script>

    @yield('head')

    {{-- Module scripts are deferred, so the bundle runs after the page and the globals above. --}}
    @vite('resources/assets/voting.ts')

    @stack('css')
</head>

<body class="voting-page">
@yield('body')

@stack('js')
</body>
</html>
