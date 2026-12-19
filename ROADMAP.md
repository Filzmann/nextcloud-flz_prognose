# Roadmap

## Entschieden: ZM-03 (2026-12-19)

Die ZM-03-Entscheidungen sind verbindlich festgelegt und implementiert: Kennzahlen
(Soll/Ist/Fehlbedarf/Abdeckungsquote mit exakten Formeln), Quelle (öffentliche
V1-Verträge, fail-closed), Zeitbezug (Instanz-Zeitzone, inklusive Kalendertage,
max. 366 Tage), Mindestmengen (k = 5 auf jede Ausgab zelle inkl. Restzellen-
Unterdrückung) und Fehlinterpretationsschutz (interpretationNotice in API und
Disclaimer in der UI). Siehe `docs/architecture.md`, README und CHANGELOG.

Harte Grenzen bleiben verbindlich: keine Leistungs- oder Vermittlungsscores,
Rankings, Blacklists, Diagnosen, individuellen Ausfallprognosen oder automatischen
Personalentscheidungen.

## Offene Arbeit

- Aufnahme in den FLZ-Suite-Bereich von orgsuite (`SuiteTargetCatalog`) ist eine gesondert zu beauftragende Cross-App-Änderung.
- L10N (ZM-06): manuelle Browserabnahme der Einstiegsseite inkl. Disclaimer und Abdeckungsquote in beiden Locales (de, en); jeder neue sichtbare Text landet vorab markiert in `l10n/en.*`/`l10n/en_GB.*` (Rohtext-Gate, siehe `docs/l10n-inventory.md`).
- Manuelle Abnahme der k>=5-Unterdrückung und des Disclaimers im DDEV (siehe `docs/manual-acceptance.md`).
- Bei jeder Scopeänderung: Datenschutz-Entscheidungen (Provider-Anwendbarkeit, Empfängerkreis, Rechtsgrundlage) neu bewerten, bevor personenbezogene Fachverarbeitung erweitert wird.
