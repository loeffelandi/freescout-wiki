# Proposal

## Why

Ein Teil der Fragen soll beantwortet sein, bevor ein Ticket entsteht. Dafür darf nur Wissen erscheinen, das für Außenstehende gedacht ist. Die Team-Schlüssel aus Phase 1 bleiben intern.

## What Changes

- Eine eigene Hilfe-Verbindung, getrennt von den Team-Schlüsseln. Sie sieht nur die Hilfe-Sammlung des Providers.
- Eine Suche vor dem Anlegen eines Tickets benutzt nur diese Verbindung.
- Die Suche legt keine Shares an und verschickt keine Mail.
- Dieser Change wird nicht mit Phase 1 angewendet.

## Capabilities

### New Capabilities

- `help-search`: Öffentliche Suche über die Hilfe-Sammlung, bevor ein Ticket existiert.

### Modified Capabilities

Keine. `team-wiki-access` und `customer-article-share` bleiben.

## Impact

- Zusätzliche Instanz-Einstellung: Hilfe-Schlüssel und Hilfe-Sammlung.
- Kein Zugriff auf interne Gruppen über diese Suche.
