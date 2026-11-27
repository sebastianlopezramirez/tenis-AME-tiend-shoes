{{-- AMÉ SHOW ROOM — Pie negro: logo, frase, categorías, Instagram, WhatsApp y © (RF-04, D10). --}}
@php
    $asset = \Ame\Theme\Support\ThemeAsset::class;
    $contact = \Ame\Theme\View\Contact::class;
@endphp
<footer class="ame-footer ame-band">
    <div class="ame-wrap ame-footer__grid">
        <div class="ame-footer__brand">
            <picture>
                <source type="image/webp" srcset="{{ $asset::url('images/logo-ame-560.webp') }}">
                <img src="{{ $asset::url('images/logo-ame-560.png') }}" alt="AMÉ SHOW ROOM Sneakers" width="560" height="347" loading="lazy" decoding="async">
            </picture>
            <p class="ame-footer__phrase">{{ config('ame-theme.phrase') }}</p>
        </div>

        <nav class="ame-footer__col" aria-label="Categorías del pie">
            <h2 class="ame-footer__title">Tienda</h2>
            <ul>
                @foreach (app(\Ame\Theme\View\Navigation::class)->categories() as $category)
                <li><a href="{{ $category['url'] }}">{{ $category['name'] }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="ame-footer__col">
            <h2 class="ame-footer__title">Contacto</h2>
            <ul>
                @foreach (config('ame-theme.instagram') as $account)
                <li><a href="{{ $contact::instagramUrl($account) }}" rel="noopener" target="_blank">{{ '@'.$account }}</a></li>
                @endforeach
                <li><a href="{{ $contact::whatsappUrl() }}" rel="noopener" target="_blank">WhatsApp {{ $contact::whatsappLabel() }}</a></li>
            </ul>
        </div>
    </div>

    <p class="ame-wrap ame-footer__legal">© {{ date('Y') }} AMÉ SHOW ROOM · Envigado, Colombia</p>
</footer>
