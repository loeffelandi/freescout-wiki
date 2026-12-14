# Design

## Context

Siehe [proposal.md](proposal.md). ADR 3 und ADR 4. Die Community-Ausgabe von Outline hat keine KI-Antwort. Der MCP sucht nur im Volltext.

## Goals / Non-Goals

**Goals:**

- Optionaler Endpunkt. Kurze Suchbegriffe, dann Antwort nur aus den Treffern.

**Non-Goals:**

- Vektor-Datenbank, Outline-MCP, Aufruf des FreeScout-AI-Moduls, Antwort an den Kunden, Modellhilfe für die automatische Suche, Antwortvorschlag in der Kundenantwort.

## Decisions

1. Zwei Modell-Schritte, beide nur nach dem Abschicken der Frage und beide überspringbar durch das Weglassen des Endpunkts: Suchbegriffe, dann Antwort. Maileingang und Hintergrundsuche rufen das Modell nicht auf.
2. Die Relevanz der Treffer bleibt die der Volltextsuche.
3. Der Endpunkt liegt in den Modul-Einstellungen, nicht im Team.

## Risks / Trade-offs

- [Das Modell ergänzt trotzdem] → die Anweisung verlangt, bei leerer Suche zu sagen, dass nichts gefunden wurde. Die Quellen stehen neben der Antwort.

## Migration Plan

- Nach `p1-2`. Ohne Endpunkt ändert sich die Sidebar nicht. Rollback: Endpunkt leeren.

## Open Questions

Keine.
