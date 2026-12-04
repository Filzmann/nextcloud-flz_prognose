# Manuelle Abnahme – Personalbedarfsprognose (flz_prognose)

Version 1.0 – unausgefüllte Prüfvorschrift. Lokale Einträge besitzen keinen Freigabestatus.

## Kopfdaten

| Feld | Eintrag |
| --- | --- |
| App | flz_prognose |
| Version | 1.0 |
| Umgebung | lokales DDEV (nextcloud-dev) |

## Prüfungen

| ID | Prüfung | Ergebnis | Warum/Beleg/Abweichung |
| --- | --- | --- | --- |
| PILOT-01 | App-Seite `GET /apps/flz_prognose/` rendert nach Aktivierung mit sichtbarem Titel „Personalbedarfsprognose“ und Pilot-Hinweis | [ ] | |
| PILOT-02 | Menü: OrgSuite inaktiv → Eintrag „Personalbedarfsprognose“ (Order 89) im App-Menü, kein Duplikat; OrgSuite aktiv → Seite weiterhin direkt erreichbar | [ ] | |
| PILOT-03 | App-Icon (`img/app.svg`) wird im Menü geladen | [ ] | |

## Bedienungsregression (Release-Gate)

Verbindliches Prinzip ab 2026-12-04: „Was funktioniert, darf bleiben“. Vor
jedem Release ist eine nachvollziehbare Auswirkungsanalyse des erlernten
Bedienablaufs zu dokumentieren; unbegründete Bedienungsregressionen oder
fehlende verpflichtende Nachweise blockieren die reguläre Freigabe. Details
stehen im lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and
accessibility contract“).

Dokumentierter Referenzstand bei Einführung (2026-12-04): kein freigegebener Tag vorhanden; Entwicklungsreferenzstand `00d71b5` (HEAD), Nextcloud 35.0.3 (lokale DDEV-Runtime) – als Entwicklungsstand, nicht als freigegeben, kennzeichnen.

Automatisierter semantischer Browser-Smoke (lokales DDEV, synthetischer Testnutzer `flz-smoke`, 2026-12-04, Stand `00d71b5`, Nextcloud 35.0.3, synthetische Daten, keine Pixelvergleiche): NICHT GEPRÜFT – HTTP 404: Pilot-Seite im DDEV-Stand ohne fachlichen Zugang nicht erreichbar. Flow: `tests/js/browser-ddev-smoke.mjs` über `scripts/browser-ddev-smoke.sh` (Parent).

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | |
| Plattformversion (Nextcloud) | |
| Referenzstand freigegeben? | [ ] ja [ ] nein – dann eindeutig als Entwicklungsreferenzstand kennzeichnen, nicht als freigegeben ausgeben |
| Betroffene Rollen | |
| Betroffene Kernabläufe | |


Kernabläufe anhand stabiler semantischer Merkmale prüfen: notwendige Aktionen
auffindbar, Bezeichnungen und Reihenfolge nachvollziehbar, Navigation und
Kernabläufe erhalten, Berechtigungsgrenzen korrekt; bei relevanter Änderung
zusätzlich Tastatur/Fokus, responsive Ansicht, Fehlersituationen und fachliche
Standardwerte. Visuelle Vergleiche nur mit synthetischen Testdaten und nach
bewusster Prüfung. Ergebnis je Kernablauf dokumentieren (bestanden /
fehlgeschlagen / nicht geprüft / nicht betroffen mit Begründung); die
projektspezifischen Statusbegriffe dieses Formulars haben Vorrang.

| ID | Kernablauf | Geprüfte semantische Merkmale | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|
| R1 | PILOT-01: App-Seite `GET /apps/flz_prognose/` rendert nach Aktivierung mit sichtbarem Titel „Personalbedarfsprognose“ und Pilot-Hinweis | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R2 | PILOT-02: Menü: OrgSuite inaktiv → Eintrag „Personalbedarfsprognose“ (Order 89) im App-Menü, kein Duplikat; OrgSuite aktiv → Seite weiterhin direkt erreichbar | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R3 | PILOT-03: App-Icon (`img/app.svg`) wird im Menü geladen | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
