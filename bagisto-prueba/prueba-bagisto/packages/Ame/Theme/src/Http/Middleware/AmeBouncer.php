<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003 · T04, D9)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Http\Middleware;

use Illuminate\Support\Facades\Route;
use Webkul\User\Http\Middleware\Bouncer;

/**
 * Bagisto's admin permission middleware with one rule added (bound in ThemeServiceProvider, Webkul untouched).
 *
 * The product form fills its category checkboxes from admin.catalog.categories.tree, which Bagisto ties to
 * the "catalog.categories" permission. A role that edits products without it (Filo's "Operación AMÉ") gets
 * 401, the box stays empty, the form sends no categories[] and Bagisto syncs [] on save: the product
 * silently leaves Hombre/Mujer. So whoever may edit or create products may READ the tree and the category
 * search of the header. The Categorías screen and every change to categories keep Bagisto's rules.
 */
class AmeBouncer extends Bouncer
{
    /** Read-only category routes the product form and the header search need. */
    public const PRODUCT_FORM_ROUTES = [
        'admin.catalog.categories.tree',
        'admin.catalog.categories.search',
    ];

    public function checkIfAuthorized()
    {
        if (
            in_array(Route::currentRouteName(), self::PRODUCT_FORM_ROUTES, true)
            && (bouncer()->hasPermission('catalog.products.edit') || bouncer()->hasPermission('catalog.products.create'))
        ) {
            return null;
        }

        return parent::checkIfAuthorized();
    }
}
