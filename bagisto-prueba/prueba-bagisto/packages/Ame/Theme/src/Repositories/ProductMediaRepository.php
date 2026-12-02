<?php

/*
 * AMÉ SHOW ROOM · Fix de upload de imágenes en Windows/Herd
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * PROBLEMA: Intervention Image 3.x llama is_readable() sobre el archivo temporal
 * de PHP-FPM (C:\Windows\Temp\phpXXXX.tmp) y falla en Windows porque el proceso
 * FPM no tiene permiso de lectura sobre ese directorio del sistema.
 *
 * SOLUCIÓN: Leer el contenido binario con file_get_contents() + getRealPath(),
 * que sí funciona, y convertir a WebP usando GD directo (imagecreatefromstring).
 * GD está confirmado disponible en este entorno (diagnóstico 2026-11-xx).
 */

namespace Ame\Theme\Repositories;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Product\Repositories\ProductMediaRepository as BaseRepository;

class ProductMediaRepository extends BaseRepository
{
    /**
     * Override de storeUploadedFile para evitar Intervention Image en Windows/Herd.
     *
     * El método padre falla en:
     *   $encoded = image_manager()->read($file)->encodeByExtension('webp');
     *
     * Este override reemplaza esa línea con GD directo (imagecreatefromstring).
     */
    protected function storeUploadedFile(UploadedFile $file, $product, array $meta): string
    {
        $directory = $this->getProductDirectory($product);
        $requestedName = $meta['file_name'] ?? null;

        if (Str::contains($file->getMimeType(), 'image')) {
            // Leer binario directamente — evita is_readable() de Intervention Image
            $binary = file_get_contents($file->getRealPath());

            // Crear imagen GD desde el contenido binario
            $gdImage = @imagecreatefromstring($binary);

            if ($gdImage !== false) {
                // Convertir a WebP en memoria (calidad 85)
                ob_start();
                imagewebp($gdImage, null, 85);
                $webpData = ob_get_clean();
                imagedestroy($gdImage);

                $path = $this->mediaFileName->resolve($directory, $requestedName, 'webp');
                Storage::put($path, $webpData);

                return $path;
            }

            // Fallback: GD no pudo decodificar — guardar en formato original
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $path = $this->mediaFileName->resolve($directory, $requestedName, $ext);
            Storage::put($path, $binary);

            return $path;
        }

        // No es imagen — delegar al comportamiento original del padre
        return parent::storeUploadedFile($file, $product, $meta);
    }
}
