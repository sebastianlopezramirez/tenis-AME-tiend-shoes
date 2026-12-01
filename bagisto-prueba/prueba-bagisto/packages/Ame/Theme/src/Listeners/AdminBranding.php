<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Listeners;

use Illuminate\Support\Facades\Event;
use Webkul\Theme\ViewRenderEventManager;

/**
 * RF-06 / D4: the AMÉ look of Bagisto's admin panel through its own view hooks (as CheckoutBranding does
 * in the store). No admin view of Bagisto is copied, so its updates keep working.
 */
class AdminBranding
{
    /** @var array<string, string> Bagisto hook => AMÉ template */
    public const HOOKS = [
        'bagisto.admin.layout.head.after' => 'ame::admin.head',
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
