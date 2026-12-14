# Design

## Context

Siehe [proposal.md](proposal.md). Phase 2, nach `p1-5-wiki-ask`. Die Hilfe-Verbindung ist ein weiterer Provider-Aufruf, kein zweites Modul.

## Goals / Non-Goals

**Goals:**

- Suche vor dem Ticket nur mit dem Hilfe-Schlüssel.

**Non-Goals:**

- Automatische Antwort-Mail, neue Shares, Mischen mit Team-Treffern.

## Decisions

1. Die Hilfe-Verbindung liegt in den Instanz-Einstellungen, nicht am Team.
2. Der Provider erhält den Hilfe-Schlüssel und die Sammlungs-ID. Der Kern filtert nicht nachträglich aus Team-Treffern.
3. Die Oberfläche ist eine Suche, bevor FreeScout ein Gespräch anlegt. Die genaue Seite wird beim Anwenden an das vorhandene Portal gelegt. Das Verhalten bleibt die Suche aus dieser Spec.

## Risks / Trade-offs

- [Der Hilfe-Schlüssel wird in weitere Sammlungen gelegt] → die öffentliche Suche zeigt mehr. Das Modul prüft die Mitgliedschaft nicht nach.

## Migration Plan

- Nicht mit Phase 1 ausrollen. Rollback: Hilfe-Schlüssel leeren, die Suche vor dem Ticket verschwindet.

## Open Questions

Keine, die diese Spec ändern. Die konkrete Portal-Seite wird beim Anwenden festgelegt.
