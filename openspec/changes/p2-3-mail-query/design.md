# Design

## Context

Siehe [proposal.md](proposal.md). Die Trefferliste und das Öffnen bleiben `p1-2-ticket-sidebar`. Dieser Change ändert nur, woraus die automatische Anfrage besteht, sobald ein Endpunkt da ist.

## Goals / Non-Goals

**Goals:**

- Ein Modellaufruf je Kundenmail, Suchbegriffe gespeichert, Hintergrundsuche ohne zweiten Aufruf.

**Non-Goals:**

- Antwortvorschlag an den Kunden, zweiter Modellaufruf beim Öffnen, Vektor-Datenbank.

## Decisions

1. Die Suchbegriffe hängen an der Kundenmail und am Team, weil jedes Team eigene Treffer speichert. Dieselbe Mail sucht dasselbe Team weiterhin nur einmal.
2. Die Hintergrundsuche wiederholt die gespeicherten Begriffe. Ein neues Dokument in der Wissensbasis kann die Liste deshalb ändern, ohne das Modell noch einmal zu fragen.
3. „Wiki fragen“ benutzt weiter die abgeschickte Frage, nicht die Begriffe vom Maileingang.

## Risks / Trade-offs

- [Das Modell liefert untaugliche Begriffe] → die Trefferliste kann leerer sein als die rohe Volltextsuche. Der Agent hat das Suchfeld.

## Migration Plan

- Nach `p1-5`, und nur wenn diese Erweiterung ausdrücklich angewendet wird. Rollback: Change nicht anwenden, der Maileingang sucht wieder ohne Modell.

## Open Questions

Keine.
