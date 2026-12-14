# Design

## Context

Siehe [proposal.md](proposal.md). Schlüssel und Provider kommen aus `p1-1-team-provider`. ADR 5 und ADR 7.

## Goals / Non-Goals

**Goals:**

- Sidebar, Volltext, Lesen, `wiki_links`, interne Notiz mit Titel.

**Non-Goals:**

- Entwurf, Share, KI, Rückverweis im Dokument.

## Decisions

1. Die Sidebar hängt an `conversation.after_prev_convs`. Die Suche startet, wenn FreeScout die Kundenmail speichert, nicht erst beim Öffnen.
2. Gespeichert wird je Team, das einen Schlüssel hat und von dem ein Mitglied das Ticket sehen darf. Angezeigt wird nur die Vereinigung der Teams des Agenten.
3. Suchanfrage wird lokal aus Betreff und dieser Mail gebaut. Signatur und Zitat fallen vorher weg. Dieselbe Mail sucht dasselbe Team nur einmal.
4. Öffnen liefert den gespeicherten Stand sofort und stößt dieselbe Suche im Hintergrund an. Die Liste wechselt nur, wenn die Treffer sich unterscheiden. Eine eigene Eingabe im Suchfeld bleibt stehen.
5. Lesen holt den Text über den Provider und zeigt ihn im Modal. Die interne URL ist kein Leseziel.
6. `wiki_links` speichert Provider, Dokument-ID, URL, Titel und Sammlung. Lösen löscht die Zeile.

## Risks / Trade-offs

- [Volltext verlangt Wörter, die im Dokument stehen] → Umschreibungen treffen erst mit `p1-5-wiki-ask`, und auch dort nur über neue Suchbegriffe.
- [`documents.search` etwa 100 Aufrufe pro Minute] → eine Suche je Team und Kundenmail, plus eine Wiederholung je Öffnen. Dieselbe Mail wird nicht doppelt gesucht. Die Liste wird nicht neu gezeichnet, wenn die Treffer gleich sind.

## Migration Plan

- Nach `p1-1`. Rollback: Sidebar verschwindet, `wiki_links` bleiben ungenutzt.

## Open Questions

Keine.
