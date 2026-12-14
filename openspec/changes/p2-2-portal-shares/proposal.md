# Proposal

## Why

Wer ein Ticket im Portal öffnet, soll die Artikel sehen, die ihm bereits als öffentlicher Link geschickt wurden. Interne Dokumente und Entwürfe gehören nicht dorthin.

## What Changes

- Am Kundenportal eines Tickets stehen nur Share-Links, die nach `customer-article-share` als gesendet gelten.
- Interne URLs, ungesendete Links und Entwürfe erscheinen dort nicht.
- Aus dem Portal entsteht kein neuer Share.
- Dieser Change wird nicht mit Phase 1 angewendet.

## Capabilities

### New Capabilities

- `portal-shares`: Öffentliche, bereits gesendete Links am Ticket im Kundenportal.

### Modified Capabilities

Keine.

## Impact

- Liest den Merker aus `p1-4-customer-share`.
- Setzt voraus, dass Kunden das Ticket im Portal öffnen können.
