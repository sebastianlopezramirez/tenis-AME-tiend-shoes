<?php

/*
 * T22 (solo desarrollo): deja el inicio presentable para las capturas de Filo, con el mismo código del panel.
 * - Apaga el producto de la Prueba 1 (NIKE-AF1-H-PRUEBA) y sus 6 variantes "Variant 5 …" (status = 0).
 * - Prende "Nuevo" y "Destacado" en los 2 pares de prueba con foto (Jordan Retro 1 y Adidas Gazelle).
 * Aplicar: php packages/Ame/Theme/tools/inicio_demo_t22.php · Revertir: ... inicio_demo_t22.php revertir
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\Product\Repositories\ProductRepository;

chdir(dirname(__DIR__, 4));
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$revert = ($argv[1] ?? '') === 'revertir';
$products = app(ProductRepository::class);

$save = function (int $id, array $data) use ($products) {
    Event::dispatch('catalog.product.update.before', $id);
    $product = $products->update($data, $id, array_keys($data));
    Event::dispatch('catalog.product.update.after', $product);
};

// Prueba 1: the parent and its variants (all visible one by one, with their own URL).
$prueba = DB::table('products')->where('sku', 'NIKE-AF1-H-PRUEBA')->value('id');
foreach (DB::table('products')->where('id', $prueba)->orWhere('parent_id', $prueba)->pluck('id') as $id) {
    $save((int) $id, ['status' => $revert ? 1 : 0]);
}

foreach (['jordan-retro-1-2026-dorado-negro-hombre', 'adidas-gazelle-2026-rojo-verde-mujer'] as $urlKey) {
    $id = (int) DB::table('product_flat')->where('url_key', $urlKey)->where('locale', 'es')->value('product_id');
    $save($id, ['new' => $revert ? 0 : 1, 'featured' => $revert ? 0 : 1]);
}

foreach (DB::table('product_flat')->where('locale', 'es')->where(fn ($q) => $q->where('sku', 'like', 'NIKE-AF1-H-PRUEBA%')
    ->orWhereIn('url_key', ['jordan-retro-1-2026-dorado-negro-hombre', 'adidas-gazelle-2026-rojo-verde-mujer']))
    ->get(['sku', 'status', 'new', 'featured']) as $row) {
    printf("%-34s status=%d new=%d featured=%d\n", $row->sku, $row->status, $row->new, $row->featured);
}
