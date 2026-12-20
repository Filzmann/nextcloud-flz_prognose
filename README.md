# Personalbedarfsprognose

Nextcloud-App `flz_prognose`: Minimal-Pilot für die Vormerkung ZM-03 im systemweiten Zukunftsplan — aggregierte Fehlbedarfsanzeige pro Team und Monat.

## Aktueller Stand (ZM-03-Pilot, ZM-03-Entscheidungen verbindlich seit 2026-12-19)

Die Vormerkung ZM-03 ist entschieden und implementiert (Details und Formeln in [docs/architecture.md](docs/architecture.md)):

- **Seite**: `GET /` rendert Zeitraumwahl, Aggregat-Tabelle und einen sichtbaren Fehlinterpretationsschutz-Hinweis (`PageController::index`, `templates/index.php`, `js/app.js`).
- **API**: `GET /api/prognose?from=JJJJ-MM-TT&to=JJJJ-MM-TT` liefert ausschließlich Aggregate mit exakter Feld-Whitelist (`from, to, timezone, minGroupSize, providerStatus, suppressedCells, interpretationNotice, rows`). Serverseitige Prüfung der Planungsrolle (EB-Gruppe aus flz_organization) via `PlanningAccessService`; ohne Rolle 403.
- **Kennzahlen** pro Team × Kalendermonat: Soll (`plannedShifts`), Ist (`reportedDays`, eindeutige UID-Tage), Fehlbedarf `gap = max(0, Soll − Ist)`, Abdeckungsquote `coverage = round(Ist / Soll, 4)` bzw. `null` bei Soll = 0.
- **Quelle**: read-only über öffentliche V1-Verträge — `PlannedShiftQueryEvent` (flzplaner, Soll), `CapacityQueryEvent` (flz_kapazitaet, Ist), Team-Katalog (flzplaner), Organisations-Snapshot (flz_organization). Fail-closed: fehlende Provider liefern leere Teilergebnisse und erscheinen in `providerStatus` (`organization`, `flzplaner`, `flz_kapazitaet`).
- **Zeitbezug**: Instanz-Zeitzone aus den Nextcloud-Systemeinstellungen (nie Browser-lokal); `from`/`to` inklusive Kalendertage, max. 366 Tage; Abfrage `[from 00:00, to+1 Tag 00:00)` Ortszeit; Default = laufender Kalendermonat; Planungsmonat = Kalendermonat in Ortszeit.
- **Mindestmengen**: k = 5 auf jede Ausgab zelle (Team × Monat) inkl. Restzellen-Unterdrückung pro Monat; unterdrückte Zellen werden als `suppressedCells` gezählt, nie ausgegeben. Der Client rendert zusätzlich nur Zeilen mit `members >= minGroupSize`.
- **Fehlinterpretationsschutz**: `interpretationNotice` in jeder API-Antwort und sichtbarer Disclaimer in der UI — aggregierte Bedarfsprognose ohne Individualbezug, keine Leistungsbewertung, keine Entscheidungsgrundlage für Einzelpersonen. Keine Persistenz, keine Individualdaten, keine Scores/Rankings (AI-Act Anhang III Nr. 4 nicht einschlägig).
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
