# Proposal

## Why

Aus einem Ticket soll ein unveröffentlichter Entwurf entstehen. Manche Teams wollen jeden Entwurf an derselben Stelle, andere wollen den Agenten innerhalb der Schreibrechte wählen lassen.

## What Changes

- Am Team ein Ablagemodus: fest oder frei.
- Fest legt an der gespeicherten Stelle an und zeigt keinen Baum.
- Frei zeigt nur, was der Schlüssel dieses Teams bearbeiten darf.
- Der Entwurf ist unveröffentlicht. Der Agent schreibt ihn nicht in der Wissensbasis.
- Baut auf `p1-1-team-provider` und `p1-2-ticket-sidebar`.

## Capabilities

### New Capabilities

- `draft-placement`: Modus am Team und Anlegen des unveröffentlichten Entwurfs.

### Modified Capabilities

Keine.

## Impact

- Zusätzliche Felder an der Team-Verbindung.
- `documents.create` mit `publish: false` im Outline-Provider. Titel höchstens 100 Zeichen.
