# 2. Ein Service-Account pro Team

Date: 2026-12-14

## Status

Accepted

Baut auf [1. Record architecture decisions](0001-record-architecture-decisions.md)

## Kontext

Outline-Gruppen geben Dokumente frei. FreeScout-Teams gruppieren Agenten. Die API sucht als der Benutzer des Schlüssels. Einen Aufruf „suche als Gruppe“ gibt es nicht.

## Entscheidung

Pro FreeScout-Team gibt es einen Outline-Benutzer, der nur in der zugeordneten Gruppe Mitglied ist. Seinen API-Schlüssel trägt der Admin am Team ein. Agenten dieses Teams suchen, lesen, legen an und teilen mit diesem Schlüssel.

Verworfen:

- Ein globaler Service-Account, den FreeScout nach Collection-IDs filtert. Der Filter wäre unser Code. Derselbe Schlüssel könnte jedes Dokument lesen, sobald eine Anfrage die falsche ID mitschickt.
- Ein persönlicher Outline-Login pro Agent. Die Mitgliedschaft soll am FreeScout-Team hängen.

Was die Oberfläche daraus macht, steht in der OpenSpec `team-wiki-access`.

## Konsequenzen

- Die Dokumentrechte bleiben die Gruppenrechte in Outline.
- Wer zum Team gehört, bleibt eine FreeScout-Frage.
- Ein Admin-Schlüssel füllt nur die Gruppenliste.
- Liegt der Service-Account später in weiteren Outline-Gruppen, sieht das Team mehr. Das Modul prüft das nicht nach.
