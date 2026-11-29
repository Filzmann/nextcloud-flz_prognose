# Architektur – Personalbedarfsprognose (flz_prognose)

## Stand

Pilot für die Vormerkung ZM-03 im systemweiten Zukunftsplan. Die App besitzt keine fachliche Logik, keine Datenbank und keine Schreibendpunkte; die einzige Route ist die lesende Einstiegsseite `GET /`.

## Runtime- und Navigationsvertrag

- Kategorie A ohne gemeinsame Laufzeitabhängigkeit (ADR 0001): kein LocalBase, keine Abhängigkeit zu flz_organization. Bewusst lokaler, OCP-only `StandaloneNavigationListener` (LoadAdditionalEntriesEvent, Order 89) registriert den Menüeintrag „Personalbedarfsprognose“, solange OrgSuite nicht aktiv ist; keine statische `<navigations>`-Deklaration in `info.xml`. Navigation erteilt keine Rechte.
- Controller bleiben dünn: `PageController::index` liefert ausschließlich ein `TemplateResponse`.
- Assets: `css/app.css`, `js/app.js`, `img/app.svg`; Standard-Layout wie alle FLZ-Apps mit `orgsuite-host`-Quermenü im Template und deckendem App-Hintergrund (`background: var(--color-main-background)`, volle Breite).

## Daten und Datenschutz

- Der aktuelle Pilot rendert ausschließlich die statische Einstiegsseite und deren Navigation. Er führt keine fachliche personenbezogene Verarbeitung aus und besitzt keine eigenen persistierten personenbezogenen Daten, AppConfig-Werte mit Personenbezug, Dateien, Shares oder Exporte. `PersonalDataProvider` und `PermissionProvider` sind aktuell nicht anwendbar. `ProcessingMetadataProvider` ist für den aktuellen Umfang nicht anwendbar. Deshalb gibt es aktuell keinen `resources/privacy-processing.json`; das Fehlen der Datei allein begründet keine Nichtanwendbarkeit. Die Entscheidung gilt nur für diesen Pilotumfang und wird bei jeder Scopeänderung neu bewertet. Vor der ersten personenbezogenen Fachverarbeitung werden deren app-lokaler Processing-Katalog und die anwendbaren Provider samt Retention-, Drittpersonen- und Testaufgaben geführt.
- Es gibt keine SQL-, Reflection-, Datei-, AppConfig- oder Migrator-Fallbacks für fehlende Provider.

## Cross-App-Grenzen

- Keine direkten Zugriffe auf Tabellen, Controller, interne Klassen, Assets oder Dateipfade anderer Apps. Optionale Integrationen erfolgen später ausschließlich über kleine öffentliche, versionierte Event-Verträge; ein fehlender Provider ist ein gültiger Standalone-Zustand und erteilt keine Rechte.
