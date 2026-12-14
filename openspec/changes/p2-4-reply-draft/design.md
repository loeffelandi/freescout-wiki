# Design

## Context

Siehe [proposal.md](proposal.md). Die Treffer kommen aus der gespeicherten Suche. Der Endpunkt ist derselbe wie bei „Wiki fragen“.

## Goals / Non-Goals

**Goals:**

- Ein Vorschlag in der Kundenantwort, nur aus Treffern, vom Agenten gesendet.

**Non-Goals:**

- Automatisches Senden, Shares, interne Dokument-URLs, Ersetzen eines vom Agenten geänderten Textes.

## Decisions

1. Der Vorschlag entsteht, wenn die Treffer der letzten Kundenmail gespeichert sind. Er hängt an dieser Mail.
2. Die Wiki-Antwort und der Vorschlag sind zwei Texte. Nur der Vorschlag steht in der Kundenantwort.
3. Bearbeitet heißt: der Text im Antwortfeld weicht vom zuletzt gesetzten Vorschlag ab. Dann fasst die Hintergrundsuche ihn nicht an.

## Risks / Trade-offs

- [Das Modell schreibt über die Treffer hinaus] → die Anweisung verlangt, ohne Treffer keinen Vorschlag zu erzeugen und keine interne URL einzusetzen. Der Agent liest den Text vor dem Senden.

## Migration Plan

- Nach `p1-5`, unabhängig von `p2-3-mail-query`. Rollback: Change nicht anwenden, die Kundenantwort bleibt leer.

## Open Questions

Keine.
