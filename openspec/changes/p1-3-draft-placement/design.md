# Design

## Context

Siehe [proposal.md](proposal.md). ADR 12 löst ADR 9 ab.

## Goals / Non-Goals

**Goals:**

- Modus fest oder frei an der Team-Zeile. Anlegen über den Provider, unveröffentlicht.

**Non-Goals:**

- Veröffentlichen des Entwurfs. Das bleibt in der Wissensbasis.

## Decisions

1. Fest übergibt die gespeicherte Stelle. Frei lädt den Baum über den Provider und filtert auf Schreibrecht.
2. Mehrere Teams: der Agent wählt das Team, der Entwurf benutzt nur dessen Schlüssel.
3. Outline: `documents.create` mit `publish: false`. Titel vorher auf 100 Zeichen kürzen.

## Risks / Trade-offs

- [Stelle wird in der Wissensbasis gelöscht] → Anlegen schlägt fehl und die Sidebar nennt den Fehler. Der Modus bleibt.

## Migration Plan

- Nach `p1-2`. Bestehende Teams brauchen den Modus, bevor Entwürfe gehen. Rollback: Button aus, Entwürfe in der Wissensbasis bleiben.

## Open Questions

Keine.
