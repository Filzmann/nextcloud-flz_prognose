<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$template = (string)flzprognose_template_source($root);
$messages = [
    'Personalbedarfsprognose',
    'Pilot ZM-03 – aggregierter Fehlbedarf pro Team und Monat (k >= 5).',
    'Fehlbedarf (aggregiert)',
    'Zeitraum wählen',
    'Von',
    'Bis',
    'Aktualisieren',
    'Aggregierter Fehlbedarf pro Team und Monat',
    'Team',
    'Monat',
    'Teamgröße',
    'Soll-Schichten',
    'Gemeldete Kapazitätstage',
    'Fehlbedarf',
    'Abdeckungsquote',
    'Keine aggregierten Daten im gewählten Zeitraum.',
    'Aggregierte Bedarfsprognose ohne Individualbezug: keine Leistungsbewertung, keine Entscheidungsgrundlage für Einzelpersonen.',
];
foreach ($messages as $message) {
    if (preg_match('/\$l->t\(\'' . preg_quote($message, '/') . '\'/', $template) !== 1) {
        throw new RuntimeException("templates/index.php lokalisiert den sichtbaren Quelltext nicht: {$message}");
    }
}
// Rohtext-Gate: sichtbare Texte stehen nur innerhalb von t()-Aufrufen, nicht als reines HTML
$stripped = (string)preg_replace('/<\?php.*?\?>/s', '', $template);
if (preg_match('/>[^<]*[ÄÖÜäöüß][^<]*</u', $stripped) === 1) {
    throw new RuntimeException('templates/index.php enthält sichtbaren Rohtext außerhalb von t().');
}
$l10nPos = strpos($template, "\\OCP\\Util::addScript('flz_prognose', 'shared/l10n')");
$appPos = strpos($template, "script('flz_prognose','app')");
if ($l10nPos === false || $appPos === false || $l10nPos > $appPos) {
    throw new RuntimeException('shared/l10n muss vor js/app.js in templates/index.php geladen werden.');
}

echo "TemplateLocalizationContractTest: OK\n";
