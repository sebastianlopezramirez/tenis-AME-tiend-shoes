{{--
    Login, registro, olvido y restablecer contraseña (T23, RF-11): Bagisto las dibuja sin su cabecera.
    Este gancho (layout.content.before) se dispara en todas las páginas de Bagisto, así que solo pinta
    en las rutas de cuenta. Su logo "Velocity" se oculta con ame-checkout.css.
--}}
@if (request()->routeIs(\Ame\Theme\Listeners\CheckoutBranding::ACCOUNT_ROUTES))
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
        <a class="ame-co-bar__back" href="{{ route('shop.home.index') }}">Volver a la tienda</a>
    </div>
</header>
@endif
