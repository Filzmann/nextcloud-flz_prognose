# Filzmann Personalbedarfsprognose

Die Personalbedarfsprognose (Pilot, Vormerkung ZM-03) zeigt pro Team und Kalendermonat
eine aggregierte Bedarfsprognose: Soll (geplante Dienste), Ist (gemeldete Kapazitäten)
und Fehlbedarf — ohne Individualbezug und ohne eigene Datenhaltung.

## Für Anwenderinnen und Anwender

### Prognose-Übersicht (Hauptansicht)

Die Hauptansicht zeigt die Prognose pro Team und Monat mit Abdeckungsquote in Prozent
und Provider-Status der angeschlossenen Apps. Unterdrückte Zellen (Mindestmenge
k = 5 pro Team × Monat) werden gezählt, nie ausgegeben.

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Bedienung

Über den Zeitraum (z. B. 2027-01) wählen Sie den Auswertungszeitraum; die Anzeige
enthält einen sichtbaren Fehlinterpretationsschutz: aggregierte Prognose ohne
Individualbezug, keine Leistungsbewertung, keine Entscheidungsgrundlage für
Einzelpersonen.

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

## Für Administratorinnen und Administratoren

### Einrichtung

Aktivieren Sie die App (Pilot, legt keine Datenbankstruktur an). Zeitbezug ist die
Instanz-Zeitzone aus den Nextcloud-Systemeinstellungen (Fallback UTC), nie die
Browser-Zeitzone.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Demo-Content

`occ flz_prognose:demo:seed` / `occ flz_prognose:demo:cleanup`; zentral
(de-)aktivierbar über `flz_organization`.

### Querverträge zu anderen Apps

- **flzplaner** liefert das Soll über `PlannedShiftQueryEvent` (V1), **flz_kapazitaet**
  das Ist über `CapacityQueryEvent` (V1) — die Prognose ist ohne diese Provider
  fail-closed leer. Es ist ratsam, Prognose, Assistenzplanung und Kapazitätsmeldung
  gemeinsam zu betreiben.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

- `ProductFamilyCapability` (Version 1.0), Produktfamilie `flz`.
- Consumer von `PlannedShiftQueryEvent` (flzplaner) und `CapacityQueryEvent`
  (flz_kapazitaet), jeweils V1; Response-Feld-Whitelist gegen Scores/Rankings;
  `interpretationNotice` in jeder API-Antwort.
- Demo-Content-Vertrag DC-01: `flz_prognose:demo:seed` / `:demo:cleanup`.
- Regeln siehe `docs/contracts/public-v1-registry.md` (Parent).

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
