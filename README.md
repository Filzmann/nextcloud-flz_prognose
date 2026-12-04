# Personalbedarfsprognose

Nextcloud-App `flz_prognose`: Pilot für die Vormerkung ZM-03 im systemweiten Zukunftsplan. Die App stellt aktuell nur eine Einstiegsseite bereit; fachliche Funktionen folgen erst nach den in `ROADMAP.md` aufgeführten Entscheidungen.

## Aktueller Stand (Pilot)

- **Seite**: `GET /` rendert eine Pilot-Seite mit Status-Hinweis (`PageController::index`, `templates/index.php`).
- **Menü**: Die App gehört zur Org-Suite (FLZ), nicht zu BR. Der Standalone-Navigationseintrag konsumiert das zentrale Modul `SuiteNavigation` aus dem app-lokalen Vendor-Bundle `flz_shared` 0.5.0 (`vendor/flz-shared`, Suite `flz`, Order 88): `StandaloneNavigationListener` ist eine dünne Subklasse des Vendor-Listeners und registriert den Eintrag „Personalbedarfsprognose“ (Route `flz_prognose.page.index`), wenn OrgSuite nicht aktiv ist bzw. der öffentliche `SuiteMenuCapability`-Vertrag `menu_enabled === false` oder `menu_apps.flz` ohne die eigene App-ID meldet; keine statische `<navigations>`-Deklaration in `info.xml`. Navigation erteilt keine Rechte.
- **Datenschutz**: Keine eigenen persistierten personenbezogenen Daten; `PersonalDataProvider`/`PermissionProvider` sind aktuell begründet nicht anwendbar (siehe `docs/architecture.md`).
- **Lokalisierung**: Sichtbare Texte laufen über Nextcloud-l10n (deutsche Quelltexte markiert mit `t()`/`IL10N::t()`, Kataloge `l10n/en.*` und `l10n/en_GB.*` für Englisch, JS-Adapter `js/shared/l10n.js` aus dem flz_shared-Browser-Bundle mit dem bewahrten App-Global `window.FlzPrognose.l10n`); ohne Katalogeintrag greift der deutsche Quelltext. Siehe [Lokalisierungsinventar](docs/l10n-inventory.md).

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
