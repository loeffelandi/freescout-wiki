# Proposal

## Why

Liegen zum Ticket schon Treffer, kann das Modell daraus einen Antwortvorschlag schreiben. Der Agent liest ihn, ändert ihn und sendet selbst.

## What Changes

- Mit Endpunkt und Treffern steht ein Vorschlag in der Kundenantwort.
- Der Vorschlag entsteht nur aus diesen Treffern, enthält keine interne Dokument-URL und legt keinen Share an.
- Die Mail geht nicht von allein raus. Die Antwort aus „Wiki fragen“ bleibt eine interne Notiz.
- Hat der Agent den Vorschlag geändert, ersetzt eine spätere Suche ihn nicht.
- Dieser Change wird nicht mit Phase 1 angewendet.

## Capabilities

### New Capabilities

- `reply-draft`: Antwortvorschlag aus den Treffern, vom Agenten gesendet.

### Modified Capabilities

- `wiki-ask`: Die Antwort auf eine abgeschickte Frage bleibt intern. Der Vorschlag in der Kundenantwort ist davon getrennt.

## Impact

- Setzt `p1-5-wiki-ask` und die gespeicherten Treffer aus `p1-2-ticket-sidebar` voraus.
- Keine automatische Mail und kein Share.
