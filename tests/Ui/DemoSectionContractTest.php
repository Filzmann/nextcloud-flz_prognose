<?php

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/../bootstrap.php';

    $root = dirname(__DIR__, 2);
    $partial = (string)file_get_contents($root . '/templates/partials/frontend/demo-section.php');
    $index = (string)file_get_contents($root . '/templates/index.php');
    $template = (string)flzprognose_template_source($root);
    $appJs = (string)file_get_contents($root . '/js/app.js');
    $pageController = (string)file_get_contents($root . '/lib/Controller/PageController.php');

    // Semantische Demo-Sektion: Statusanzeige + Install/Cleanup-Buttons, Tastatur/Fokus/aria-live.
    foreach ([
        'id="flz-prognose-demo-section"',
        'aria-labelledby="flz-prognose-demo-heading"',
        'id="flz-prognose-demo-status"',
        'id="flz-prognose-demo-notice"',
        'id="flz-prognose-demo-confirm"',
        'id="flz-prognose-demo-install"',
        'id="flz-prognose-demo-cleanup-confirm"',
        'id="flz-prognose-demo-cleanup"',
        'type="checkbox"',
        'type="button"',
        'aria-live="polite"',
        'role="status"',
        'disabled',
    ] as $contract) {
        if (!str_contains($partial, $contract)) {
            throw new RuntimeException("Demo-Sektion fehlt: {$contract}");
        }
    }

    // Rohtext-Gate: sichtbarer Text nur innerhalb von t().
    $stripped = (string)preg_replace('/<\?php.*?\?>/s', '', $partial);
    if (preg_match('/>[^<]*[ÄÖÜäöüß][^<]*</u', $stripped) === 1) {
        throw new RuntimeException('demo-section.php enthält sichtbaren Rohtext außerhalb von t().');
    }

    // Das Partial wird serverseitig nur für Admins eingebunden; der Status kommt als Template-Variable.
    if (!str_contains($index, "partials/frontend/demo-section.php") || !str_contains($template, 'flz-prognose-demo-section')) {
        throw new RuntimeException('index.php bindet die Demo-Sektion nicht ein.');
    }
    if (!str_contains($index, '$isAdmin') || !str_contains($pageController, "'isAdmin'") || !str_contains($pageController, "'demoActive'")) {
        throw new RuntimeException('Die Demo-Sektion muss serverseitig auf Admins begrenzt werden (isAdmin) und den Status als Variable erhalten (demoActive).');
    }

    // Admin-JS: Buttons schalten erst nach Bestätigung frei und rufen die Admin-Routen mit confirmed:true.
    foreach (['flz-prognose-demo-section', 'flz-prognose-demo-install', 'flz-prognose-demo-cleanup', 'flz-prognose-demo-confirm', 'flz-prognose-demo-cleanup-confirm', '/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', 'confirmed: true', 'window.FlzPrognose.l10n.t('] as $contract) {
        if (!str_contains($appJs, $contract)) {
            throw new RuntimeException("app.js-Demo-Verdrahtung fehlt: {$contract}");
        }
    }
    if (preg_match('/\b(confirm|alert|prompt)\s*\(/', $appJs) === 1) {
        throw new RuntimeException('UI-Vertrag verletzt: Browser-Prompts sind nicht erlaubt.');
    }

    // Alle neuen JS-l10n-Schlüssel müssen im en-Katalog vorhanden sein.
    $en = json_decode((string)file_get_contents($root . '/l10n/en.json'), true, 512, JSON_THROW_ON_ERROR)['translations'];
    preg_match_all("/l10n\\.t\\('([^']+)'/", $appJs, $matches);
    foreach ($matches[1] as $key) {
        if (!array_key_exists($key, $en)) {
            throw new RuntimeException("en-Katalog fehlt JS-Schlüssel: {$key}");
        }
    }

    echo "DemoSectionContractTest: OK\n";
}
