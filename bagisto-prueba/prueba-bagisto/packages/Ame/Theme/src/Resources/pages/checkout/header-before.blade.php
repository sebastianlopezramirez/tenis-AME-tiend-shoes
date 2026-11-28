{{--
    Antes de la cabecera de Bagisto en carrito y checkout (RF-10, RF-11): cinta + franja negra AMÉ.
    Abre .ame-co-base, que header-after cierra: la cabecera de Bagisto queda dentro (su "Iniciar sesión"
    se conserva; su logo se oculta con ame-checkout.css).
--}}
@php($asset = \Ame\Theme\Support\ThemeAsset::class)
<p class="ame-ribbon">{{ config('ame-theme.ribbon') }}</p>
<header class="ame-header ame-band ame-co-bar">
    <div class="ame-wrap ame-header__inner">
        <a class="ame-header__logo" href="{{ route('shop.home.index') }}">
            <picture>
                <source type="image/webp" srcset="{{ $asset::url('images/logo-ame-92.webp') }}">
                <img src="{{ $asset::url('images/logo-ame-92.png') }}" alt="AMÉ SHOW ROOM Sneakers" width="149" height="92" decoding="async">
            </picture>
        </a>
        <p class="ame-co-bar__secure">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
            Compra segura
        </p>
    </div>
</header>
<div class="ame-co-base">
