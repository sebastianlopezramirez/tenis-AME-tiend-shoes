{{-- T26: salida a las categorías cuando la búsqueda está vacía o no encontró nada (nunca un callejón sin salida). --}}
<p class="ame-search__go">
    @foreach ($categories as $category)
    <a class="ame-btn ame-btn--ghost" href="{{ $category['url'] }}">{{ $category['name'] }}</a>
    @endforeach
</p>
