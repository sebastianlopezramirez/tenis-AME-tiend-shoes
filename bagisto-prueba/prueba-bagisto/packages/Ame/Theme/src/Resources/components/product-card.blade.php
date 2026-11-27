{{-- AMÉ SHOW ROOM — Tarjeta de producto: foto, nombre y precio, toda la tarjeta enlaza a la ficha (RF-07). --}}
@props(['product', 'eager' => false])
@php
    $image = product_image()->getProductBaseImage($product);
    $prices = $product->getTypeInstance()->getProductPrices();
@endphp
<article class="ame-card" data-product-id="{{ $product->id }}">
    <a class="ame-card__link" href="{{ route('shop.product_or_category.index', $product->url_key) }}">
        <img class="ame-card__photo" src="{{ $image['medium_image_url'] ?? '' }}" alt="{{ $product->name }}" width="350" height="360" {!! $eager ? 'fetchpriority="high"' : 'loading="lazy"' !!} decoding="async">
        <h2 class="ame-card__name">{{ $product->name }}</h2>
        <x-ame::price class="ame-card__price" :regular="$prices['regular']['price']" :final="$prices['final']['price']" />
    </a>
</article>
