# Proposal

## Why

Die Volltextsuche trifft Wörter, die schon im Dokument stehen. Eine Frage in eigenen Worten braucht ein Modell, das nur aus den Treffern antwortet. Ohne Modell bleibt die Sidebar die Suche.

## What Changes

- Ein optionaler KI-Endpunkt in den Modul-Einstellungen.
- Ohne Endpunkt kein Fragefeld und keine Umformulierung.
- Mit Endpunkt eine vorausgefüllte, änderbare Frage. Die Antwort nennt die Quellen und geht nicht an den Kunden.
- Die Suche beim Maileingang und die Hintergrundsuche bleiben Volltext. Das Modell schreibt keinen Antwortvorschlag.
- Das FreeScout-AI-Modul wird nicht aufgerufen.
- Baut auf `p1-2-ticket-sidebar`.

## Capabilities

### New Capabilities

- `wiki-ask`: Optionale Antwort aus den Volltext-Treffern der Team-Schlüssel.

### Modified Capabilities

Keine.

## Impact

- Eigener OpenAI-kompatibler Endpunkt, Schlüssel und Modell in diesem Modul.
- Keine Vektor-Datenbank und kein Outline-MCP.
