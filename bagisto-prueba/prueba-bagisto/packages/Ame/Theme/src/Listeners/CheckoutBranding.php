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

    /**
     * T23 (Fase 7): the customer's sign-in, sign-up, forgot and reset password pages. Bagisto renders them
     * without its header, so the AMÉ band goes in the layout's content.before hook (fires once; the sign-up
     * page fires its own "logo.before" hook twice and never "logo.after").
     */
    public const ACCOUNT_ROUTES = [
        'shop.customer.session.index', 'shop.customers.register.index',
        'shop.customers.forgot_password.create', 'shop.customers.reset_password.create',
    ];

    /** @var array<string, string> Bagisto hook => AMÉ template */
    public const HOOKS = [
        'bagisto.shop.layout.head.after' => 'ame::checkout.head',
        'bagisto.shop.checkout.cart.header.before' => 'ame::checkout.header-before',
        'bagisto.shop.checkout.cart.header.after' => 'ame::checkout.header-after',
        'bagisto.shop.checkout.onepage.header.before' => 'ame::checkout.header-before',
        'bagisto.shop.checkout.onepage.header.after' => 'ame::checkout.header-after',
        'bagisto.shop.checkout.cart.summary.proceed_to_checkout.before' => 'ame::checkout.freight-notice',
        'bagisto.shop.checkout.onepage.summary.grand_total.after' => 'ame::checkout.freight-notice',
        'bagisto.shop.layout.content.before' => 'ame::account.header',
    ];

    /** @return array<int, string> every Bagisto page that gets the AMÉ fonts, favicon and ame-checkout.css */
    public static function brandedRoutes(): array
    {
        return [...self::ROUTES, ...self::ACCOUNT_ROUTES];
    }

    public static function register(): void
    {
        foreach (self::HOOKS as $hook => $template) {
            Event::listen($hook, static function (ViewRenderEventManager $manager) use ($template) {
                $manager->addTemplate($template);
            });
        }
    }
}
