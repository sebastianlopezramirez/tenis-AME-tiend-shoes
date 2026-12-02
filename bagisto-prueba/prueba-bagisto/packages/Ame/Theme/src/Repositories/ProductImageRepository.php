<?php

/*
 * AMÉ SHOW ROOM · Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * Fix Windows/Herd: Intervention Image 3.x llama is_readable() sobre el temp-path del
 * UploadedFile, lo que falla bajo PHP-FPM en Windows.  Usamos GD directamente: lee
 * los bytes binarios del archivo con file_get_contents() y los convierte a WebP con
 * imagecreatefromstring() + imagewebp(), sin pasar nunca por InputHandler.
 *
 * ProductImageRepository extiende ProductMediaRepository (solo cambia el modelo);
 * AbstractType inyecta ProductImageRepository por constructor, así que bindear
 * ProductImageRepository es lo que realmente toma efecto.
 */

namespace Ame\Theme\Repositories;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Product\Repositories\ProductImageRepository as BaseProductImageRepository;

class ProductImageRepository extends BaseProductImageRepository
{
    /**
     * Sobreescribe storeUploadedFile para usar GD en lugar de Intervention Image.
     *
     * Intervention Image 3.x intenta hacer is_readable() sobre el temp-path del
     * UploadedFile (C:\Windows\Temp\phpXXXX.tmp), lo que falla en Herd/Windows.
     * GD lee bytes binarios directamente con file_get_contents() + imagecreatefromstring(),
     * evitando por completo esa validación de ruta.
     */
    protected function storeUploadedFile(UploadedFile $file, $product, array $meta): string
    {
        $directory = $this->getProductDirectory($product);
        $requestedName = $meta['file_name'] ?? null;

        if (Str::contains($file->getMimeType(), 'image')) {
            // getRealPath() llama realpath() de PHP que falla en Herd/Windows FPM → devuelve ''.
            // getPathname() devuelve la ruta del temp-file sin verificación de filesystem.
            $tmpPath = $file->getPathname();
            $binary  = $tmpPath !== '' ? @file_get_contents($tmpPath) : false;

            if ($binary !== false && $binary !== '') {
                $gdImage = @imagecreatefromstring($binary);

                if ($gdImage !== false) {
                    // Convertir a WebP (misma extensión que usa el original de Bagisto)
                    ob_start();
                    imagewebp($gdImage, null, 85);
                    $webpData = ob_get_clean();
                    imagedestroy($gdImage);

                    $path = $this->mediaFileName->resolve($directory, $requestedName, 'webp');
                    Storage::put($path, $webpData);

                    return $path;
                }
            }

            // Fallback: guardar en formato original si GD no puede leer la imagen
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $path = $this->mediaFileName->resolve($directory, $requestedName, $ext);
            $data = $binary ?: (@file_get_contents($file->getPathname()) ?: '');
            Storage::put($path, $data);

            return $path;
        }

        // No es imagen: usar el comportamiento original del padre
        return parent::storeUploadedFile($file, $product, $meta);
    }
}
