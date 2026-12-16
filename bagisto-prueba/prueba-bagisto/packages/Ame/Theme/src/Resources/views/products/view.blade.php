{{--
    AMÉ SHOW ROOM — Ficha de producto propia (Spec 002 · T09, RF-08, D8).
    Reemplaza shop::products.view de Bagisto (el tema "ame" tiene prioridad). Recibe $product.
    HTML completo desde el servidor; "Agregar al carrito" con JS vanilla (T10).
--}}
@php
    $asset = \Ame\Theme\Support\ThemeAsset::class;
    $page = app(\Ame\Theme\View\ProductPage::class);
    $images = $page->images($product);
    $prices = $page->prices($product);
    $sizes = $page->variants($product);
    $colors = $page->colors($product);
    $description = $page->description($product);
    $url = route('shop.product_or_category.index', $product->url_key);
@endphp
<x-ame::layout
    :title="$product->name.' | AMÉ SHOW ROOM'"
    :description="$page->metaDescription($product)"
    :canonical="$url"
>
    <x-slot:head>
    {{-- RF-12: datos de producto para Google. JSON_HEX_TAG: un "<" en el nombre nunca cierra el script. --}}
    <script type="application/ld+json">{!! json_encode($page->jsonLd($product, $url), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    </x-slot:head>
    <article class="ame-wrap ame-product">
        <div class="ame-product__gallery">
            @foreach ($images as $index => $image)
            <img class="ame-product__photo" src="{{ $image['large_image_url'] }}" alt="{{ $image['alt'] ?? $product->name }}" width="560" height="610" {!! $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' !!} decoding="async">
            @endforeach
        </div>

        <div class="ame-product__info">
            <h1 class="ame-product__name">{{ $product->name }}</h1>

            <x-ame::price class="ame-product__price" :regular="$prices['regular']" :final="$prices['final']" />

            <form class="ame-product__form" action="{{ route('shop.api.checkout.cart.store') }}" method="post" data-ame-add-to-cart>
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="quantity" value="1">

                @if ($colors)
                <fieldset class="ame-colors">
                    <legend class="ame-colors__legend">Color: <span data-ame-color-name>elige uno</span></legend>
                    <div class="ame-colors__list">
                        @foreach ($colors as $color)
                        <label class="ame-color">
                            <input type="radio" name="ame_color" value="{{ $color['id'] }}" data-label="{{ $color['label'] }}" required>
                            <span class="ame-color__dot" style="--swatch: {{ $color['swatch'] }}"></span>
                            <span class="sr-only">{{ $color['label'] }}</span>
                        </label>
                        @endforeach
                    </div>
                </fieldset>
                @endif

                @if ($sizes)
                <fieldset class="ame-sizes">
                    <legend class="ame-sizes__legend">Talla (EU)</legend>
                    @if ($colors)
                    <p class="ame-sizes__hint" data-ame-size-hint>Elige un color para ver las tallas.</p>
                    @endif
                    <div class="ame-sizes__list">
                        @foreach ($sizes as $size)
                        <label class="ame-size">
                            <input type="radio" name="selected_configurable_option" value="{{ $size['variant_id'] }}"{!! $size['color'] ? ' data-ame-color="'.e($size['color']['id']).'"' : '' !!} required>
                            <span>{{ $size['label'] }}</span>
                        </label>
                        @endforeach
                    </div>
                </fieldset>
                @endif

                {{-- Guía de tallas AMÉ: imagen fija, sin modal --}}
                <div class="ame-size-guide-inline">
                    <img
                        src="{{ $asset::url('images/guia-tallas.jpg') }}"
                        alt="Guía de tallas AMÉ: equivalencias Colombia, USA y Euro para mujer y hombre"
                        width="1344"
                        height="756"
                        loading="lazy"
                    >
                </div>

                {{-- Badge: enviar foto de la etiqueta por WhatsApp --}}
                <a
                    class="ame-size-badge"
                    href="https://wa.me/573017843071?text={{ rawurlencode('Hola AMÉ, les envío la foto de la etiqueta de mi talla:') }}"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <img
                        class="ame-size-badge__img"
                        src="{{ $asset::url('images/badge-envia-talla.png') }}"
                        alt="Etiqueta de ejemplo con tallas US, UK, EUR, cm, BR y CN"
                        width="190"
                        height="190"
                        loading="lazy"
                    >
                    <span class="ame-size-badge__text">
                        <strong>¿No sabes tu talla?</strong>
                        Toma una foto de la etiqueta de tus tenis y envíanosla por WhatsApp.
                        <span class="ame-size-badge__cta">Dale clic aquí →</span>
                    </span>
                </a>

                <button class="ame-btn ame-btn--block" type="submit">Agregar al carrito</button>
                <p class="ame-product__msg" role="status" aria-live="polite" data-ame-cart-msg></p>
            </form>

            <p class="ame-notice">
                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="7" cy="18" r="1.6" fill="currentColor"/><circle cx="17" cy="18" r="1.6" fill="currentColor"/></svg>
                <span>El flete se paga al recibir (Interrapidísimo)</span>
            </p>

            @if ($description !== '' && $description !== $product->name)
            <div class="ame-product__description">
                <h2 class="ame-product__subtitle">Descripción</h2>
                <p>{{ $description }}</p>
            </div>
            @endif
        </div>
    </article>


<style>
/* Guía de tallas AMÉ: imagen fija (sin modal) */
.ame-size-guide-inline {
    margin: 0 0 1.25rem;
}
.ame-size-guide-inline img {
    display: block;
    width: 100%;
    height: auto;
    border-radius: 12px;
}

/* Badge: enviar foto de la etiqueta por WhatsApp */
.ame-size-badge {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin: 0 0 1rem;
    text-decoration: none;
}
.ame-size-badge__img {
    display: block;
    flex-shrink: 0;
    width: 190px;
    height: 190px;
    transition: transform .2s;
}
.ame-size-badge:hover .ame-size-badge__img { transform: scale(1.04); }
.ame-size-badge__text {
    display: block;
    font-size: .9rem;
    line-height: 1.4;
    color: #555;
}
.ame-size-badge__text strong {
    display: block;
    font-size: .95rem;
    margin-bottom: .2rem;
    color: #1a1a1a;
}
.ame-size-badge__cta {
    display: inline-block;
    margin-top: .3rem;
    font-weight: 700;
    color: #c9a84c;
}
@media (max-width: 420px) {
    .ame-size-badge__img { width: 145px; height: 145px; }
}
</style>
</x-ame::layout>
