@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ config('event.tagline') }} Register for the {{ config('event.name') }}.">
    <meta name="theme-color" content="#00338D">

    <title>{{ $title ? $title.' · ' : '' }}{{ config('event.name') }}</title>

    <link rel="icon" type="image/png" href="{{ asset('images/lions-logo.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/lions.css') }}?v={{ filemtime(public_path('css/lions.css')) }}">
</head>
<body>
    <a href="#main" class="skip-link">Skip to main content</a>

    {{ $slot }}

    <script src="{{ asset('js/lions.js') }}?v={{ filemtime(public_path('js/lions.js')) }}" defer></script>
</body>
</html>
