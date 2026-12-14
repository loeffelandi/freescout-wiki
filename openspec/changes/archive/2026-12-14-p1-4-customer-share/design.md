# Design

## Context

Siehe [proposal.md](proposal.md). ADR 8, ADR 10 und ADR 13. Outline 1.13.0: `shares.create` nimmt `published`, `allowIndexing`, `expiresAt` und `includeChildDocuments`. `findOrCreate` liefert für dasselbe Dokument denselben Share.

## Goals / Non-Goals

**Goals:**

- Vorhandenen Share unverändert senden. Neue Freigabe nur nach Warnung, 1 bis 7 Tage, ohne Index, ohne Unterdokumente.

**Non-Goals:**

- Indexierung oder Ablauf eines schon öffentlichen Shares ändern. Automatisch mailen.
- Deep-Link `#wiki-doc/…` in der Kundenantwort (bleibt Notiz-only aus `p1-8`).

## Decisions

1. Aktiv heißt veröffentlicht und nicht abgelaufen.
2. Neu: ein `shares.create` mit `published: true`, `allowIndexing: false`, `includeChildDocuments: false`, `expiresAt`.
3. Nach Ablauf schreibt die Bestätigung denselben Share fort. Vor Ablauf wird er nicht angefasst.
4. Der Merker entsteht beim Speichern der Kundenantwort, nicht beim Einfügen in den Editor.
5. Editor-Einstieg: In der Kundenantwort zeigt `p1-8` den Wiki-Knopf wieder. Einfügen läuft über dieselbe Share-Pipeline wie Sidebar „An Kunden senden“ (vorhandene URL oder Warnung + Anlegen), Ergebnis ist die öffentliche Share-URL im Antwort-Editor.

## Risks / Trade-offs

- [Ein öffentlicher Share ist indexierbar] → er geht trotzdem hinaus. Das ist die Entscheidung in ADR 13.
- [Zwei Kunden, ein Link] → Outline kennt nur einen Share pro Dokument und Schlüssel.

## Migration Plan

- Nach `p1-2`. Rollback: Button aus. Bereits erzeugte Shares bleiben in Outline.

## Open Questions

Keine.
