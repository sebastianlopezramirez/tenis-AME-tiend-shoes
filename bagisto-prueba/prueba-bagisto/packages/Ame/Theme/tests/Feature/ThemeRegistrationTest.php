<?php

/*
 * AMÉ SHOW ROOM · Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Support\Facades\File;
use Webkul\Theme\Facades\Themes;

it('registers "ame" as a shop theme with its views inside the package (D1)', function () {
    $theme = Themes::find('ame');

    expect($theme->name)->toBe('AMÉ SHOW ROOM')
        ->and($theme->viewsPath)->toBe('packages/Ame/Theme/src/Resources/views')
        ->and(is_dir(base_path($theme->viewsPath)))->toBeTrue();
});

it('reuses the Bagisto build for the Vue parts (cart, checkout) so they keep working (D2)', function () {
    expect(Themes::find('ame')->vite['build_directory'])->toBe('themes/shop/default/build');
});

it('gives the AMÉ views priority over the Bagisto ones, falling back to Bagisto for the rest', function () {
    // A Bagisto view we will never replace: used only to prove the priority, then removed.
    $probe = base_path('packages/Ame/Theme/src/Resources/views/customers/account/reviews/index.blade.php');
    File::ensureDirectoryExists(dirname($probe));
    File::put($probe, 'AME-PROBE');

    try {
        Themes::set('ame');

        // realpath() on both sides: Windows mixes "\" and "/" in the same path.
        expect(realpath(app('view.finder')->find('shop::customers.account.reviews.index')))->toBe(realpath($probe))
            // Since T16 home.index is ours; the account profile stays Bagisto's (outside Spec 002).
            ->and(app('view.finder')->find('shop::customers.account.profile.index'))->toContain('Webkul');
    } finally {
        File::delete($probe);
        File::deleteDirectory(base_path('packages/Ame/Theme/src/Resources/views/customers'));
    }
});
