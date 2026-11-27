{{-- AMÉ SHOW ROOM — Encabezado: franja negra con logo, Hombre · Mujer, buscador, cuenta y carrito (RF-02, D5). --}}
@php
    $asset = \Ame\Theme\Support\ThemeAsset::class;
    $nav = app(\Ame\Theme\View\Navigation::class);
    $quantity = $nav->cartQuantity();
@endphp
<header class="ame-header ame-band">
    <div class="ame-wrap ame-header__inner">
        <button class="ame-header__burger" type="button" aria-controls="ame-menu" aria-expanded="false" aria-label="Abrir menú" data-ame-menu-toggle>
            <span></span><span></span><span></span>
        </button>

        <a class="ame-header__logo" href="{{ route('shop.home.index') }}">
            <picture>
                <source type="image/webp" srcset="{{ $asset::url('images/logo-ame-92.webp') }}">
                <img src="{{ $asset::url('images/logo-ame-92.png') }}" alt="AMÉ SHOW ROOM Sneakers" width="149" height="92" decoding="async">
            </picture>
        </a>

        <nav id="ame-menu" class="ame-header__nav" aria-label="Categorías">
            <ul class="ame-header__links">
                @foreach ($nav->categories() as $category)
                <li><a href="{{ $category['url'] }}">{{ $category['name'] }}</a></li>
                @endforeach
            </ul>

            <form class="ame-header__search" role="search" action="{{ route('shop.search.index') }}" method="get">
                <label class="sr-only" for="ame-q">Buscar tenis</label>
                <input id="ame-q" class="ame-header__q" type="search" name="query" placeholder="Buscar tenis" value="{{ request('query') }}" autocomplete="off" enterkeyhint="search">
                <button class="ame-header__icon" type="submit" aria-label="Buscar">
                    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="m20 20-4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                </button>
            </form>
        </nav>

        <div class="ame-header__actions">
            <a class="ame-header__icon" href="{{ route('shop.customers.account.index') }}" aria-label="Mi cuenta">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </a>
            <a class="ame-header__icon ame-header__cart" href="{{ route('shop.checkout.cart.index') }}" aria-label="Carrito">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M5 7h14l-1.2 12.1a2 2 0 0 1-2 1.9H8.2a2 2 0 0 1-2-1.9L5 7Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M9 10V6a3 3 0 0 1 6 0v4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <span class="ame-header__count" data-ame-cart-count{{ $quantity === 0 ? ' hidden' : '' }}>{{ $quantity }}</span>
            </a>
        </div>
    </div>
</header>
