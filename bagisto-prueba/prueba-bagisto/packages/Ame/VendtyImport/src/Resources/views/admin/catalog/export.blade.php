<x-admin::layouts>
    <x-slot:title>
        Exportar catálogo
    </x-slot>

    <div class="flex items-center justify-between">
        <p class="text-xl font-bold text-gray-800 dark:text-white">
            Exportar catálogo (AMÉ)
        </p>

        <a
            href="{{ route('admin.settings.data_transfer.exportar_catalogo.download') }}"
            class="primary-button"
        >
            Generar y descargar CSV
        </a>
    </div>

    <div class="mt-4 rounded-md bg-white p-4 text-sm text-gray-600 shadow dark:bg-gray-900 dark:text-gray-300">
        <p class="mb-2">
            Descarga un CSV con todo el catálogo real: marca, color, talla, categorías, precio,
            estado e inventario por bodega — una fila por talla/variante, con etiquetas en
            español (no códigos internos).
        </p>

        <p>
            Este mismo archivo, editado en Excel, es el que se vuelve a subir cuando llegue
            mercancía o cambie algo, usando el comando <code>ame:importar-catalogo</code>
            (por consola, siempre primero con <code>--vista-previa</code> para revisar antes
            de guardar cualquier cambio).
        </p>
    </div>
</x-admin::layouts>
