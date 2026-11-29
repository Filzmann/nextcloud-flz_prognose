# Changelog

## Unreleased

- Provider-Anwendbarkeit für den unveränderten Pilotumfang präzisiert: Auch der `ProcessingMetadataProvider` ist mangels fachlicher personenbezogener Verarbeitung derzeit nicht anwendbar; Neubewertung und Katalogpflege vor einer Scopeerweiterung bleiben verbindlich.

- Initialer Pilot `flz_prognose` (ZM-03): App-Scaffold mit Einstiegsseite, Standalone-Navigation, Fast-Tests und CI; keine fachlichen Funktionen, keine Datenbank.
- L10N-Migration (ZM-06, erstes App-Repo nach `flzcalendar`-Vorbild): deutsche Quelltexte mit `t()`/`IL10N::t()` markiert, Kataloge `l10n/en.*` + `l10n/en_GB.*`, JS-Adapter `js/l10n.js`, Inventar `docs/l10n-inventory.md`; Vertragstests erzwingen Katalogvollständigkeit und Template-Markierung.
