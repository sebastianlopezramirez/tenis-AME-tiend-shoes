<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T05 / RF-06: the admin panel (header, sign-in pages, e-mails) shows the AMÉ logo and favicon. The logo is
 * light (≤ 15 KB, 80 px tall) and has NO opaque white at all: no box around it and no white inside A / O / R,
 * which the dark mode would invert into black shapes (D4). The letters stay solid. The migration fills
 * Bagisto's setting only when empty and reverts only its own files.
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

const LOGO_MIGRATION = '/src/Database/Migrations/2026_11_30_100003_ame_admin_logo.php';
const LOGO_CODE = 'general.design.admin_logo.logo_image';
const FAVICON_CODE = 'general.design.admin_logo.favicon';

function panelLogoFile(): string
{
    return dirname(__DIR__, 2).'/src/Resources/assets/images/logo-panel.png';
}

function adminSetting(string $code): ?string
{
    return DB::table('core_config')->where('code', $code)->whereNull('channel_code')->value('value');
}

/** Counts the logo's pixels: [total, fully transparent, opaque white, opaque dark]. */
function logoPixels(): array
{
    $img = imagecreatefrompng(panelLogoFile());
    imagepalettetotruecolor($img);
    $count = ['total' => 0, 'clear' => 0, 'white' => 0, 'dark' => 0];

    for ($y = 0; $y < imagesy($img); $y++) {
        for ($x = 0; $x < imagesx($img); $x++) {
            $c = imagecolorat($img, $x, $y);
            $alpha = ($c >> 24) & 0x7F;              // GD: 0 opaque … 127 transparent
            $rgb = [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF];
            $count['total']++;
            $count['clear'] += $alpha >= 120 ? 1 : 0;
            $count['white'] += ($alpha < 10 && min($rgb) > 235) ? 1 : 0;
            $count['dark'] += ($alpha < 10 && max($rgb) < 90) ? 1 : 0;
        }
    }

    return $count;
}

it('is light and sized for the admin header: 80 px tall, at most 15 KB', function () {
    [$width, $height] = getimagesize(panelLogoFile());

    expect($height)->toBe(80)
        ->and($width)->toBeGreaterThan(100)
        ->and(filesize(panelLogoFile()))->toBeLessThanOrEqual(15 * 1024);
});

it('has transparent corners: no box around the logo (RF-06)', function () {
    $img = imagecreatefrompng(panelLogoFile());
    imagepalettetotruecolor($img);
    [$w, $h] = [imagesx($img), imagesy($img)];

    foreach ([[0, 0], [$w - 1, 0], [0, $h - 1], [$w - 1, $h - 1]] as [$x, $y]) {
        expect((imagecolorat($img, $x, $y) >> 24) & 0x7F)->toBeGreaterThanOrEqual(120, "esquina $x,$y");
    }
});

it('has no opaque white at all, so the dark mode shows no black shapes inside the letters (D4)', function () {
    expect(logoPixels()['white'])->toBe(0);
});

it('leaves out the "Sneakers" line, unreadable at 40 px: accent, AMÉ and SHOW ROOM only (T07)', function () {
    $img = imagecreatefrompng(panelLogoFile());
    imagepalettetotruecolor($img);
    $bands = 0;
    $inBand = false;

    for ($y = 0; $y < imagesy($img); $y++) {
        $ink = false;
        for ($x = 0; $x < imagesx($img) && ! $ink; $x++) {
            $ink = ((imagecolorat($img, $x, $y) >> 24) & 0x7F) < 120;
        }
        $bands += ($ink && ! $inBand) ? 1 : 0;
        $inBand = $ink;
    }

    expect($bands)->toBe(3);
});

it('keeps the letters solid', function () {
    $p = logoPixels();

    expect($p['dark'] / $p['total'])->toBeGreaterThan(0.20)   // the letters: dark and opaque
        ->and($p['clear'] / $p['total'])->toBeGreaterThan(0.40); // the background: see-through
});

it('sets the AMÉ logo and favicon as the panel\'s, like uploading them in Configuración', function () {
    expect(adminSetting(LOGO_CODE))->toBe('configuration/ame/logo-panel.png')
        ->and(adminSetting(FAVICON_CODE))->toBe('configuration/ame/favicon-panel.ico')
        ->and(Storage::exists(adminSetting(LOGO_CODE)))->toBeTrue()
        ->and(Storage::exists(adminSetting(FAVICON_CODE)))->toBeTrue();
});

it('shows it on the panel sign-in page instead of Bagisto\'s', function () {
    expect($this->get(route('admin.session.create'))->assertOk()->getContent())
        ->toContain(Storage::url('configuration/ame/logo-panel.png'))
        ->toContain(Storage::url('configuration/ame/favicon-panel.ico'))
        ->not->toContain('images/logo.svg');
});

it('is seen right away even if the panel had cached the old setting (found in T07)', function () {
    // Bagisto caches CoreConfigRepository reads for 7 days and only clears that cache when a setting is saved
    // from the panel. A migration writes the table directly, so it must clear it the same way.
    Storage::fake('public');
    $migration = require dirname(__DIR__, 2).LOGO_MIGRATION;

    $migration->down();
    expect(core()->getConfigData(LOGO_CODE))->toBeNull();     // this read is now in the repository cache

    $migration->up();
    expect(core()->getConfigData(LOGO_CODE))->toBe('configuration/ame/logo-panel.png');
});

it('never replaces a logo uploaded in the panel, and reverts only its own files', function () {
    Storage::fake('public');
    $migration = require dirname(__DIR__, 2).LOGO_MIGRATION;

    $migration->down();
    expect(adminSetting(LOGO_CODE))->toBeNull()->and(adminSetting(FAVICON_CODE))->toBeNull();

    DB::table('core_config')->insert(['code' => LOGO_CODE, 'value' => 'configuration/subido-a-mano.png',
        'channel_code' => null, 'locale_code' => null, 'created_at' => now(), 'updated_at' => now()]);
    $migration->up();
    expect(adminSetting(LOGO_CODE))->toBe('configuration/subido-a-mano.png')          // the uploaded one stays
        ->and(adminSetting(FAVICON_CODE))->toBe('configuration/ame/favicon-panel.ico'); // the empty one is filled

    $migration->down();
    expect(adminSetting(LOGO_CODE))->toBe('configuration/subido-a-mano.png')
        ->and(adminSetting(FAVICON_CODE))->toBeNull()
        ->and(Storage::exists('configuration/ame/favicon-panel.ico'))->toBeFalse();
});
