{{--
    AMÉ SHOW ROOM — Resultados de búsqueda propios (Spec 002 · T26, Fase 7; RF-06, RF-07, RF-11).
    Reemplaza shop::search.index de Bagisto. Su SearchController sigue igual (validación, redirecciones de
    términos y sugerencia) y entrega $query y $suggestion. Los productos llegan en el HTML, sin Vue.
--}}
@php
    $search = app(\Ame\Theme\View\SearchPage::class);
    $listing = app(\Ame\Theme\View\CategoryPage::class);
    $params = request()->query();
    $term = $search->term($query, $suggestion);
    $products = $term !== '' ? $search->products($term, $params) : null;
    $active = $listing->activeCount($params);
    $seo = $search->seo($term);
    $pager = $products ? $search->pager($products, $params) : null;
    $categories = app(\Ame\Theme\View\Navigation::class)->categories();
@endphp
<x-ame::layout :title="$seo['title']" :description="$seo['description']" :robots="$seo['robots']">
    <section class="ame-wrap ame-category ame-search">
        <header class="ame-category__head">
            @if ($term !== '')
            <h1 class="ame-category__title">Resultados para “{{ $term }}”</h1>
            <p class="ame-muted">{{ $products->total() }} {{ $products->total() === 1 ? 'par' : 'pares' }}</p>
            @if ($suggestion && $suggestion !== $query)
            <p class="ame-muted">Buscaste “{{ $query }}”. <a href="{{ route('shop.search.index', ['query' => $query, 'suggest' => 0]) }}">Buscar exactamente “{{ $query }}”</a></p>
            @endif
            @else
            <h1 class="ame-category__title">Buscar tenis</h1>
            @endif
        </header>

        @if ($term === '')
        <p class="ame-category__empty">Escribe la marca, el modelo o el color en el buscador de arriba (por ejemplo: “Jordan”, “Samba” o “blanco”).</p>
        @include('ame::search.categories', ['categories' => $categories])
        @else
        <div class="ame-category__body">
            {{-- Sin resultados ni filtros puestos, "Filtrar" no tiene nada que filtrar: solo se muestran las salidas. --}}
            @if ($products->isNotEmpty() || $active)
            <x-ame::filters :filters="$listing->filters(null, $params)" :active="$active" :action="route('shop.search.index')" />
            @endif

            <div class="ame-category__results">
                @if ($products->isEmpty())
                <p class="ame-category__empty">
                    @if ($active)
                    No encontramos pares con esos filtros. Prueba quitando alguno.
                    @else
                    No encontramos tenis para “{{ $term }}”. Revisa cómo lo escribiste o mira todo lo que tenemos:
                    @endif
                </p>
                @include('ame::search.categories', ['categories' => $categories])
                @else
                <div class="ame-grid">
                    @foreach ($products as $index => $product)
                    <x-ame::product-card :product="$product" :eager="$index < 2" />
                    @endforeach
                </div>
                @endif

                @if ($pager['last'] > 1)
                <nav class="ame-pager" aria-label="Páginas">
                    @if ($pager['prev'])
                    <a class="ame-btn ame-btn--ghost" href="{{ $pager['prev'] }}" rel="prev">Anterior</a>
                    @endif
                    <span class="ame-pager__status" aria-current="page">Página {{ $pager['current'] }} de {{ $pager['last'] }}</span>
                    @if ($pager['next'])
                    <a class="ame-btn ame-btn--ghost" href="{{ $pager['next'] }}" rel="next">Siguiente</a>
                    @endif
                </nav>
                @endif
            </div>
        </div>
        @endif
    </section>
</x-ame::layout>
