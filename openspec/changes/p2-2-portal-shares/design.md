# Design

## Context

Siehe [proposal.md](proposal.md). Der Merker kommt aus `p1-4-customer-share`. Phase 2.

## Goals / Non-Goals

**Goals:**

- Portal zeigt gesendete Share-URLs und sonst nichts aus dem Wiki.

**Non-Goals:**

- Neue Freigabe aus dem Portal, Hilfe-Suche vor dem Ticket (das ist `p2-1-help-search`).

## Decisions

1. Quelle ist der Merker „in einer Antwort gesendet“, nicht jede Zeile in `wiki_links`.
2. Das Portal schreibt nicht in die Wissensbasis.

## Risks / Trade-offs

- [FreeScout-Portal ist nicht im Einsatz] → der Change bleibt liegen. Die Mail aus Phase 1 bleibt der Weg zum Kunden.

## Migration Plan

- Nach `p1-4`, und nur wenn das Portal genutzt wird. Rollback: Portal-Block aus. Shares bleiben.

## Open Questions

Keine.
