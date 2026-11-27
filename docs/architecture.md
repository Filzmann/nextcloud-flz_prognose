# Architektur – Personalbedarfsprognose (flz_prognose)

## Stand

Pilot für die Vormerkung ZM-03 im systemweiten Zukunftsplan. Die App besitzt keine fachliche Logik, keine Datenbank und keine Schreibendpunkte; die einzige Route ist die lesende Einstiegsseite `GET /`.

## Runtime- und Navigationsvertrag

- Kategorie A ohne gemeinsame Laufzeitabhängigkeit (ADR 0001): kein LocalBase, keine Abhängigkeit zu flz_organization. Bewusst lokaler, OCP-only `StandaloneNavigationListener` (LoadAdditionalEntriesEvent, Order 89) registriert den Menüeintrag „Personalbedarfsprognose“, solange OrgSuite nicht aktiv ist; keine statische `<navigations>`-Deklaration in `info.xml`. Navigation erteilt keine Rechte.
- Controller bleiben dünn: `PageController::index` liefert ausschließlich ein `TemplateResponse`.
- Assets: `css/app.css`, `js/app.js`, `img/app.svg`; Standard-Layout wie alle FLZ-Apps mit `orgsuite-host`-Quermenü im Template und deckendem App-Hintergrund (`background: var(--color-main-background)`, volle Breite).

## Daten und Datenschutz

- Keine eigenen persistierten personenbezogenen Daten, keine AppConfig-Werte mit Personenbezug, keine Dateien, Shares oder Exporte. Daher existiert bewusst kein `resources/privacy-processing.json`; `PersonalDataProvider` und `PermissionProvider` gegen den öffentlichen flz_data_protection-V1-Vertrag sind aktuell nicht anwendbar. Diese Nichtanwendbarkeit wird bei jeder Scopeänderung neu bewertet; neue oder wesentlich erweiterte Datenklassen erhalten spätestens vor fachlicher Fertigstellung eine konkrete Provider-, Retention-, Drittpersonen- und Testaufgabe.
- Es gibt keine SQL-, Reflection-, Datei-, AppConfig- oder Migrator-Fallbacks für fehlende Provider.

## Cross-App-Grenzen

- Keine direkten Zugriffe auf Tabellen, Controller, interne Klassen, Assets oder Dateipfade anderer Apps. Optionale Integrationen erfolgen später ausschließlich über kleine öffentliche, versionierte Event-Verträge; ein fehlender Provider ist ein gültiger Standalone-Zustand und erteilt keine Rechte.
