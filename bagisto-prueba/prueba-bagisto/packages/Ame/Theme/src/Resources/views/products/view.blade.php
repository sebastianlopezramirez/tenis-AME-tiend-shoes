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

                {{-- Guía de tallas AMÉ --}}
                <button type="button" class="ame-size-guide-btn" onclick="document.getElementById('ame-size-guide').showModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.41 2.41 0 0 1 0-3.4l2.6-2.6a2.41 2.41 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2"/><path d="m11.5 9.5 2-2"/><path d="m8.5 6.5 2-2"/><path d="m17.5 15.5 2-2"/></svg>
                    ¿Cuál es mi talla?
                </button>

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
                        width="160"
                        height="160"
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

{{-- ================================================================
     MODAL GUÍA DE TALLAS — <dialog> nativo HTML
     Se abre con .showModal() y se cierra con Escape o clic en fondo.
     ================================================================ --}}
<dialog id="ame-size-guide" class="ame-sg-dialog" onclick="if(event.target===this)this.close()">
    <div class="ame-sg">
        <button class="ame-sg__close" type="button" onclick="this.closest('dialog').close()" aria-label="Cerrar">&times;</button>
        <h2 class="ame-sg__title">Guía de Tallas</h2>
        <p class="ame-sg__sub">Encuentra tu talla perfecta</p>

        <h3 class="ame-sg__cat">Mujer</h3>
        <table class="ame-sg__table">
            <thead><tr><th>Colombia</th><th>USA</th><th>Euro</th></tr></thead>
            <tbody>
                <tr><td>35</td><td>5,5</td><td class="ame-sg__eu">36</td></tr>
                <tr><td>36</td><td>6,5</td><td class="ame-sg__eu">37</td></tr>
                <tr><td>37</td><td>7</td><td class="ame-sg__eu">38</td></tr>
                <tr><td>38</td><td>8</td><td class="ame-sg__eu">39</td></tr>
                <tr><td>39</td><td>8,5</td><td class="ame-sg__eu">40</td></tr>
            </tbody>
        </table>

        <h3 class="ame-sg__cat">Hombre</h3>
        <table class="ame-sg__table">
            <thead><tr><th>Colombia</th><th>USA</th><th>Euro</th></tr></thead>
            <tbody>
                <tr><td>37</td><td>7</td><td class="ame-sg__eu">40</td></tr>
                <tr><td>38</td><td>8</td><td class="ame-sg__eu">41</td></tr>
                <tr><td>39</td><td>8,5</td><td class="ame-sg__eu">42</td></tr>
                <tr><td>40</td><td>9,5</td><td class="ame-sg__eu">43</td></tr>
                <tr><td>41</td><td>10</td><td class="ame-sg__eu">44</td></tr>
                <tr><td>42</td><td>11</td><td class="ame-sg__eu">45</td></tr>
                <tr><td>43</td><td>12</td><td class="ame-sg__eu">46</td></tr>
            </tbody>
        </table>

        <p class="ame-sg__note">La talla <strong>Euro (EU)</strong> es la que usamos en nuestra tienda.</p>
        <p class="ame-sg__slogan">Para que AMÉ<span class="ame-sg__s">S</span> cada par</p>
    </div>
</dialog>

<style>
/* Botón "¿Cuál es mi talla?" */
.ame-size-guide-btn {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    margin: .5rem 0 1rem;
    padding: 0;
    background: none;
    border: none;
    font-size: .85rem;
    color: #888;
    text-decoration: underline;
    text-decoration-style: dotted;
    text-underline-offset: 3px;
    cursor: pointer;
    transition: color .2s;
}
.ame-size-guide-btn:hover { color: #333; }

/* Dialog (modal nativo) */
.ame-sg-dialog {
    max-width: 420px;
    width: 92vw;
    padding: 0;
    border: none;
    border-radius: 12px;
    background: #1a1a1a;
    color: #fff;
    box-shadow: 0 20px 60px rgba(0,0,0,.5);
}
.ame-sg-dialog::backdrop {
    background: rgba(0,0,0,.7);
}

/* Contenido interno */
.ame-sg {
    padding: 1.5rem;
    position: relative;
}
.ame-sg__close {
    position: absolute;
    top: .8rem;
    right: .8rem;
    background: #333;
    border: none;
    color: #aaa;
    font-size: 1.3rem;
    width: 2rem;
    height: 2rem;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background .2s, color .2s;
}
.ame-sg__close:hover { background: #444; color: #fff; }

.ame-sg__title {
    text-align: center;
    font-size: 1.2rem;
    font-weight: 700;
    letter-spacing: .05em;
    color: #c9a84c;
    margin: 0 0 .2rem;
}
.ame-sg__sub {
    text-align: center;
    font-size: .8rem;
    color: #888;
    margin: 0 0 1.2rem;
}
.ame-sg__cat {
    text-align: center;
    font-size: .75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .15em;
    color: #c9a84c;
    margin: 1.2rem 0 .5rem;
}

/* Tablas */
.ame-sg__table {
    width: 100%;
    border-collapse: collapse;
    font-size: .85rem;
    text-align: center;
}
.ame-sg__table thead tr {
    background: #c9a84c;
    color: #1a1a1a;
}
.ame-sg__table th {
    padding: .5rem;
    font-weight: 600;
    font-size: .78rem;
}
.ame-sg__table td {
    padding: .45rem;
    border-bottom: 1px solid #333;
}
.ame-sg__table tbody tr:nth-child(even) {
    background: rgba(255,255,255,.04);
}
.ame-sg__eu {
    color: #c9a84c;
    font-weight: 600;
}

.ame-sg__note {
    text-align: center;
    font-size: .75rem;
    color: #888;
    margin: 1rem 0 .3rem;
}
.ame-sg__note strong { color: #c9a84c; }
.ame-sg__slogan {
    text-align: center;
    font-size: .7rem;
    color: #555;
    font-style: italic;
    margin: 0;
}
.ame-sg__s { color: #c9a84c; }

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
    width: 110px;
    height: 110px;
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
    .ame-size-badge__img { width: 84px; height: 84px; }
}
</style>
</x-ame::layout>
