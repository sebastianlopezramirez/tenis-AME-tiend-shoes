<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Listeners;

use Illuminate\Support\Facades\Event;
use Webkul\Theme\ViewRenderEventManager;

/**
 * RF-10 / D2: cart and checkout keep Bagisto's Vue pages (all the purchase logic stays Bagisto's)
 * and get the AMÉ identity through Bagisto's own view hooks, the same way its PayPal package adds
 * its button. Nothing of the 600+ lines of those Vue views is copied.
 */
class CheckoutBranding
{
    /** Pages that use Bagisto's layout and must look AMÉ. */
    public const ROUTES = ['shop.checkout.cart.index', 'shop.checkout.onepage.index', 'shop.checkout.onepage.success'];

    /** @var array<string, string> Bagisto hook => AMÉ template */
    public const HOOKS = [
        'bagisto.shop.layout.head.after' => 'ame::checkout.head',
        'bagisto.shop.checkout.cart.header.before' => 'ame::checkout.header-before',
        'bagisto.shop.checkout.cart.header.after' => 'ame::checkout.header-after',
        'bagisto.shop.checkout.onepage.header.before' => 'ame::checkout.header-before',
        'bagisto.shop.checkout.onepage.header.after' => 'ame::checkout.header-after',
        'bagisto.shop.checkout.cart.summary.proceed_to_checkout.before' => 'ame::checkout.freight-notice',
        'bagisto.shop.checkout.onepage.summary.grand_total.after' => 'ame::checkout.freight-notice',
    ];

    public static function register(): void
    {
        foreach (self::HOOKS as $hook => $template) {
            Event::listen($hook, static function (ViewRenderEventManager $manager) use ($template) {
                $manager->addTemplate($template);
            });
        }
    }
}
