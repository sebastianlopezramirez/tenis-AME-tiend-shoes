{{-- AMÉ en el <head> de Bagisto, solo en carrito, checkout, confirmación y páginas de cuenta (RF-10, RF-11, D2): fuentes AMÉ + ame-checkout.css. --}}
@if (request()->routeIs(\Ame\Theme\Listeners\CheckoutBranding::brandedRoutes()))
@php($asset = \Ame\Theme\Support\ThemeAsset::class)
{{-- Declared after Bagisto's favicon: browsers use the last matching icon. --}}
<link rel="icon" href="{{ $asset::url('images/favicon.ico') }}" sizes="48x48">
<link rel="apple-touch-icon" href="{{ $asset::url('images/apple-touch-icon.png') }}">
<meta name="theme-color" content="#000000">
<link rel="preload" href="{{ $asset::url('fonts/dm-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
<style>@font-face{font-family:'Bebas Neue';font-style:normal;font-weight:400;font-display:swap;src:url({{ $asset::url('fonts/bebas-neue-latin.woff2') }}) format('woff2')}@font-face{font-family:'DM Sans';font-style:normal;font-weight:400 700;font-display:swap;src:url({{ $asset::url('fonts/dm-sans-latin.woff2') }}) format('woff2')}{!! $asset::inline('css/critical.css') !!}</style>
<link rel="stylesheet" href="{{ $asset::url('css/ame-checkout.css') }}">
@endif
