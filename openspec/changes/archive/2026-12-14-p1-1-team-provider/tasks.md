# Tasks

## 1. Provider

- [x] 1.1 Modulgerüst anlegen und prüfen, dass FreeScout es als Modul erkennt
- [x] 1.2 Schnittstelle und Outline-Provider bauen. Mit einem Fake-Provider prüfen, dass der Kern den Outline-Client nicht importiert
- [x] 1.3 HTTPS-Aufrufe mit Team-Schlüssel und Admin-Schlüssel nur für die Gruppenliste per Mock prüfen

## 2. Team

- [x] 2.1 Maske am Team für Provider, Gruppe und Schlüssel bauen. Unvollständiges Speichern ablehnen. Fehlt ein Hook, dieselbe Maske über eine Team-Auswahl
- [x] 2.2 Schlüssel nach Mitgliedschaft auflösen und die Szenarien ein Team, zwei Teams, ein ausgefallener Schlüssel und kein Team per Test belegen
- [x] 2.3 Prüfen, dass keine Antwort an den Browser einen API-Schlüssel enthält

## Workflow follow-up

- Erst `p1-2-ticket-sidebar` anwenden, wenn dieser Change archiviert ist.
