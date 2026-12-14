# Proposal

## Why

Die Volltextsuche beim Maileingang trifft nur Wörter, die schon in der Mail stehen. Mit eingerichtetem KI-Endpunkt können daraus kurze Suchbegriffe werden, bevor der Agent das Ticket öffnet.

## What Changes

- Beim Speichern einer Kundenmail bildet das Modell einmal kurze Suchbegriffe. Die gespeicherte Suche und die Hintergrundsuche beim Öffnen benutzen diese Begriffe.
- Fällt das Modell aus, bleibt die Volltext-Anfrage aus `p1-2-ticket-sidebar`.
- „Wiki fragen“ bleibt ein eigener Schritt, wenn der Agent eine Frage abschickt.
- Dieser Change wird nicht mit Phase 1 angewendet.

## Capabilities

### New Capabilities

Keine.

### Modified Capabilities

- `wiki-ask`: Die Suche beim Maileingang darf den Endpunkt für Suchbegriffe nutzen. Die Antwort an den Kunden bleibt unverändert.

## Impact

- Ein zusätzlicher Modellaufruf je Kundenmail, nicht je Öffnen.
- Setzt `p1-5-wiki-ask` voraus. Ohne Endpunkt ändert sich nichts.
