<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\View;

/** Contact links of the store, built from config/ame-theme.php (D10). */
class Contact
{
    /** wa.me link: digits only, country code included. */
    public static function whatsappUrl(): string
    {
        return 'https://wa.me/'.self::whatsappDigits();
    }

    /** Colombian mobile shown the way people read it: 573137921336 → "313 792 1336". */
    public static function whatsappLabel(): string
    {
        $local = preg_replace('/^57(?=\d{10}$)/', '', self::whatsappDigits());

        return preg_match('/^(\d{3})(\d{3})(\d{4})$/', $local, $parts)
            ? "{$parts[1]} {$parts[2]} {$parts[3]}"
            : $local;
    }

    public static function instagramUrl(string $account): string
    {
        return 'https://www.instagram.com/'.$account.'/';
    }

    private static function whatsappDigits(): string
    {
        return preg_replace('/\D/', '', (string) config('ame-theme.whatsapp'));
    }
}
