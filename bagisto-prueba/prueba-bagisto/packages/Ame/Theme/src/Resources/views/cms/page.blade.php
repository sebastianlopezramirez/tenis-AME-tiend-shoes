{{--
    AMÉ SHOW ROOM — Página de contenido (CMS: Quiénes Somos, políticas, etc.).
    Reemplaza shop::cms.page de Bagisto (el tema "ame" tiene prioridad), que usaba
    <x-shop::layouts> del tema por defecto en vez del header/footer de AMÉ.
--}}
<x-ame::layout
    :title="($page->meta_title ?: $page->page_title).' | AMÉ SHOW ROOM'"
    :description="$page->meta_description ?? ''"
>
    <div class="ame-wrap" style="padding:2rem 1rem 3rem">
        {!! $page->html_content !!}
    </div>
</x-ame::layout>
