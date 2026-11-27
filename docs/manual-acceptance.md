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
