# Architektur – Personalbedarfsprognose (flz_prognose)

## Stand

Pilot für die Vormerkung ZM-03 im systemweiten Zukunftsplan. Die App besitzt keine fachliche Logik, keine Datenbank und keine Schreibendpunkte; die einzige Route ist die lesende Einstiegsseite `GET /`.

## Runtime- und Navigationsvertrag

- Kategorie A ohne gemeinsame Laufzeitabhängigkeit (ADR 0001): kein LocalBase, keine Abhängigkeit zu flz_organization. `StandaloneNavigationListener` (LoadAdditionalEntriesEvent, Order 88) ist eine dünne Subklasse des Kategorie-A-Moduls `SuiteNavigation` aus dem app-lokalen Vendor-Bundle `flz_shared` 0.5.0 (`OCA\FlzPrognose\Vendor\Filzmann\Shared\SuiteNavigation`; Bundle-Autoloader in `Application::__construct` und `tests/bootstrap.php`, `.gitignore` mit `/vendor/*` + `flz-shared`-Negationen) und registriert den Menüeintrag „Personalbedarfsprognose“ (Route `flz_prognose.page.index`), wenn OrgSuite nicht aktiv ist oder der öffentliche `SuiteMenuCapability`-Vertrag (orgsuite, verbindliche Fallback-Regel Simon 2026-12-01) `menu_enabled === false` oder `menu_apps.flz` ohne die eigene App-ID meldet; keine statische `<navigations>`-Deklaration in `info.xml`. Gelesen wird die Capability ausschließlich über den Vendor-`SuiteMenuReader` von der öffentlichen OCP-Capabilities-API (`OCP\Capabilities\ICapabilitiesManager`, Schnittstelle `OCP\INavigationManager` mit `TYPE_APPS === 'link'`); private Nextcloud-APIs (z. B. der private CapabilitiesManager oder `OCP\Navigation\INavigationManager`) werden nicht verwendet. Fehlende oder fehlerhafte Capability (alte OrgSuite) ist ein gültiger Standalone-Zustand und lässt den eigenen Eintrag weg. Navigation erteilt keine Rechte.
- Controller bleiben dünn: `PageController::index` liefert ausschließlich ein `TemplateResponse`.
- Assets: `css/app.css`, `js/app.js`, `img/app.svg`; Standard-Layout wie alle FLZ-Apps mit `orgsuite-host`-Quermenü im Template und deckendem App-Hintergrund (`background: var(--color-main-background)`, volle Breite).
- Lokalisierung (JS): Der l10n-Adapter kommt als Kategorie-A-Modul aus dem flz_shared-Browser-Bundle (`js/shared/l10n.js`, Lock `js/shared/flz-shared.lock.json`, `window.OCA.FlzPrognose.Shared.l10n`); das App-Global `window.FlzPrognose.l10n` bleibt bewahrt, `js/app.js` konsumiert es unverändert. Die app-lokale Kopie `js/l10n.js` entfällt.

## Daten und Datenschutz

- Der aktuelle Pilot rendert ausschließlich die statische Einstiegsseite und deren Navigation. Er führt keine fachliche personenbezogene Verarbeitung aus und besitzt keine eigenen persistierten personenbezogenen Daten, AppConfig-Werte mit Personenbezug, Dateien, Shares oder Exporte. `PersonalDataProvider` und `PermissionProvider` sind aktuell nicht anwendbar. `ProcessingMetadataProvider` ist für den aktuellen Umfang nicht anwendbar. Deshalb gibt es aktuell keinen `resources/privacy-processing.json`; das Fehlen der Datei allein begründet keine Nichtanwendbarkeit. Die Entscheidung gilt nur für diesen Pilotumfang und wird bei jeder Scopeänderung neu bewertet. Vor der ersten personenbezogenen Fachverarbeitung werden deren app-lokaler Processing-Katalog und die anwendbaren Provider samt Retention-, Drittpersonen- und Testaufgaben geführt.
- Es gibt keine SQL-, Reflection-, Datei-, AppConfig- oder Migrator-Fallbacks für fehlende Provider.

## Cross-App-Grenzen

- Keine direkten Zugriffe auf Tabellen, Controller, interne Klassen, Assets oder Dateipfade anderer Apps. Optionale Integrationen erfolgen später ausschließlich über kleine öffentliche, versionierte Event-Verträge; ein fehlender Provider ist ein gültiger Standalone-Zustand und erteilt keine Rechte.
