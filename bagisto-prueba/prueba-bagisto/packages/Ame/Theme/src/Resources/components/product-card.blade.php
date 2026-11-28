{{--
    AMÉ SHOW ROOM — Tarjeta de producto: foto, nombre y precio; toda la tarjeta enlaza a la ficha (RF-07).
    heading: h2 en la categoría (el h1 es el nombre de la categoría), h3 en el inicio (bajo el h2 de la sección).
--}}
@props(['product', 'eager' => false, 'heading' => 'h2'])
@php
    $image = product_image()->getProductBaseImage($product);
    $prices = $product->getTypeInstance()->getProductPrices();
    $tag = in_array($heading, ['h2', 'h3'], true) ? $heading : 'h2';
@endphp
<article class="ame-card" data-product-id="{{ $product->id }}">
    <a class="ame-card__link" href="{{ route('shop.product_or_category.index', $product->url_key) }}">
        <img class="ame-card__photo" src="{{ $image['medium_image_url'] ?? '' }}" alt="{{ $product->name }}" width="350" height="360" {!! $eager ? 'fetchpriority="high"' : 'loading="lazy"' !!} decoding="async">
        <{{ $tag }} class="ame-card__name">{{ $product->name }}</{{ $tag }}>
        <x-ame::price class="ame-card__price" :regular="$prices['regular']['price']" :final="$prices['final']['price']" />
    </a>
</article>
