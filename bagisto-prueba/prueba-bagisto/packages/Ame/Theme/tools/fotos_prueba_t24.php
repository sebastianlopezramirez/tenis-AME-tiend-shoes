<?php

/*
 * T24 (desarrollo): activa 1 par de Mujer y le pone foto de prueba a 1 de Hombre y 1 de Mujer,
 * con el mismo código que usa el panel (ProductRepository + ProductImageRepository + evento
 * catalog.product.update.after, que refresca product_flat y borra la caché de páginas).
 * Solo toca "status" e "images": categorías, precios y tallas no se tocan.
 * Solo desarrollo. Antes: python generar_fotos_prueba.py %TEMP%\ame-fotos-prueba
 * Aplicar: php packages/Ame/Theme/tools/fotos_prueba_t24.php · Revertir: ... fotos_prueba_t24.php revertir
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Webkul\Product\Repositories\ProductImageRepository;
use Webkul\Product\Repositories\ProductRepository;

chdir('D:/proyectos/tenis-AME-tiend-shoes/bagisto-prueba/prueba-bagisto');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$pairs = [
    'jordan-retro-1-2026-dorado-negro-hombre' => ['foto' => 'prueba-hombre.jpg', 'activar' => false],
    'adidas-gazelle-2026-rojo-verde-mujer' => ['foto' => 'prueba-mujer.jpg', 'activar' => true],
];
$revert = ($argv[1] ?? '') === 'revertir';
$products = app(ProductRepository::class);
$images = app(ProductImageRepository::class);

foreach ($pairs as $urlKey => $cfg) {
    $id = DB::table('product_flat')->where('url_key', $urlKey)->where('locale', 'es')->value('product_id');
    $product = $products->findOrFail($id);

    Event::dispatch('catalog.product.update.before', $id);

    if ($revert) {
        foreach ($product->images as $image) {
            Storage::delete($image->path);
            $image->delete();
        }
        if ($cfg['activar']) {
            $product = $products->update(['status' => 0], $id, ['status']);
        }
    } else {
        if ($cfg['activar']) {
            $product = $products->update(['status' => 1], $id, ['status']);
        }
        if ($product->images()->count() === 0) {
            $tmp = sys_get_temp_dir().'/ame-t24-'.$cfg['foto'];
            copy(getenv('TEMP').'/ame-fotos-prueba/'.$cfg['foto'], $tmp);
            $file = new UploadedFile($tmp, $cfg['foto'], 'image/jpeg', null, true);
            $images->upload(['images' => ['files' => [$file]]], $product, 'images');
        }
    }

    Event::dispatch('catalog.product.update.after', $product->refresh());

    $flat = DB::table('product_flat')->where('product_id', $id)->where('locale', 'es')->first(['status', 'url_key']);
    $img = $product->images()->first();
    printf("%s | status=%s | fotos=%d | %s\n", $flat->url_key, $flat->status, $product->images()->count(),
        $img ? $img->path.' ('.round(Storage::size($img->path) / 1024).' KB)' : '-');
}
