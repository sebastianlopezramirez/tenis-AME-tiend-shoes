{{--
    AMÉ SHOW ROOM — Inicio propio (Spec 002 · T16–T17, RF-05, RF-12, D6). Reemplaza shop::home.index de Bagisto.
    Portada (logo = único h1, frase, accesos) + secciones según los interruptores del panel y las ventas.
--}}
@php
    $asset = \Ame\Theme\Support\ThemeAsset::class;
    $sections = app(\Ame\Theme\View\HomePage::class)->sections();
    $categories = app(\Ame\Theme\View\Navigation::class)->categories();
@endphp
<x-ame::layout
    title="AMÉ SHOW ROOM | Tenis en Envigado"
    description="Tenis Nike, Adidas, New Balance y On para hombre y mujer. 2 locales en Envigado y envíos a toda Colombia."
    :canonical="route('shop.home.index')"
>
    <section class="ame-hero ame-band" aria-label="Portada">
        <div class="ame-wrap ame-hero__inner">
            {{-- El logo es el título de la página; su imagen es lo primero que pinta el celular (LCP). --}}
            <h1 class="ame-hero__title">
                <picture>
                    <source type="image/webp" srcset="{{ $asset::url('images/logo-ame-560.webp') }}">
                    <img src="{{ $asset::url('images/logo-ame-560.png') }}" alt="AMÉ SHOW ROOM" width="560" height="347" fetchpriority="high" decoding="async">
                </picture>
                <span class="sr-only">Tenis en Envigado</span>
            </h1>
            <p class="ame-hero__phrase">{{ config('ame-theme.phrase') }}</p>

            @if ($categories)
            <nav class="ame-hero__links" aria-label="Comprar por categoría">
                @foreach ($categories as $category)
                <a class="ame-btn ame-btn--light" href="{{ $category['url'] }}">{{ $category['name'] }}</a>
                @endforeach
            </nav>
            @endif
        </div>
    </section>

    @foreach ($sections as $section)
    <section class="ame-wrap ame-section ame-home__{{ $section['key'] }}" aria-labelledby="ame-sec-{{ $section['key'] }}">
        <div class="ame-section__head">
            <h2 id="ame-sec-{{ $section['key'] }}">{{ $section['title'] }}</h2>
        </div>
        <div class="ame-grid">
            @foreach ($section['products'] as $product)
            {{-- The logo is the LCP image of the home, so product photos load lazily. --}}
            <x-ame::product-card :product="$product" heading="h3" />
            @endforeach
        </div>
    </section>
    @endforeach
</x-ame::layout>
