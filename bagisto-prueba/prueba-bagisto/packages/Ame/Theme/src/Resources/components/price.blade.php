{{-- AMÉ SHOW ROOM — Precio en COP: lista tachada + oferta cuando hay descuento (RF-08). Formato de Bagisto ("$ 230.000"). --}}
@props(['regular', 'final'])
<p {{ $attributes->merge(['class' => 'ame-prices']) }}>
@if ((float) $final < (float) $regular)
    <del class="ame-price--old"><span class="sr-only">Antes </span>{{ core()->currency($regular) }}</del>
    <span class="ame-price"><span class="sr-only">Ahora </span>{{ core()->currency($final) }}</span>
@else
    <span class="ame-price">{{ core()->currency($final) }}</span>
@endif
</p>
