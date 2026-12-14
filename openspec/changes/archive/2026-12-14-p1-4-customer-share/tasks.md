# Tasks

## 1. Vorhandenen Link senden

- [x] 1.1 Aktiven Share unverändert in die Antwort setzen, inklusive indexierbarer Shares. Abgelaufene Shares nicht als aktiv behandeln
- [x] 1.2 Interne URL und das Teilen einer Sammlung ablehnen

## 2. Neu freigeben

- [x] 2.1 Warnung, Dauer 1 bis 7 mit Vorbelegung 7, Ablehnung von 0 und 8, Abbruch ohne Veröffentlichung per Test belegen
- [x] 2.2 Neuen Share ohne Index und ohne Unterdokumente anlegen. Nach Ablauf denselben Share fortschreiben und keine zweite URL erzeugen
- [x] 2.3 Anlegen ausblenden, wenn das Teilen fehlt, einen vorhandenen aktiven Share trotzdem senden
- [x] 2.4 Den Merker erst setzen, wenn die Kundenantwort gespeichert ist, und nicht, wenn sie verworfen wird

## 3. Editor-Einstieg (Anpassung zu p1-8)

- [x] 3.1 Wiki-Knopf in der Kundenantwort wieder anzeigen (`is_note` leer/`0`)
- [x] 3.2 Einfügen aus dem Editor-Modal in der Antwort über die Share-Pipeline (vorhandener Share oder Warnung + Anlegen); Deep-Link `#wiki-doc/…` dort ablehnen
- [x] 3.3 Notiz-Pfad aus `p1-8` unverändert lassen (Deep-Link nur in der internen Notiz)

## Workflow follow-up

- Phase 2 ändert diese Regeln nicht. `p2-1` und `p2-2` kommen später.
