{{--
    AMÉ SHOW ROOM — Layout de las páginas propias (inicio, categoría, ficha). Spec 002 · D2, D3, D4.
    Uso: <x-ame::layout title="…" description="…"> contenido </x-ame::layout>
    Sin el bundle de Vue de Bagisto: el HTML llega completo desde el servidor.
--}}
@props([
    'title' => 'AMÉ SHOW ROOM',
    'description' => '',
    'canonical' => null,
    'robots' => null,
])
@php($asset = \Ame\Theme\Support\ThemeAsset::class)
<!DOCTYPE html>
<html lang="es-CO">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if ($description !== '')
    <meta name="description" content="{{ $description }}">
    @endif
    @if ($canonical)
    <link rel="canonical" href="{{ $canonical }}">
    @endif
    @if ($robots)
    <meta name="robots" content="{{ $robots }}">
    @endif
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#000000">
    <link rel="icon" href="{{ $asset::url('images/favicon.ico') }}" sizes="48x48">
    <link rel="apple-touch-icon" href="{{ $asset::url('images/apple-touch-icon.png') }}">
    <link rel="preload" href="{{ $asset::url('fonts/bebas-neue-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <style>@font-face{font-family:'Bebas Neue';font-style:normal;font-weight:400;font-display:swap;src:url({{ $asset::url('fonts/bebas-neue-latin.woff2') }}) format('woff2')}@font-face{font-family:'DM Sans';font-style:normal;font-weight:400 700;font-display:swap;src:url({{ $asset::url('fonts/dm-sans-latin.woff2') }}) format('woff2')}{!! $asset::inline('css/critical.css') !!}</style>
    {{ $head ?? '' }}
    <link rel="stylesheet" href="{{ $asset::url('css/ame.css') }}">
    <script>document.documentElement.classList.add('js')</script>
    <script src="{{ $asset::url('js/ame.js') }}" defer></script>
</head>
<body>
    <a class="ame-skip" href="#contenido">Saltar al contenido</a>
    <p class="ame-ribbon">{{ config('ame-theme.ribbon') }}</p>
    <x-ame::header />
    <main id="contenido">
        {{ $slot }}
    </main>
    <x-ame::footer />
</body>
</html>
