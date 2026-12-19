# Architektur – Personalbedarfsprognose (flz_prognose)

## Stand

Pilot für die Vormerkung ZM-03 im systemweiten Zukunftsplan. Die App besitzt keine
Datenbank und keine fachlichen Schreibendpunkte; die einzige fachliche Funktion ist
die read-only Aggregat-Anzeige `GET /api/prognose` mit Einstiegsseite `GET /`.
Die ZM-03-Entscheidungen (Kennzahlen, Quelle, Zeitbezug, Mindestmengen,
Fehlinterpretationsschutz) sind am 2026-12-19 verbindlich festgelegt und in diesem
Dokument sowie in README/ROADMAP/CHANGELOG dokumentiert.

## Verbindliche ZM-03-Entscheidungen (2026-12-19)

Harte Grenze (systemweiter Zukunftsplan, unverändert): keine Leistungs- oder
Vermittlungsscores, Rankings, Blacklists, Diagnosen, individuellen Ausfallprognosen
oder automatischen Personalentscheidungen. Die App gibt ausschließlich Aggregate
mit k >= 5 aus.

### 1. Kennzahlen (pro Team × Kalendermonat)

| Feld | Definition | Formel |
| --- | --- | --- |
| `members` | Teamgröße n = Anzahl eindeutiger UIDs im Team-Katalog (flzplaner V1); dient ausschließlich der k-Schwelle | count(unique uids) |
| `plannedShifts` (Soll) | aktive geplante Schicht-Slots des Teams im Planungsmonat aus `PlannedShiftQueryEvent` V1 | Summe `PlannedShiftSummary.plannedShifts` |
| `reportedDays` (Ist) | eindeutige (UID, Kalendertag)-Paare mit Kapazitätsmeldung im Monat aus `CapacityQueryEvent` V1; pro Person und Tag höchstens 1, unabhängig von Einschränkung/Notiz | count(distinct uid, day) |
| `gap` (Fehlbedarf) | ungedeckter Soll-Anteil; Modelleinheit Schicht-Äquivalente (Annahme: ein gemeldeter Kapazitätstag deckt eine Schicht) | `max(0, Soll − Ist)` |
| `coverage` (Abdeckungsquote) | Ist-Anteil am Soll, gerundet auf 4 Nachkommastellen; bei Soll = 0 undefiniert (`null`, nie als 100 % oder unendlich ausgegeben) | `round(Ist / Soll, 4)` für Soll > 0, sonst `null` |

Response-Whitelist (serverseitig erzwungen, Vertragstest
`tests/Service/ForecastZm03ContractTest.php`): Top-Level exakt
`from, to, timezone, minGroupSize, providerStatus, suppressedCells,
interpretationNotice, rows`; jede Zeile exakt
`teamCode, month, members, plannedShifts, reportedDays, gap, coverage`.
Keine weiteren Felder — insbesondere keine Scores, Rankings, Diagnosen oder
Individualdaten.

### 2. Quelle und Fallback bei fehlenden Providern

- Soll: `PlannedShiftQueryEvent` V1 (flzplaner), dispatch mit Teamliste und
  Abfrageintervall (siehe Zeitbezug).
- Ist: `CapacityQueryEvent` V1 (flz_kapazitaet), dispatch mit der UID-Liste aller
  Teammitglieder; Aggregation auf eindeutige UID-Tage erfolgt lokal im Speicher.
- Teamgrößen und Bereichsschlüssel: Team-Katalog (`AcuteShiftCatalogProvider`,
  flzplaner V1) über `PlanerTeamGateway`; Organisations-Snapshot
  (`OrganizationSnapshotService`, flz_organization V1) über
  `OrganizationSnapshotGateway`.
- Fail-closed: fehlende/inkompatible Provider liefern leere Teilergebnisse mit
  Status `MISSING` / `INCOMPATIBLE` / `UNAVAILABLE` / `INVALID` in `providerStatus`
  (Schlüssel `organization`, `flzplaner`, `flz_kapazitaet`). Ist der Organisations-
  Snapshot nicht `AVAILABLE`, verweigert `PlanningAccessService` den Zugriff (403).
  Fehlende Provider werden nie durch SQL-, Reflection-, Datei-, AppConfig- oder
  Migrator-Fallbacks ersetzt und erteilen nie Rechte.

### 3. Zeitbezug

- Fachliche Zeitzone ist immer die in den Nextcloud-Systemeinstellungen hinterlegte
  Instanz-Zeitzone (`IConfig::getSystemValueString('timezone', 'UTC')`, Fallback UTC
  bei leerem/ungültigem Wert; `InstanceTimezone`), nie Browser-lokal und nie
  app-lokal hartkodiert. Das Response-Feld `timezone` weist sie aus.
- `from`/`to` sind inklusive Kalendertage (`JJJJ-MM-TT`); der Zeitraum umfasst höchstens
  366 Kalendertage (inkl. beider Endtage, also ein Schaltjahr). Das Abfrageintervall
  an die Provider ist `[from 00:00, to+1 Tag 00:00)` in Ortszeit (end-exklusiv).
- Planungsmonat = Kalendermonat `JJJJ-MM` in Ortszeit; bei Kapazitätstagen ist der
  Tag bereits ein lokaler Kalendertag (Monat = `substr(day, 0, 7)`). Monate, die den
  gewählten Zeitraum nur schneiden, werden vollständig geliefert und ausgewiesen.
