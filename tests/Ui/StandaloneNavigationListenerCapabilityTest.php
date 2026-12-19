<?php

declare(strict_types=1);

/**
 * Vertrags-Test: Der StandaloneNavigationListener ist eine dünne Subklasse des
 * Vendor-Moduls SuiteNavigation (flz_shared); die SuiteMenuCapability-
 * Consumer-Regel inkl. menu_apps-Fallback liegt zentral im Vendor-Modul und
 * wird im StandaloneNavigationListenerFallbackTest verhaltensgetestet.
 */

$content = file_get_contents(__DIR__ . '/../../lib/Listener/StandaloneNavigationListener.php');

$requiredElements = [
    'extends SuiteStandaloneNavigationListener' => 'Subklasse des Vendor-SuiteNavigation-Moduls',
    'SuiteMenuReader' => 'Capability wird über den Vendor-SuiteMenuReader gelesen',
    'OCA\\FlzPrognose\\Vendor\\Filzmann\\Shared\\SuiteNavigation' => 'Vendor-Namespace des gebündelten flz_shared',
];

$missing = [];
foreach ($requiredElements as $element => $description) {
    if (!str_contains($content, $element)) {
        $missing[] = $description;
    }
}

if ($missing !== []) {
    throw new RuntimeException('Vendor-Migration unvollständig: ' . implode(', ', $missing));
}

$phpCheck = shell_exec('php -l ' . escapeshellarg(__DIR__ . '/../../lib/Listener/StandaloneNavigationListener.php') . ' 2>&1');
if (!str_contains($phpCheck, 'No syntax errors detected')) {
    throw new RuntimeException('Syntax errors in StandaloneNavigationListener: ' . $phpCheck);
}

echo "* Vendor-SuiteNavigation-Migration: PASS\n";
echo "* Syntax validation: PASS\n";
echo "\nStandaloneNavigationListenerCapabilityTest: OK\n";
