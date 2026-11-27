{{-- Vista previa del tema (solo desarrollo). Muestra las piezas ya hechas del Bloque B. --}}
<x-ame::layout title="Vista previa del tema | AMÉ" description="Solo desarrollo.">
    <x-slot:head><meta name="robots" content="noindex, nofollow"></x-slot:head>

    <section class="ame-wrap ame-section">
        <h1>Vista previa</h1>
        <hr class="ame-divider">
        <p>Texto normal sobre crema. <span class="ame-muted">Texto secundario.</span> <span class="ame-red">Texto rojo.</span></p>
        <p><span class="ame-price">$ 250.000</span> <span class="ame-price--old">$ 290.000</span></p>
        <p>
            <a class="ame-btn" href="#">Agregar al carrito</a>
            <a class="ame-btn ame-btn--red" href="#">Comprar</a>
            <a class="ame-btn ame-btn--ghost" href="#">Ver más</a>
        </p>
    </section>

    <section class="ame-wrap ame-section">
        <h2>Cuadrícula</h2>
        <div class="ame-grid">
            @for ($i = 1; $i <= 8; $i++)
            <div style="aspect-ratio:1;background:var(--img-bg);border-radius:var(--radius);display:grid;place-items:center">{{ $i }}</div>
            @endfor
        </div>
    </section>
</x-ame::layout>
