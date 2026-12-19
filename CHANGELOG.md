# Changelog

## Unreleased

- Demo-Content gemäß DC-01: `PrognoseDemoPackService` (DemoContentPackInterface V1, Pack `flz-prognose-demo`) legt ein Demokonto (`flz-demo-prognose-eb`, Suite-Registry) und rein synthetische, aggregierte Beispiel-Kennzahlen (k >= 5, ohne Personenbezug) im app-eigenen AppConfig an; Admin-Controller (`demo_admin#install/cleanup`, Admin+CSRF+`confirmed===true`), occ-Kommandos `flz_prognose:demo:seed`/`flz_prognose:demo:cleanup`, `DemoContentStateChangedListener` (setActive 1:1 auf `demo_content_active`) und Demo-Sektion in der Admin-Ansicht. Vendor-Bundle flz_shared neu gerollt (DemoContent/Event V1).
- Provider-Anwendbarkeit für den unveränderten Pilotumfang präzisiert: Auch der `ProcessingMetadataProvider` ist mangels fachlicher personenbezogener Verarbeitung derzeit nicht anwendbar; Neubewertung und Katalogpflege vor einer Scopeerweiterung bleiben verbindlich.

- Initialer Pilot `flz_prognose` (ZM-03): App-Scaffold mit Einstiegsseite, Standalone-Navigation, Fast-Tests und CI; keine fachlichen Funktionen, keine Datenbank.
- L10N-Migration (ZM-06, erstes App-Repo nach `flzcalendar`-Vorbild): deutsche Quelltexte mit `t()`/`IL10N::t()` markiert, Kataloge `l10n/en.*` + `l10n/en_GB.*`, JS-Adapter `js/l10n.js`, Inventar `docs/l10n-inventory.md`; Vertragstests erzwingen Katalogvollständigkeit und Template-Markierung.
