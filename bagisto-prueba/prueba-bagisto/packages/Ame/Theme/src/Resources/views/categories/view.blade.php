{{--
    AMÉ SHOW ROOM — Página de categoría propia (Spec 002 · T13–T15, RF-06, RF-07, RF-12, D7).
    Reemplaza shop::categories.view de Bagisto. Recibe $category y $params.
    Los productos llegan en el HTML (sin esperar a Vue): Google los ve y la página no salta.
--}}
@php
    $page = app(\Ame\Theme\View\CategoryPage::class);
    $query = request()->query();
    $products = $page->products($category, $query);
    $active = $page->activeCount($query);
    $seo = $page->seo($category, $products, $query);
    $pager = $page->pager($category, $products, $query);
@endphp
<x-ame::layout :title="$seo['title']" :description="$seo['description']" :canonical="$seo['canonical']" :robots="$seo['robots']">
    <section class="ame-wrap ame-category">
        <header class="ame-category__head">
            <h1 class="ame-category__title">{{ $category->name }}</h1>
            <p class="ame-muted">{{ $products->total() }} {{ $products->total() === 1 ? 'par' : 'pares' }}</p>
        </header>

        <div class="ame-category__body">
            <x-ame::filters :category="$category" :filters="$page->filters($category, $query)" :active="$active" />

            <div class="ame-category__results">
                @if ($products->isEmpty())
                <p class="ame-category__empty">
                    @if ($active)
                    No encontramos pares con esos filtros. Prueba quitando alguno.
                    @else
                    Pronto llegan más pares a esta sección.
                    @endif
                </p>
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
    </section>
</x-ame::layout>
