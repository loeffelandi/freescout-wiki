# Proposal

## Why

Der Kunde hat keinen Zugang zur Wissensbasis. Ein Artikel in der Antwort darf deshalb nur ein öffentlicher Link sein. Eine schon bestehende Freigabe bleibt unangetastet. Eine neue Freigabe ist befristet und ohne Suchmaschinen-Index.

## What Changes

- „An Kunden senden“ setzt nie die interne Dokument-URL.
- Ein aktiver veröffentlichter Share geht unverändert in die Antwort.
- Ohne aktiven Share warnt die Sidebar. Der Agent wählt 1 bis 7 Tage, vorausgefüllt mit 7.
- Der neue Share gilt nur für dieses Dokument, ohne Index.
- Das Ticket merkt sich, dass der Link in einer Antwort stand.
- Baut auf `p1-2-ticket-sidebar`. Für Outline gilt das Share-Schema von 1.13.0.

## Capabilities

### New Capabilities

- `customer-article-share`: Kundenlink aus einem vorhandenen oder neu angelegten Share.

### Modified Capabilities

Keine.

## Impact

- Outline: ein Share pro Dokument und Schlüssel. `shares.create` mit `published`, `allowIndexing`, `expiresAt`, `includeChildDocuments`.
- Keine automatische Mail. Der Agent setzt den Link in die Antwort.
