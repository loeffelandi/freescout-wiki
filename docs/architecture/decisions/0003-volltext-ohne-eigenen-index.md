# 3. Volltext ohne eigenen Index

Date: 2026-12-14

## Status

Accepted

Baut auf [2. Ein Service-Account pro Team](0002-ein-service-account-pro-team.md)

## Kontext

Die Community-Ausgabe von Outline hat keine KI-Antwort und keinen Vektorindex. Gefragt ist, am Ticket passende Dokumente zu finden.

## Entscheidung

Gefunden wird über die Volltextsuche der Outline-API, mit dem Schlüssel des Teams.

Verworfen:

- Den Outline-MCP aus dem Modul aufrufen. Er legt dieselbe Volltextsuche für einen externen Assistenten aus.
- Eine eigene Vektor-Datenbank. Die wäre ein zweiter Index neben Outline und käme erst, wenn die Volltextsuche zu oft danebenliegt.
- `documents.answerQuestion`. Den Endpunkt gibt es in dieser Ausgabe nicht.

Was die Sidebar daraus macht, steht in der OpenSpec `ticket-wiki-panel`.

## Konsequenzen

- Das Modul hält keine Kopie der Dokumente.
- Produktnamen und Fehlercodes treffen. Umschreibungen treffen nur, soweit die Suchwörter im Dokument stehen.
- Ein späterer Vektorindex wäre eine neue ADR.