- Ohne `from`/`to` ist der Default der laufende Kalendermonat in der Instanz-Zeitzone.
- Rundung: from/to auf Kalendertag (reine Datumsangabe), Fehlbedarf ganzzahlig,
  Abdeckungsquote auf 4 Nachkommastellen gerundet.

### 4. Mindestmengen (k = 5)

- `MIN_GROUP_SIZE = 5` greift serverseitig auf jede Ausgab zelle (Team × Monat):
  Eine Zeile wird nur ausgegeben, wenn die Teamgröße n >= 5 ist. k bezieht sich auf
  die Personenzahl, nicht auf Kennzahlwerte.
- Restzellen-Unterdrückung (komplementär, pro Monat): Hat ein Monat genau eine
  k-unterdrückte Zelle und mindestens eine sichtbare, wird die größte sichtbare
  Zelle des Monats (Sortierung: Soll absteigend, dann Ist absteigend, dann Team-Code)
  zusätzlich unterdrückt, damit aus einer bekannten Monatssumme nicht auf die
  unterdrückte Einzelzelle geschlossen werden kann. Es werden keine Summenzeilen
  ausgegeben; die Regel ist Defense-in-Depth.
- Alle unterdrückten Zellen (k + Restzellen) werden als `suppressedCells` gezählt
  und in der UI als Hinweis ausgegeben, nie jedoch deren Inhalte.
- Anzeige: Der Client rendert zusätzlich nur Zeilen mit `members >= minGroupSize`
  (Defense-in-Depth; die serverseitige Prüfung bleibt maßgeblich).

### 5. Fehlinterpretationsschutz

- API: jedes Prognose-Response enthält `interpretationNotice` (lokalisiert über
  `IL10N`, deutscher Quelltext): „Aggregierte Bedarfsprognose ohne Individualbezug:
  keine Leistungsbewertung, keine Entscheidungsgrundlage für Einzelpersonen.“
- UI: Disclaimer-Partial (`templates/partials/frontend/disclaimer.php`,
  `role="note"`) wird serverseitig gerendert und vom JS aus `interpretationNotice`
  befüllt; die Statuszeile weist „Aggregierte Kennzahlen — keine Individualdaten“ aus.
- Die Response-Whitelist (siehe Kennzahlen) stellt technisch sicher, dass keine
  Felder für Scores, Rankings, Blacklists, Diagnosen oder Individualprognosen
  hinzukommen können.

## Runtime- und Navigationsvertrag

- Kategorie A ohne gemeinsame Laufzeitabhängigkeit (ADR 0001): kein LocalBase, keine Abhängigkeit zu flz_organization. Bewusst lokaler, OCP-only `StandaloneNavigationListener` (LoadAdditionalEntriesEvent, Order 89) registriert den Menüeintrag „Personalbedarfsprognose“, solange OrgSuite nicht aktiv ist; keine statische `<navigations>`-Deklaration in `info.xml`. Navigation erteilt keine Rechte.
- Controller bleiben dünn: `PageController::index` liefert ausschließlich ein `TemplateResponse`; `ApiController::forecast` prüft serverseitig die Planungsrolle und delegiert an `HeadcountForecastService`.
- Assets: `css/app.css`, `js/app.js`, `img/app.svg`; Standard-Layout wie alle FLZ-Apps mit `orgsuite-host`-Quermenü im Template und deckendem App-Hintergrund (`background: var(--color-main-background)`, volle Breite).

## Rechte und Schreibzugriffe

- Deny by default: Seite `GET /` und Prognose-API `GET /api/prognose`
  (`NoAdminRequired`, `NoCSRFRequired` — read-only GET; CSRF ist nur an den
  schreibenden Demo-Admin-Endpunkten `POST /api/admin/demo-pack/*` erforderlich,
  zusammen mit Admin-Prüfung und ausdrücklicher Bestätigung). Die API prüft
  serverseitig die Planungsrolle (EB-Gruppe aus dem flz_organization-Snapshot)
  über `PlanningAccessService::assertPlanningRole()`; ohne Rolle 403.
- UI-Sichtbarkeit erteilt niemals Rechte.

## Daten und Datenschutz

- Personenbezogene Daten (ZM-03-Pilot, aggregiert): read-only über öffentliche
  V1-Verträge (siehe Quelle); ausschließlich Aggregate mit k >= 5; keine Persistenz
  (Berechnung pro Aufruf, keine Tabellen/Dateien/Caches). `resources/privacy-processing.json`
  führt die Verarbeitung `headcount_forecast_aggregate`; `ProcessingMetadataProvider`
  ist registriert (`PrognoseProviderListener`). `PersonalDataProvider` und
  `PermissionProvider` sind für den aktuellen Pilotumfang begründet nicht anwendbar
  (keine eigene Persistenz personenbezogener Daten, keine eigenen Fachberechtigungen —
  Rechte kommen aus der org-kanonischen EB-Gruppe); diese Entscheidung wird bei jeder
  Scopeänderung neu bewertet.
- Es gibt keine SQL-, Reflection-, Datei-, AppConfig- oder Migrator-Fallbacks für fehlende Provider.

## Cross-App-Grenzen

- Keine direkten Zugriffe auf Tabellen, Controller, interne Klassen, Assets oder Dateipfade anderer Apps. Optionale Integrationen erfolgen ausschließlich über kleine öffentliche, versionierte Event-Verträge (V1); ein fehlender Provider ist ein gültiger Standalone-Zustand und erteilt keine Rechte.
