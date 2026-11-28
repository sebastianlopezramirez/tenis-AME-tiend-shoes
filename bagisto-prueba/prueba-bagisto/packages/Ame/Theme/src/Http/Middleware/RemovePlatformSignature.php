<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RF-11: Bagisto's layout (cart and checkout) prints <meta name="generator" content="Bagisto"> and
 * <!-- Built With Bagisto -->, with no hook to remove them. Copying its 180-line layout would mean
 * following every Bagisto update by hand, so these two exact strings are removed from HTML responses.
 */
class RemovePlatformSignature
{
    /** Exact pieces of Bagisto's layout (packages/Webkul/Shop/.../components/layouts/index.blade.php). */
    private const PATTERNS = [
        '#\s*<meta\s+name="generator"\s+content="Bagisto"\s*>#',
        '#\s*<!-- Built With Bagisto -->#',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (str_contains((string) $response->headers->get('Content-Type'), 'text/html') && method_exists($response, 'setContent')) {
            $content = $response->getContent();

            if (is_string($content) && stripos($content, 'bagisto') !== false) {
                $response->setContent(preg_replace(self::PATTERNS, '', $content));
            }
        }

        return $response;
    }
}
