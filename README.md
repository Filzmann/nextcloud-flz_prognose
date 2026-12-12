# Personalbedarfsprognose

Nextcloud-App `flz_prognose`: Minimal-Pilot für die Vormerkung ZM-03 im systemweiten Zukunftsplan — aggregierte Fehlbedarfsanzeige pro Team und Monat.

## Aktueller Stand (ZM-03-Pilot)

- **Seite**: `GET /` rendert Zeitraumwahl und Aggregat-Tabelle (`PageController::index`, `templates/index.php`, `js/app.js`).
- **API**: `GET /api/prognose?from=JJJJ-MM-TT&to=JJJJ-MM-TT` liefert ausschließlich Aggregate (Team, Monat, Teamgröße, Soll, Ist, Fehlbedarf). Serverseitige Prüfung der Planungsrolle (EB-Gruppe aus flz_organization) via `PlanningAccessService`; ohne Rolle 403.
- **Datenflüsse**: Read-only über öffentliche V1-Verträge — `PlannedShiftQueryEvent` (flzplaner, Soll-Schichten), `CapacityQueryEvent` (flz_kapazitaet, Ist-Kapazitätstage), Team-Katalog (flzplaner), Organisations-Snapshot (flz_organization). Fail-closed: fehlende Provider liefern leere Teilergebnisse. Teams unter k = 5 Mitgliedern werden unterdrückt. Keine Persistenz, keine Individualdaten, keine Scores/Rankings (AI-Act Anhang III Nr. 4 nicht einschlägig).
- **Menü**: Die App gehört zur Org-Suite (FLZ), nicht zu BR. Standalone (OrgSuite inaktiv) registriert ein OCP-only `StandaloneNavigationListener` den Eintrag „Personalbedarfsprognose“ (Order 88); keine statische `<navigations>`-Deklaration in `info.xml`. Navigation erteilt keine Rechte.
- **Datenschutz**: Verarbeitung `headcount_forecast_aggregate` in `resources/privacy-processing.json`, `ProcessingMetadataProvider` registriert; keine eigenen persistierten personenbezogenen Daten, daher `PersonalDataProvider`/`PermissionProvider` aktuell begründet nicht anwendbar (siehe `docs/architecture.md`).
- **Lokalisierung**: Sichtbare Texte laufen über Nextcloud-l10n (deutsche Quelltexte markiert mit `t()`/`IL10N::t()`, Kataloge `l10n/en.*` und `l10n/en_GB.*` für Englisch, JS-Adapter `js/l10n.js`); ohne Katalogeintrag greift der deutsche Quelltext. Siehe [Lokalisierungsinventar](docs/l10n-inventory.md).

## Installation und Betrieb

- App im `custom_apps`-Verzeichnis ablegen und in Nextcloud aktivieren (`occ app:enable flz_prognose`); der Pilot legt keine Datenbankstruktur an.
- Deklarierter Support: Nextcloud 33–35. Lizenz: AGPL (siehe `LICENSE`).

## Tests

- PHP: `php tests/run.php` (Struktur-, L10N-Katalog- und Vertragstests).
- JavaScript: `node tests/run-js.mjs` (Syntax-/Smoke-, Lokalisierungs- und Runtime-Verhaltenstests gegen gemockte DOM-Umgebung).

## Dokumentationsindex

- `ROADMAP.md`: offene Arbeit und Entscheidungen (Vormerkung ZM-03).
- `CHANGELOG.md`: abgeschlossene Änderungen.
- `docs/architecture.md`: fachliche und technische Architektur, Daten- und Integrationsgrenzen.
- `docs/l10n-inventory.md`: Lokalisierungsinventar (Quelltexte und Kataloge).
- `docs/manual-acceptance.md`: manuelle Prüfvorschrift.
- `docs/manual/HANDBUCH.md`: Handbuch für Anwenderinnen/Anwender und Administratorinnen/Administratoren (PDF beim Release).
