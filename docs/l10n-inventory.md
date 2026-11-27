# L10N-Inventar – Personalbedarfsprognose (flz_prognose)

Stand: Pilot. Quellsprache ist Deutsch (Suite-Konvention ZM-06); sichtbare
Texte sind mit `t()`/`IL10N::t()` unter der App-ID `flz_prognose` markiert; die
Kataloge `l10n/en.json`/`en.js` und `l10n/en_GB.json`/`en_GB.js` liefern
Englisch. Ohne Katalogeintrag greift der deutsche Quelltext als Fallback; die
Locale kommt aus Nextcloud (`document.documentElement.dataset.locale`,
serverseitig `config.php locale`), fachlicher Fallback `de-DE`.

## Unveränderte Maschinenverträge

- App-ID, Routen, DOM-IDs (`flz-prognose-*`), CSS-Klassen und `data-*`-Attribute
  bleiben sprachunabhängig.
- `ZM-03` und `ROADMAP.md` sind technische Referenzen und werden nicht übersetzt.

## Serverseitig sichtbare Texte

| Bereich | Datei | Quelltexte |
| --- | --- | --- |
| Einstiegsseite | `templates/index.php` | `Personalbedarfsprognose`, `Pilot – noch keine fachlichen Funktionen.`, `Pilot (ZM-03)`, Pilot-Absatz |
| Navigation | `lib/Listener/StandaloneNavigationListener.php` | `Personalbedarfsprognose` |
| App-Metadaten | `appinfo/info.xml` | `name`, `summary`, `description` |

## Clientseitig sichtbare Texte

| Bereich | Datei | Quelltexte |
| --- | --- | --- |
| Statusmeldung | `js/app.js` via `js/l10n.js` (`window.FlzPrognose.l10n.t`) | `Pilot ZM-03 – Personalbedarfsprognose: Seite betriebsbereit, fachliche Funktionen folgen.` |

`tests/Ui/L10nCatalogContractTest.php` erzwingt, dass jeder Quelltext in
jedem Katalog vorhanden ist; `tests/Ui/TemplateLocalizationContractTest.php`
erzwingt die `t()`-Markierung im Template. Neue sichtbare Texte landen nur
markiert in den Katalogen (Rohtext-Gate).
