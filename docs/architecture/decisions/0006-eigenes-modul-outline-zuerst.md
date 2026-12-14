# 6. Eigenes Modul, Outline zuerst

Date: 2026-12-14

## Status

Accepted

Baut auf [1. Record architecture decisions](0001-record-architecture-decisions.md)

Amended by [11. Austauschbarer Knowledge-Provider](0011-austauschbarer-knowledge-provider.md)

## Kontext

Das Wiki soll am Ticket hängen, ohne die Knowledge Base von FreeScout zu ersetzen. Outline ist die Instanz, die heute läuft. Docmost hat dieselbe Rolle, ist aber nicht zum Testen da, und die offiziellen API-Schlüssel sind eine Enterprise-Funktion.

## Entscheidung

Ein eigenes FreeScout-Modul spricht das Wiki über eine kleine Provider-Schnittstelle. In diesem Change implementiert das nur Outline.

Verworfen:

- Die Seiten in die FreeScout-Knowledge-Base zu spiegeln.
- Docmost in demselben Change zu bauen.
- FreeScout selbst zu patchen.

## Konsequenzen

- Die Hersteller-Module bleiben unangetastet.
- Ein zweiter Provider ist eine neue Klasse, kein zweites Modul.
- Der Quellcode liegt in diesem Repo und wird nach `/data/Modules` ausgerollt.
