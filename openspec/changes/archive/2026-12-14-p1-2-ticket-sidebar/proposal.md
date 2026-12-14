# Proposal

## Why

Der Agent soll am Ticket passende Dokumente finden und lesen, ohne sich in der Wissensbasis anzumelden. Die Verknüpfung bleibt am Ticket.

## What Changes

- Beim Speichern einer Kundenmail Volltext aus Betreff und dieser Mail, einmal je Team, Ergebnis gespeichert.
- Beim Öffnen sofort dieser Stand. Dieselbe Suche läuft im Hintergrund und ersetzt die Liste nur, wenn sich die Treffer ändern.
- Suchfeld für eine eigene Anfrage.
- Lesen im Wiki-Modal über den Provider (Öffnen aus der Sidebar).
- Verknüpfen und Lösen nur in FreeScout.
- Interne Notiz mit dem Titel, keine Mail an den Kunden.
- Baut auf `p1-1-team-provider`. Kein Entwurf und kein Share in diesem Change.

## Capabilities

### New Capabilities

- `ticket-wiki-panel`: Suche, Lesen, Verknüpfung und interne Notiz am Ticket.

### Modified Capabilities

Keine. `team-wiki-access` bleibt. Dieser Change benutzt die Schlüssel von dort.

## Impact

- Hook `conversation.after_prev_convs` für die Sidebar. Suche beim Speichern der Kundenmail, Ergebnis je Team am Ticket. Tabelle `wiki_links`.
- Kein Rückverweis in das Dokument.
