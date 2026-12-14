# Proposal

## Why

Im Notiz-Editor fehlt ein schneller Weg, eine Wiki-Seite als Deep-Link (`#wiki-doc/…`) einzufügen. Agents müssen heute umständlich über Sidebar oder Notiz gehen. Das Secrets-Modul zeigt mit einem Toolbar-Knopf das gewünschte Muster. In der Kundenantwort wäre derselbe Deep-Link wertlos; öffentlicher Share-Link gehört zu `p1-4-customer-share`.

## What Changes

- Summernote-Toolbar bekommt einen Wiki-Knopf (Icon + Hover-Text), analog Secrets — **nur im Modus interne Notiz**.
- In der Mail-Antwort bleibt der Knopf ausgeblendet (Umschalten Notiz ↔ Antwort aktualisiert die Sichtbarkeit).
- Klick öffnet das bestehende Wiki-Modal im Einfüge-Modus (nur Einfügen; Treffer öffnen den Reader).
- Einfügen setzt den Wiki-Deep-Link an der Cursor-Position und schließt das Modal.
- Der Knopf erscheint nur, wenn die Wiki-Sidebar am Ticket verfügbar ist (Agent hat Team-Zugang).
- Kundenantwort-Einfügen (Share-URL) ist **nicht** Teil dieses Changes; siehe Anpassung an `p1-4-customer-share`.

## Capabilities

### New Capabilities

Keine.

### Modified Capabilities

- `ticket-wiki-panel`: Editor-Toolbar-Knopf und Einfügen eines Wiki-Deep-Links in die interne Notiz.
