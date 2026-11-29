{{--
    AMÉ SHOW ROOM — Filtros de categoría (RF-06, D7): formulario GET, funciona sin JS.
    En celular va plegado ("Filtrar"); en escritorio, a la izquierda.
--}}
@props(['category' => null, 'filters', 'active' => 0, 'action' => null])
@php
    // Category page: its URL. Search results (T26): /search, keeping the words in a hidden field.
    $action ??= route('shop.product_or_category.index', $category->slug);
    $clear = request()->filled('query') ? $action.'?'.http_build_query(['query' => request('query')]) : $action;
@endphp
<details class="ame-filters" @if ($active) open @endif>
    <summary class="ame-filters__toggle">Filtrar @if ($active)<span class="ame-filters__badge">{{ $active }}</span>@endif</summary>

    <form class="ame-filters__form" action="{{ $action }}" method="get">
        @foreach (['query', 'suggest', 'sort', 'limit', 'mode'] as $keep)
            @if (request()->filled($keep))
            <input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">
            @endif
        @endforeach

        @foreach ($filters as $filter)
        <fieldset class="ame-filters__group">
            <legend class="ame-filters__legend">{{ $filter['label'] }}</legend>

            @if ($filter['code'] === 'price')
            <div class="ame-filters__price">
                <label>Desde <input class="ame-input" type="number" name="price_min" value="{{ $filter['min'] }}" min="0" step="10000" inputmode="numeric" placeholder="$ 0"></label>
                <label>Hasta <input class="ame-input" type="number" name="price_max" value="{{ $filter['max'] }}" min="0" step="10000" inputmode="numeric" placeholder="$ 500.000"></label>
            </div>
            @else
            <div class="ame-filters__options ame-filters__options--{{ $filter['code'] }}">
                @foreach ($filter['options'] as $option)
                <label class="ame-chip">
                    <input type="checkbox" name="{{ $filter['code'] }}[]" value="{{ $option['id'] }}"{{ $option['checked'] ? ' checked' : '' }}>
                    <span>{{ $option['label'] }}</span>
                    @if ($option['swatch'])<i class="ame-chip__swatch" style="background:{{ $option['swatch'] }}" aria-hidden="true"></i>@endif
                </label>
                @endforeach
            </div>
            @endif
        </fieldset>
        @endforeach

        <div class="ame-filters__actions">
            <button class="ame-btn" type="submit">Ver resultados</button>
            @if ($active)
            <a class="ame-btn ame-btn--ghost" href="{{ $clear }}">Limpiar</a>
            @endif
        </div>
    </form>
</details>
