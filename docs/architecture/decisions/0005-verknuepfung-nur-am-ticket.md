# 5. Verknüpfung nur am Ticket

Date: 2026-12-14

## Status

Accepted

Baut auf [1. Record architecture decisions](0001-record-architecture-decisions.md)

## Kontext

Atlassian zeigt verknüpfte Tickets auf der Confluence-Seite, damit Autoren sehen, welche Vorgänge an der Seite hängen. Outline hat dafür keine Ticketliste, und der Arbeitsweg hier läuft vom Ticket zum Dokument.

## Entscheidung

Die Verknüpfung liegt nur am Ticket in FreeScout. Im Outline-Dokument steht kein Kommentar, kein Status und keine Ticketliste.

Verworfen:

- Einen Kommentar im Dokument, der auf das Ticket zeigt.
- Einen Status oder eine Ticketliste in der Seite.

Was Verknüpfen und Lösen tun, steht in der OpenSpec `ticket-wiki-panel`.

## Konsequenzen

- Lösen ändert nur FreeScout.
- Wer vom Dokument aus die Tickets sehen will, bekommt das mit dieser Entscheidung nicht.
