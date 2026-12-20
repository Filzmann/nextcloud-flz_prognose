# L10N-Inventar – Personalbedarfsprognose (flz_prognose)

Stand: ZM-03-Pilot mit Aggregat-Anzeige (entschieden 2026-12-19). Quellsprache
ist Deutsch (Suite-Konvention ZM-06); sichtbare Texte sind mit `t()`/`IL10N::t()`
unter der App-ID `flz_prognose` markiert; die Kataloge `l10n/en.json`/`en.js` und
`l10n/en_GB.json`/`en_GB.js` liefern Englisch (`de`/`de_DE` identité). Ohne
Katalogeintrag greift der deutsche Quelltext als Fallback; die Locale kommt aus
Nextcloud (`document.documentElement.dataset.locale`, serverseitig `config.php
locale`), fachlicher Fallback `de-DE`.

## Unveränderte Maschinenverträge

- App-ID, Routen, DOM-IDs (`flz-prognose-*`), CSS-Klassen und `data-*`-Attribute
  bleiben sprachunabhängig.
- `ZM-03` und `ROADMAP.md` sind technische Referenzen und werden nicht übersetzt.

## Serverseitig sichtbare Texte

| Bereich | Datei | Quelltexte (Auswahl) |
| --- | --- | --- |
| Einstiegsseite | `templates/index.php` + `templates/partials/frontend/*.php` | `Personalbedarfsprognose`, `Pilot ZM-03 – aggregierter Fehlbedarf pro Team und Monat (k >= 5).`, `Fehlbedarf (aggregiert)`, `Zeitraum wählen`, `Von`, `Bis`, `Aktualisieren`, Tabellenköpfe inkl. `Abdeckungsquote`, `Keine aggregierten Daten im gewählten Zeitraum.`, Disclaimer `Aggregierte Bedarfsprognose ohne Individualbezug: keine Leistungsbewertung, keine Entscheidungsgrundlage für Einzelpersonen.` |
| API-Fehler/-Hinweise | `lib/Service/HeadcountForecastService.php`, `lib/Service/PlanningAccessService.php` via `IL10N` | `interpretationNotice` (Disclaimer), `Der Zeitraum ist invertiert.`, `Der Zeitraum darf höchstens ein Jahr umfassen.`, `Ungültiges Datum für {field} …`, EB-/Organisations-Fehlermeldungen |
| Navigation | `lib/Listener/StandaloneNavigationListener.php` | `Personalbedarfsprognose` |
| App-Metadaten | `appinfo/info.xml` | `name`, `summary`, `description` |
| Demo-Bereich (DC-01) | `lib/Controller/DemoAdminController.php`, `lib/Command/*`, `templates/partials/frontend/demo-section.php` | Demo-Texte (unverändert) |

## Clientseitig sichtbare Texte

| Bereich | Datei | Quelltexte (Auswahl) |
| --- | --- | --- |
| Status/Tabelle | `js/app.js` via `js/shared/l10n.js` (`window.FlzPrognose.l10n.t`) | `Laden …`, `Aggregierte Kennzahlen — keine Individualdaten.`, `Fehler beim Laden der Prognose.`, `Provider-Status: Organisation {organization}, flzplaner {planer}, flz_kapazitaet {capacity}.`, `Zellen unter der Mindestgröße von {min} Mitgliedern wurden unterdrückt: {count}.` (der Disclaimer-Text kommt aus der API, `interpretationNotice`) |

`tests/Ui/L10nCatalogContractTest.php` erzwingt, dass jeder markierte Quelltext in
jedem Katalog (`en`, `en_GB`, `de`, `de_DE`) vorhanden ist;
`tests/Ui/TemplateLocalizationContractTest.php` erzwingt die `t()`-Markierung im
zusammengesetzten Template und das Rohtext-Gate (keine sichtbaren Texte außerhalb
von `t()`). Neue sichtbare Texte landen nur markiert in den Katalogen.
